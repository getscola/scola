<?php

declare(strict_types=1);

use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use Resend\Laravel\ResendServiceProvider;

it('has the S3 flysystem adapter installed and defaults to path-style endpoint', function () {
    expect(class_exists(AwsS3V3Adapter::class))->toBeTrue();

    $previous = getenv('AWS_USE_PATH_STYLE_ENDPOINT');
    putenv('AWS_USE_PATH_STYLE_ENDPOINT');
    unset($_ENV['AWS_USE_PATH_STYLE_ENDPOINT'], $_SERVER['AWS_USE_PATH_STYLE_ENDPOINT']);

    try {
        $config = require base_path('config/filesystems.php');
        expect($config['disks']['s3']['use_path_style_endpoint'])->toBeTrue();
    } finally {
        if ($previous !== false) {
            putenv("AWS_USE_PATH_STYLE_ENDPOINT={$previous}");
            $_ENV['AWS_USE_PATH_STYLE_ENDPOINT'] = $previous;
            $_SERVER['AWS_USE_PATH_STYLE_ENDPOINT'] = $previous;
        }
    }
});

it('has Resend Laravel provider installed and configures resend transport', function () {
    expect(class_exists(ResendServiceProvider::class))->toBeTrue();
    expect(config('mail.mailers.resend.transport'))->toBe('resend');
});

it('resolves resend key from RESEND_API_KEY with fallback to RESEND_KEY', function () {
    $prevApiKey = getenv('RESEND_API_KEY');
    $prevKey = getenv('RESEND_KEY');

    try {
        putenv('RESEND_API_KEY=re_primary');
        $_ENV['RESEND_API_KEY'] = 're_primary';
        $_SERVER['RESEND_API_KEY'] = 're_primary';
        putenv('RESEND_KEY=re_legacy');
        $_ENV['RESEND_KEY'] = 're_legacy';
        $_SERVER['RESEND_KEY'] = 're_legacy';

        $config = require base_path('config/services.php');
        expect($config['resend']['key'])->toBe('re_primary');

        putenv('RESEND_API_KEY');
        unset($_ENV['RESEND_API_KEY'], $_SERVER['RESEND_API_KEY']);

        $configFallback = require base_path('config/services.php');
        expect($configFallback['resend']['key'])->toBe('re_legacy');
    } finally {
        foreach (['RESEND_API_KEY' => $prevApiKey, 'RESEND_KEY' => $prevKey] as $name => $value) {
            if ($value === false) {
                putenv($name);
                unset($_ENV[$name], $_SERVER[$name]);
            } else {
                putenv("{$name}={$value}");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
});

it('defaults session secure cookie to true in production and false otherwise', function () {
    $prevSecure = getenv('SESSION_SECURE_COOKIE');
    $prevEnv = getenv('APP_ENV');

    try {
        putenv('SESSION_SECURE_COOKIE');
        unset($_ENV['SESSION_SECURE_COOKIE'], $_SERVER['SESSION_SECURE_COOKIE']);

        putenv('APP_ENV=production');
        $_ENV['APP_ENV'] = 'production';
        $_SERVER['APP_ENV'] = 'production';
        $prodConfig = require base_path('config/session.php');
        expect($prodConfig['secure'])->toBeTrue();

        putenv('APP_ENV=local');
        $_ENV['APP_ENV'] = 'local';
        $_SERVER['APP_ENV'] = 'local';
        $localConfig = require base_path('config/session.php');
        expect($localConfig['secure'])->toBeFalse();
    } finally {
        foreach (['SESSION_SECURE_COOKIE' => $prevSecure, 'APP_ENV' => $prevEnv] as $name => $value) {
            if ($value === false) {
                putenv($name);
                unset($_ENV[$name], $_SERVER[$name]);
            } else {
                putenv("{$name}={$value}");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
});

it('trusts forwarded proto https headers from reverse proxy', function () {
    $response = $this->withHeaders([
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'scola.onrender.com',
        'X-Forwarded-Port' => '443',
    ])->get('/up');

    $response->assertOk();
    expect(app('request')->isSecure())->toBeTrue();
    expect(app('request')->getScheme())->toBe('https');
});
