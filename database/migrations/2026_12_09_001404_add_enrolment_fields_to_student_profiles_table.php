<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->string('nationality', 120)->nullable()->after('country');
            $table->foreignId('job_title_id')->nullable()->after('nationality')->constrained('job_titles')->nullOnDelete();
            $table->string('id_document_path')->nullable()->after('photo_path');
            $table->string('certificate_path')->nullable()->after('id_document_path');
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('job_title_id');
            $table->dropColumn(['nationality', 'id_document_path', 'certificate_path']);
        });
    }
};
