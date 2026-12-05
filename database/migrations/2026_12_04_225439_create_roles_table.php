<?php

use App\Support\RolePermissions;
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
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('key', 32)->unique();
            $table->string('name');
            $table->string('base_role', 32)->nullable();
            $table->json('permissions');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        $now = now();

        DB::table('roles')->insert([
            [
                'key' => 'admin',
                'name' => 'Admin',
                'base_role' => 'admin',
                'permissions' => json_encode(RolePermissions::defaultValuesFor('admin')),
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'instructor',
                'name' => 'Instructor',
                'base_role' => 'instructor',
                'permissions' => json_encode(RolePermissions::defaultValuesFor('instructor')),
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'student',
                'name' => 'Student',
                'base_role' => 'student',
                'permissions' => json_encode(RolePermissions::defaultValuesFor('student')),
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
