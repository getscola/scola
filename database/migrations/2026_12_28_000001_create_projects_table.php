<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 36)->unique();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('target_deadline')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['group_id', 'status']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER projects_status_check_insert
                BEFORE INSERT ON projects
                FOR EACH ROW
                WHEN NEW.status NOT IN ('active', 'archived')
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: projects.status');
                END;
                CREATE TRIGGER projects_status_check_update
                BEFORE UPDATE ON projects
                FOR EACH ROW
                WHEN NEW.status NOT IN ('active', 'archived')
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: projects.status');
                END;
            SQL);
        } else {
            DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_status_check CHECK (status IN ('active', 'archived'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
