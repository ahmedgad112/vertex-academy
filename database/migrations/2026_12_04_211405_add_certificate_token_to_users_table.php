<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The token is the public, non-guessable identifier of a student in the QR code of a
     * certificate. It is random (not derived from the user id) and stays the same for good.
     * Everyone who already holds a certificate gets one right away.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('certificate_token', 64)->nullable()->unique()->after('remember_token');
        });

        DB::table('users')
            ->whereIn('id', DB::table('certificates')->select('user_id'))
            ->pluck('id')
            ->each(fn ($id) => DB::table('users')->where('id', $id)->update([
                'certificate_token' => Str::random(32),
            ]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['certificate_token']);
            $table->dropColumn('certificate_token');
        });
    }
};
