<?php

declare(strict_types=1);

namespace App\Actions\Infra;

use Illuminate\Support\Facades\DB;

class CheckDatabaseHealth
{
    public function execute(): void
    {
        DB::select('SELECT 1');
    }
}
