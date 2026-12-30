<?php

use App\Models\Booking;
use App\Models\User;
use App\Services\StylistDirectory;
use App\Support\DatabaseSecurityLog;
use App\Support\SecurityLog;
use Aws\CommandInterface;
use Aws\Result;
use Database\Seeders\DatabaseSeeder;
use GuzzleHttp\Promise\Create;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/*
| What differs on Vercel + Neon: Postgres, no lasting files, a proxy in front.
*/

function useDatabaseSecurityLog(): void
{
    config(['logging.channels.security' => ['driver' => 'custom', 'via' => DatabaseSecurityLog::class, 'days' => 365]]);
    Log::forgetChannel('security');
}

test('searches ignore upper and lower case on every database', function () {
    $this->seed(DatabaseSeeder::class);
    $stylist = app(StylistDirectory::class)->all()->first();
    $booking = Booking::first();

    expect(app(StylistDirectory::class)->search(['q' => mb_strtoupper($stylist->business_name)])->modelKeys())->toContain($stylist->id);
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.bookings.index', ['q' => mb_strtolower($booking->reference)]))
        ->assertSee($booking->reference);
});

test('the visitor address and https are taken from a trusted proxy', function () {
    config(['trustedproxy.proxies' => '*']);
    useDatabaseSecurityLog();

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
        ->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
        ->assertHeader('Strict-Transport-Security');

    expect(DB::table('security_events')->value('ip'))->toBe('203.0.113.9');
});

test('forwarded headers are ignored when no proxy is trusted', function () {
    config(['trustedproxy.proxies' => null]);
    useDatabaseSecurityLog();

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
        ->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
        ->assertHeaderMissing('Strict-Transport-Security');

    expect(DB::table('security_events')->value('ip'))->toBe('10.0.0.1');
});

test('security events can be stored in the database, even with broken text in them', function () {
    useDatabaseSecurityLog();

    SecurityLog::record('login', 'failure', ['email' => "bad\xC3\x28\0@example.com"]);

    $event = DB::table('security_events')->sole();
    expect($event->action)->toBe('login')
        ->and($event->outcome)->toBe('failure')
        ->and(json_decode($event->details, true)['email'])->toContain('@example.com');
});

test('only security events past the retention period are pruned', function () {
    useDatabaseSecurityLog();
    SecurityLog::record('recent');
    $this->travel(-366)->days();
    SecurityLog::record('old');
    $this->travelBack();

    $this->artisan('security-log:prune')->assertSuccessful();

    expect(DB::table('security_events')->pluck('action')->all())->toBe(['recent']);
});

test('copying a photo in Neon storage never asks for file permissions, which it does not support', function () {
    $commands = [];
    $disk = Storage::build([
        ...config('filesystems.disks.photos'),
        'key' => 'key', 'secret' => 'secret', 'bucket' => 'visions-photos',
        'endpoint' => 'https://br-ref.storage.c-1.us-east-2.aws.neon.tech',
        'handler' => function (CommandInterface $command) use (&$commands) {
            $commands[] = $command->getName();

            return Create::promiseFor(new Result(['ContentLength' => 3]));
        },
    ]);

    $disk->put('applications/1/a.jpg', 'abc');
    $disk->copy('applications/1/a.jpg', 'portfolio/1/a.jpg');

    expect($commands)->toContain('PutObject', 'CopyObject')->not->toContain('GetObjectAcl')
        ->and($disk->url('portfolio/1/a.jpg'))->toBe('https://br-ref.storage.c-1.us-east-2.aws.neon.tech/visions-photos/portfolio/1/a.jpg');
});

test('on Postgres every table is closed to the host\'s web API', function () {
    $open = DB::select('select relname from pg_class c join pg_namespace n on n.oid = c.relnamespace where n.nspname = current_schema() and c.relkind = \'r\' and not c.relrowsecurity');

    expect($open)->toBe([]);
})->skip(fn () => DB::getDriverName() !== 'pgsql', 'Postgres only');
