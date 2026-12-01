<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Class lists: a subject (fills a booking's purpose) and a seat plan (the computer unit each student usually sits at). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->string('subject', 150)->nullable()->after('teacher');
        });
        Schema::table('section_students', function (Blueprint $table) {
            $table->foreignId('equipment_id')->nullable()->after('name')->constrained('equipment')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropColumn('subject');
        });
        Schema::table('section_students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('equipment_id');
        });
    }
};
