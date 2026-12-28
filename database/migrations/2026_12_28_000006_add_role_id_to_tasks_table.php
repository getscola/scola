<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('role_id')
                ->nullable()
                ->after('project_id')
                ->constrained('group_roles')
                ->nullOnDelete();

            $table->index('role_id');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['role_id']);
            $table->dropConstrainedForeignId('role_id');
        });
    }
};
