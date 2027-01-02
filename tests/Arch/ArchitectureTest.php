<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

arch('no debugging helpers in app')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsedIn('App');

arch('controllers do not use DB facade directly')
    ->expect('App\Http\Controllers')
    ->not->toUse(DB::class);

arch('actions do not depend on HTTP Request or Inertia')
    ->expect('App\Actions')
    ->not->toUse([
        Request::class,
        Inertia::class,
    ]);

arch('models extend Eloquent Model')
    ->expect('App\Models')
    ->toExtend(Model::class);

test('migrations do not import App\Models', function () {
    $migrations = glob(dirname(__DIR__, 2).'/database/migrations/*.php');

    expect($migrations)->not->toBeEmpty();

    $violations = [];

    foreach ($migrations as $migration) {
        $contents = file_get_contents($migration);

        if ($contents !== false && str_contains($contents, 'use App\\Models\\')) {
            $violations[] = basename($migration);
        }
    }

    expect($violations)->toBe([]);
});
