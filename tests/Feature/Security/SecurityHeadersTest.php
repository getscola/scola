<?php

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->withoutVite();
});

test('responses include required security headers', function () {
    $response = $this->get('/');

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");
});

test('production environment forces https scheme for generated urls and sets hsts', function () {
    $originalEnv = app()->environment();
    app()->detectEnvironment(fn () => 'production');

    try {
        (new AppServiceProvider(app()))->boot();

        expect(URL::to('/login'))->toStartWith('https://');

        $response = $this->get('/');
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    } finally {
        URL::forceScheme(null);
        app()->detectEnvironment(fn () => $originalEnv);
    }
});
