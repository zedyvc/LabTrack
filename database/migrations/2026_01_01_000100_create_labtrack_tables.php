<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('property_no')->unique();
            $table->string('name');
            $table->string('type');
            $table->string('brand_model')->nullable();
            $table->string('serial_no')->nullable();
            $table->date('date_acquired')->nullable();
            $table->string('location')->nullable();
            $table->enum('status', ['Working', 'Under Repair', 'Defective', 'Archived'])->default('Working');
            $table->timestamps();
        });

        Schema::create('issue_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('report_date');
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->enum('status', ['Reported', 'In Progress', 'Resolved'])->default('Reported');
            $table->timestamps();
        });

        Schema::create('maintenance_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->foreignId('issue_report_id')->nullable()->constrained('issue_reports')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('task');
            $table->date('scheduled_date')->nullable();
            $table->enum('status', ['Pending', 'Scheduled', 'In Progress', 'Completed'])->default('Pending');
            $table->text('actions_taken')->nullable();
            $table->date('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('preventive_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->string('task_type');
            $table->unsignedInteger('frequency_days');
            $table->date('last_done')->nullable();
            $table->date('next_due');
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->enum('role', ['admin', 'custodian', 'reporter']);
            $table->string('module');
            $table->boolean('can_view')->default(false);
            $table->boolean('can_create')->default(false);
            $table->boolean('can_edit')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->timestamps();
            $table->unique(['role', 'module']);
        });

        Schema::create('lab_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('section', 50);
            $table->string('teacher_in_charge', 100);
            $table->string('purpose')->nullable();
            $table->date('booking_date');
            $table->string('start_time', 5);   // H:i
            $table->string('end_time', 5);     // H:i
            $table->unsignedInteger('number_of_students')->default(0);
            $table->dateTime('time_in')->nullable();
            $table->dateTime('time_out')->nullable();
            $table->enum('status', ['Booked', 'In Use', 'Completed', 'Cancelled', 'No-show'])->default('Booked');
            $table->unsignedInteger('overstay_minutes')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['booking_date', 'status']);
        });

        Schema::create('booking_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_booking_id')->constrained('lab_bookings')->cascadeOnDelete();
            $table->string('student_name', 100);
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('booking_students');
        Schema::dropIfExists('lab_bookings');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('preventive_schedules');
        Schema::dropIfExists('maintenance_tasks');
        Schema::dropIfExists('issue_reports');
        Schema::dropIfExists('equipment');
    }
};
