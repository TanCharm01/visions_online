<?php

use App\Support\CookiePath;

/*
| Browser protections and abuse limits from the security review.
*/

test('every page sends the browser protection headers', function () {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
});

test('error pages send them too', function () {
    $this->get('/no-such-page')->assertNotFound()->assertHeader('X-Frame-Options', 'DENY');
});

test('sign-up is rate limited', function () {
    foreach (range(1, 6) as $i) {
        $this->post('/register', ['name' => 'Spam', 'email' => "spam{$i}@example.com"])->assertStatus(302);
    }

    $this->post('/register', ['name' => 'Spam', 'email' => 'spam7@example.com'])->assertStatus(429);
});

test('the session cookie path follows the app folder', function () {
    expect(CookiePath::for(null, 'http://169.239.251.102:442/~tanatswa.mhiribidi/visions'))->toBe('/~tanatswa.mhiribidi/visions')
        ->and(CookiePath::for(null, 'http://localhost:8000'))->toBe('/')
        ->and(CookiePath::for('', 'http://localhost/sub/'))->toBe('/sub')
        ->and(CookiePath::for('/custom', 'http://localhost/sub'))->toBe('/custom')
        ->and(config('session.path'))->toBe(CookiePath::for(env('SESSION_PATH'), env('APP_URL')));
});
