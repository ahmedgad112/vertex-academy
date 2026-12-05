<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The QR code position is stored in percent: left and top as a share of the certificate
     * width and height, size as a share of the certificate width. Null means the default position.
     */
    public function up(): void
    {
        Schema::table('certificate_designs', function (Blueprint $table) {
            $table->float('qr_x')->nullable()->after('size_bytes');
            $table->float('qr_y')->nullable()->after('qr_x');
            $table->float('qr_size')->nullable()->after('qr_y');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('certificate_designs', function (Blueprint $table) {
            $table->dropColumn(['qr_x', 'qr_y', 'qr_size']);
        });
    }
};
