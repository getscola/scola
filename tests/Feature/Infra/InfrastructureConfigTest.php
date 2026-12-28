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
