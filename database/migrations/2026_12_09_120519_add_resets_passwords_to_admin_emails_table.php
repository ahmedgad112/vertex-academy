<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('admin_emails', function (Blueprint $table) {
            $table->boolean('resets_passwords')->default(false)->after('audience');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin_emails', function (Blueprint $table) {
            $table->dropColumn('resets_passwords');
        });
    }
};
