<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')
            ->where('key', 'student')
            ->update([
                'key' => 'learner',
                'name' => 'Learner',
                'base_role' => 'learner',
                'updated_at' => now(),
            ]);

        DB::table('roles')
            ->where('base_role', 'student')
            ->update([
                'base_role' => 'learner',
                'updated_at' => now(),
            ]);

        DB::table('users')
            ->where('role', 'student')
            ->update(['role' => 'learner']);
    }

    public function down(): void
    {
        DB::table('roles')
            ->where('key', 'learner')
            ->update([
                'key' => 'student',
                'name' => 'Student',
                'base_role' => 'student',
                'updated_at' => now(),
            ]);

        DB::table('roles')
            ->where('base_role', 'learner')
            ->where('key', '!=', 'learner')
            ->update([
                'base_role' => 'student',
                'updated_at' => now(),
            ]);

        DB::table('users')
            ->where('role', 'learner')
            ->update(['role' => 'student']);
    }
};
