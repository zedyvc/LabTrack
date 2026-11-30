<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Version 2 additions:
 *  - laboratories (more than one lab), lab closures, class lists;
 *  - property-office fields, workstation grouping and disposal details on equipment;
 *  - priority + comments on issues, priority/parts/cost/technician on maintenance;
 *  - preventive maintenance completion log;
 *  - booking requests (teachers), weekly series;
 *  - soft deletes (recycle bin), activity log, in-app notifications;
 *  - forced password change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('labs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('room', 100)->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $capacity = DB::table('settings')->where('key', 'lab_capacity')->value('value');
        $defaultLabId = DB::table('labs')->insertGetId([
            'name' => config('labtrack.lab_name', 'Computer Laboratory'),
            'capacity' => $capacity !== null && $capacity !== '' ? (int) $capacity : null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('equipment', function (Blueprint $table) {
            $table->foreignId('lab_id')->nullable()->after('location')->constrained('labs')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->after('lab_id')->constrained('equipment')->nullOnDelete();
            $table->string('accountable_person', 100)->nullable();
            $table->decimal('acquisition_cost', 12, 2)->nullable();
            $table->string('supplier', 100)->nullable();
            $table->date('warranty_until')->nullable();
            $table->date('disposed_at')->nullable();
            $table->string('disposal_reason', 50)->nullable();
            $table->string('disposal_reference', 100)->nullable();
            $table->text('disposal_remarks')->nullable();
        });
        DB::table('equipment')->update(['lab_id' => $defaultLabId]);

        Schema::table('issue_reports', function (Blueprint $table) {
            $table->string('priority', 10)->default('Normal')->after('description');
            $table->softDeletes();
        });

        Schema::create('issue_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_report_id')->constrained('issue_reports')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::table('maintenance_tasks', function (Blueprint $table) {
            $table->string('priority', 10)->default('Normal')->after('task');
            $table->string('technician', 100)->nullable();
            $table->text('parts_used')->nullable();
            $table->decimal('cost', 12, 2)->nullable();
            $table->softDeletes();
        });

        Schema::table('preventive_schedules', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::create('preventive_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preventive_schedule_id')->nullable()->constrained('preventive_schedules')->nullOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->string('task_type', 100);
            $table->date('due_on')->nullable();
            $table->date('done_on');
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Booking status becomes a plain string so "Requested" and "Declined" can be added.
        Schema::table('lab_bookings', function (Blueprint $table) {
            $table->string('status', 20)->default('Booked')->change();
        });
        Schema::table('lab_bookings', function (Blueprint $table) {
            $table->foreignId('lab_id')->nullable()->after('id')->constrained('labs')->nullOnDelete();
            $table->string('series_id', 36)->nullable()->index();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision_note', 255)->nullable();
            $table->softDeletes();
        });
        DB::table('lab_bookings')->update(['lab_id' => $defaultLabId]);

        Schema::create('lab_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_id')->nullable()->constrained('labs')->cascadeOnDelete(); // null = every lab
            $table->date('closure_date');
            $table->string('start_time', 5)->nullable();   // null = whole day
            $table->string('end_time', 5)->nullable();
            $table->string('reason', 150);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('closure_date');
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('teacher', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('section_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 30);
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description', 255);
            $table->text('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('must_change_password'));
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('section_students');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('lab_closures');
        Schema::table('lab_bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lab_id');
            $table->dropConstrainedForeignId('requested_by');
            $table->dropConstrainedForeignId('decided_by');
            $table->dropIndex(['series_id']);
            $table->dropColumn(['series_id', 'decision_note', 'deleted_at']);
        });
        Schema::dropIfExists('preventive_logs');
        Schema::table('preventive_schedules', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('maintenance_tasks', fn (Blueprint $t) => $t->dropColumn(['priority', 'technician', 'parts_used', 'cost', 'deleted_at']));
        Schema::dropIfExists('issue_comments');
        Schema::table('issue_reports', fn (Blueprint $t) => $t->dropColumn(['priority', 'deleted_at']));
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lab_id');
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn(['accountable_person', 'acquisition_cost', 'supplier', 'warranty_until', 'disposed_at', 'disposal_reason', 'disposal_reference', 'disposal_remarks']);
        });
        Schema::dropIfExists('labs');
    }
};
