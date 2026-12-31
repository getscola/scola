<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Sentry\State\HubInterface;

it('fails closed with 403 when HEALTH_CHECK_TOKEN is unset or empty', function () {
    config()->set('services.health_check_token', null);

    DB::shouldReceive('select')->never();

    $this->withHeaders(['Authorization' => 'Bearer any-token'])
        ->get('/health')
        ->assertForbidden()
        ->assertExactJson(['status' => 'forbidden']);

    config()->set('services.health_check_token', '');

    $this->withHeaders(['X-Health-Token' => 'any-token'])
        ->get('/health')
        ->assertForbidden()
        ->assertExactJson(['status' => 'forbidden']);
});

it('returns 403 when token is missing or invalid', function () {
    config()->set('services.health_check_token', 'secret-health-token');

    DB::shouldReceive('select')->never();

    $this->get('/health')
        ->assertForbidden()
        ->assertExactJson(['status' => 'forbidden']);

    $this->withHeaders(['Authorization' => 'Bearer wrong-token'])
        ->get('/health')
        ->assertForbidden()
        ->assertExactJson(['status' => 'forbidden']);

    $this->withHeaders(['X-Health-Token' => 'wrong-token'])
        ->get('/health')
        ->assertForbidden()
        ->assertExactJson(['status' => 'forbidden']);
});

it('returns 200 with ok status for valid bearer token and X-Health-Token', function () {
    config()->set('services.health_check_token', 'secret-health-token');

    $this->withHeaders(['Authorization' => 'Bearer secret-health-token'])
        ->get('/health')
        ->assertOk()
        ->assertExactJson([
            'status' => 'ok',
            'database' => 'ok',
        ]);

    $this->withHeaders(['X-Health-Token' => 'secret-health-token'])
        ->get('/health')
        ->assertOk()
        ->assertExactJson([
            'status' => 'ok',
            'database' => 'ok',
        ]);
});

it('returns 503 without leaking exception details when database is unreachable', function () {
    config()->set('services.health_check_token', 'secret-health-token');

    DB::shouldReceive('select')
        ->once()
        ->with('SELECT 1')
        ->andThrow(new RuntimeException('SQLSTATE[08006] password=supersecret host=db.internal'));

    $response = $this->withHeaders(['Authorization' => 'Bearer secret-health-token'])
        ->get('/health');

    $response->assertStatus(503)
        ->assertExactJson([
            'status' => 'error',
            'database' => 'unavailable',
        ]);

    expect($response->getContent())
        ->not->toContain('SQLSTATE')
        ->not->toContain('supersecret')
        ->not->toContain('db.internal');
});

it('keeps /up unauthenticated boot probe working', function () {
    $this->get('/up')->assertOk();
});

it('keeps Sentry client inactive when SENTRY_LARAVEL_DSN is unset', function () {
    expect(config('sentry.dsn'))->toBeNull();

    $client = app(HubInterface::class)->getClient();
    expect($client)->not->toBeNull();
    expect($client->getOptions()->getDsn())->toBeNull();
});
