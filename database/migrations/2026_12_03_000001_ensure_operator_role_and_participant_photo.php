<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('participants') && !Schema::hasColumn('participants', 'photo')) {
            Schema::table('participants', function (Blueprint $table) {
                $table->string('photo', 255)->nullable()->after('phone');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
            $driver = DB::getDriverName();

            if ($driver === 'mysql') {
                $column = DB::selectOne("SHOW COLUMNS FROM users LIKE 'role'");
                $type = $column?->Type ?? '';

                if (!str_contains($type, "'operator'")) {
                    DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'operator', 'user') NOT NULL DEFAULT 'user'");
                }
            } else {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('role', 20)->default('user')->change();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive: preserve existing operator accounts and participant photos.
    }
};
