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
        ->assertHeader('X-Frame-Options', 'DENY');

    $csp = $this->get('/')->headers->get('Content-Security-Policy');
    expect($csp)->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->toContain("form-action 'self' https://checkout.stripe.com")
        ->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]{40}' 'unsafe-eval'/")
        ->not->toContain('unsafe-inline');
});

test('every script tag on a page carries that page\'s nonce', function (string $url) {
    $response = $this->get($url);
    preg_match("/'nonce-([A-Za-z0-9]+)'/", $response->headers->get('Content-Security-Policy'), $m);
    preg_match_all('/<script\b[^>]*>/i', $response->getContent(), $tags);

    expect($tags[0])->not->toBeEmpty();
    foreach ($tags[0] as $tag) {
        expect($tag)->toContain('nonce="'.$m[1].'"');
    }
})->with(['/', '/stylists', '/login']);

test('a stylist page with its tab script carries the nonce too', function () {
    $stylist = \App\Models\Stylist::factory()->create();
    $response = $this->get(route('stylists.show', $stylist));
    preg_match("/'nonce-([A-Za-z0-9]+)'/", $response->headers->get('Content-Security-Policy'), $m);

    expect(substr_count($response->getContent(), 'nonce="'.$m[1].'"'))->toBeGreaterThanOrEqual(2)
        ->and($response->getContent())->not->toMatch('/<script(?![^>]*nonce=)[^>]*>/');
});

test('no page uses inline event handlers, which the policy would block', function () {
    $views = collect(\Illuminate\Support\Facades\File::allFiles(resource_path('views')))
        ->filter(fn ($f) => preg_match('/\son(click|submit|change|input|load)=/', $f->getContents()));

    expect($views->map->getRelativePathname()->values()->all())->toBe([]);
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
