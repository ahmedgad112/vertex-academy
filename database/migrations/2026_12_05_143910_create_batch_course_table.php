<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Batches move from a single course_id to a many-to-many batch_course pivot.
     * Existing course links are copied, then course_id is dropped. Batch numbers become
     * globally unique again because a batch can belong to more than one course.
     */
    public function up(): void
    {
        Schema::create('batch_course', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['batch_id', 'course_id']);
        });

        if (Schema::hasColumn('batches', 'course_id')) {
            $rows = DB::table('batches')
                ->whereNotNull('course_id')
                ->get(['id', 'course_id', 'created_at', 'updated_at']);

            foreach ($rows as $row) {
                DB::table('batch_course')->insert([
                    'batch_id' => $row->id,
                    'course_id' => $row->course_id,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }
        }

        Schema::table('batches', function (Blueprint $table) {
            $table->dropForeign(['course_id']);
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropUnique(['course_id', 'number']);
        });

        $used = [];
        $next = ((int) DB::table('batches')->max('number')) + 1;

        foreach (DB::table('batches')->orderBy('id')->get(['id', 'number']) as $batch) {
            $number = (int) $batch->number;

            if (isset($used[$number])) {
                DB::table('batches')->where('id', $batch->id)->update(['number' => $next]);
                $used[$next] = true;
                $next++;

                continue;
            }

            $used[$number] = true;
        }

        Schema::table('batches', function (Blueprint $table) {
            $table->unique('number');
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn('course_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable()->after('name')->constrained()->nullOnDelete();
        });

        $links = DB::table('batch_course')
            ->orderBy('id')
            ->get(['batch_id', 'course_id']);

        $assigned = [];

        foreach ($links as $link) {
            if (isset($assigned[$link->batch_id])) {
                continue;
            }

            DB::table('batches')
                ->where('id', $link->batch_id)
                ->update(['course_id' => $link->course_id]);

            $assigned[$link->batch_id] = true;
        }

        Schema::table('batches', function (Blueprint $table) {
            $table->dropUnique(['number']);
            $table->unique(['course_id', 'number']);
        });

        Schema::dropIfExists('batch_course');
    }
};
