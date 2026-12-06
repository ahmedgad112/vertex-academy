<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificate_designs', function (Blueprint $table) {
            $table->boolean('show_serial')->default(true)->after('show_qr');
            $table->float('serial_x')->nullable()->after('course_title_size');
            $table->float('serial_y')->nullable()->after('serial_x');
            $table->float('serial_size')->nullable()->after('serial_y');
            $table->string('serial_text', 120)->nullable()->after('serial_size');
        });
    }

    public function down(): void
    {
        Schema::table('certificate_designs', function (Blueprint $table) {
            $table->dropColumn([
                'show_serial',
                'serial_x',
                'serial_y',
                'serial_size',
                'serial_text',
            ]);
        });
    }
};
