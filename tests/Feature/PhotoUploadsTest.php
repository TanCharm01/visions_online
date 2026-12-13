<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/PhotoUploadsTest.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Pest test code that turns each case into an automated check.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the attack and failure cases themselves (tampered input,
 *     double clicks, repeat payments, weak passwords, bad uploads), which came from my manual
 *     stress-testing and security review. I also reviewed, tested and debugged this file by
 *     hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

use App\Models\Stylist;
use App\Support\PhotoUploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Uploaded photos are re-encoded: hidden data (EXIF, GPS, trailing payloads) is
| dropped, phone photos are turned upright, and very large photos are scaled down.
*/

/** A JPEG of the given size with an EXIF block: orientation tag plus a fake "GPS" note. */
function phoneJpeg(int $w, int $h, int $orientation, bool $littleEndian = false): string
{
    $img = imagecreatetruecolor($w, $h);
    imagefilledrectangle($img, 0, 0, (int) ($w / 2), $h, imagecolorallocate($img, 200, 30, 30)); // left half red
    ob_start();
    imagejpeg($img);
    $jpeg = ob_get_clean();

    $p = $littleEndian ? ['v', 'V', 'II*'."\0"] : ['n', 'N', 'MM'."\0*"];
    $tiff = $p[2].pack($p[1], 8)
        .pack($p[0], 1)                                             // one IFD entry
        .pack($p[0], 0x0112).pack($p[0], 3).pack($p[1], 1).pack($p[0], $orientation)."\0\0"
        .pack($p[1], 0)
        .'GPS 38.7849N 76.9872W serial CAM-12345';                   // stands in for private data
    $app1 = "\xFF\xE1".pack('n', strlen($tiff) + 8)."Exif\0\0".$tiff;

    return substr($jpeg, 0, 2).$app1.substr($jpeg, 2);
}

function fakeUpload(string $bytes, string $name): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'up');
    file_put_contents($path, $bytes);

    return new UploadedFile($path, $name, null, null, true);
}

test('the orientation tag is read without the exif extension', function (int $o, bool $little) {
    expect(PhotoUploads::jpegOrientation(phoneJpeg(40, 20, $o, $little)))->toBe($o);
})->with([[1, false], [6, false], [8, true], [3, true]]);

test('a photo without EXIF counts as upright', function () {
    $img = imagecreatetruecolor(10, 10);
    ob_start();
    imagejpeg($img);
    expect(PhotoUploads::jpegOrientation(ob_get_clean()))->toBe(1);
});

test('portfolio photos lose their EXIF data and are turned upright', function () {
    Storage::fake('uploads');
    $stylist = Stylist::factory()->create();

    $this->actingAs($stylist->user)->post(route('studio.portfolio.store'), [
        'photos' => [fakeUpload(phoneJpeg(800, 400, 6), 'phone.jpg')],
    ])->assertSessionHasNoErrors();

    $path = $stylist->portfolioPhotos()->whereNotNull('path')->sole()->path;
    $stored = Storage::disk('uploads')->get($path);

    expect($stored)->not->toContain('Exif')->not->toContain('GPS 38.7849N')
        ->and($path)->toEndWith('.jpg');

    // Orientation 6 = a quarter turn clockwise: 800×400 becomes 400×800, red half now on top.
    $img = imagecreatefromstring($stored);
    expect([imagesx($img), imagesy($img)])->toBe([400, 800]);
    $top = imagecolorsforindex($img, imagecolorat($img, 200, 100));
    $bottom = imagecolorsforindex($img, imagecolorat($img, 200, 700));
    expect($top['red'])->toBeGreaterThan(150)->and($bottom['red'])->toBeLessThan(60);
});

test('anything hidden after the image data is dropped', function () {
    Storage::fake('uploads');
    $stylist = Stylist::factory()->create();
    $img = imagecreatetruecolor(600, 600);
    ob_start();
    imagepng($img);
    $png = ob_get_clean().'<?php echo "hidden payload"; ?>';

    $this->actingAs($stylist->user)->post(route('studio.portfolio.store'), ['photos' => [fakeUpload($png, 'work.png')]])
        ->assertSessionHasNoErrors();

    $stored = Storage::disk('uploads')->get($stylist->portfolioPhotos()->sole()->path);
    expect($stored)->not->toContain('hidden payload')->and(imagecreatefromstring($stored))->toBeInstanceOf(GdImage::class);
});

test('very large photos are scaled down', function () {
    Storage::fake('uploads');
    $stylist = Stylist::factory()->create();

    $this->actingAs($stylist->user)->post(route('studio.portfolio.store'), ['photos' => [UploadedFile::fake()->image('big.jpg', 4000, 3000)]])
        ->assertSessionHasNoErrors();

    $img = imagecreatefromstring(Storage::disk('uploads')->get($stylist->portfolioPhotos()->sole()->path));
    expect([imagesx($img), imagesy($img)])->toBe([2400, 1800]);
});

test('photos over 6000 pixels on a side are refused', function () {
    Storage::fake('uploads');
    $stylist = Stylist::factory()->create();

    $this->actingAs($stylist->user)->post(route('studio.portfolio.store'), ['photos' => [UploadedFile::fake()->image('wide.jpg', 6200, 400)]])
        ->assertSessionHasErrors('photos.0');
});

test('application photos are cleaned the same way', function () {
    Storage::fake('uploads');
    $user = \App\Models\User::factory()->customer()->create();

    $this->actingAs($user)->post(route('become.store'), [
        'business_name' => 'Glow Braids', 'owner_name' => 'Efua Owusu', 'email' => 'efua@example.com', 'phone' => '(301) 555-0111',
        'categories' => ['Braids'], 'offers_studio' => '1', 'area' => config('visions.catalogue.areas')[0],
        'bio' => 'Ten years of knotless and box braids in Oxon Hill.',
        'photos' => [fakeUpload(phoneJpeg(600, 600, 1), 'mine.jpg')],
    ])->assertSessionHasNoErrors();

    $stored = Storage::disk('uploads')->get($user->stylistApplications()->sole()->photos()->sole()->path);
    expect($stored)->not->toContain('GPS 38.7849N');
});
