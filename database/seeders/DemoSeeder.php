<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Equipment;
use App\Models\IssueComment;
use App\Models\IssueReport;
use App\Models\Lab;
use App\Models\LabBooking;
use App\Models\LabClosure;
use App\Models\MaintenanceTask;
use App\Models\PreventiveLog;
use App\Models\PreventiveSchedule;
use App\Models\Section;
use App\Models\User;
use App\Notifications\LabTrackNotice;
use Illuminate\Database\Seeder;

/**
 * Sample data for demonstration and user acceptance testing.
 * All demo accounts use the password: password
 */
class DemoSeeder extends Seeder
{
    private const STUDENTS = [
        'Juan Dela Cruz', 'Ana Santos', 'Mark Uy', 'Maria Clara Reyes', 'Jose Rizal Mercado', 'Andrea Villanueva',
        'Carlo Bautista', 'Kristine Ramos', 'Miguel Navarro', 'Patricia Gonzales', 'Rafael Aquino', 'Bea Mendoza',
        'Joshua Castillo', 'Nicole Flores', 'Paolo Garcia', 'Angelica Torres', 'Daniel Pascual', 'Camille Rivera',
        'Gabriel Soriano', 'Jasmine Dizon', 'Kevin Manalo', 'Liza Ocampo', 'Ramon Salazar', 'Trisha Valdez',
        'Vincent Lim', 'Hannah Co', 'Jerome Santiago', 'Erika Domingo', 'Francis Cruz', 'Grace Tan',
    ];

    public function run(): void
    {
        // Demo data is not written to the activity log.
        ActivityLog::withoutLogging(fn () => $this->seedDemo());
    }

    private function seedDemo(): void
    {
        $labId = Lab::default()?->id;

        // ---------- Accounts ----------
        $admin = User::create(['name' => 'Maria Reyes', 'username' => 'admin', 'email' => 'maria.reyes@school.edu', 'password' => 'password', 'role' => 'admin']);
        $custodian = User::create(['name' => 'Jose Dela Cruz', 'username' => 'custodian', 'email' => 'jose.delacruz@school.edu', 'password' => 'password', 'role' => 'custodian']);
        $ana = User::create(['name' => 'Ana Cruz', 'username' => 'student', 'email' => 'ana.cruz@student.edu', 'password' => 'password', 'role' => 'reporter', 'reporter_type' => 'student']);
        $teacher = User::create(['name' => 'Liza Santos', 'username' => 'teacher', 'email' => 'liza.santos@school.edu', 'password' => 'password', 'role' => 'reporter', 'reporter_type' => 'teacher']);
        User::create(['name' => 'Mark Lee', 'username' => 'marklee', 'email' => 'mark.lee@student.edu', 'password' => 'password', 'role' => 'reporter', 'reporter_type' => 'student', 'is_active' => false]);
        User::create(['name' => 'Jenny Lim', 'username' => 'jennylim', 'email' => 'jenny.lim@student.edu', 'password' => 'password', 'role' => 'reporter', 'reporter_type' => 'student']);

        // ---------- Equipment ----------
        $notWorking = ['PC-014' => 'Under Repair', 'PC-022' => 'Defective', 'PC-031' => 'Under Repair', 'PC-037' => 'Defective', 'PC-040' => 'Under Repair'];
        $pcs = [];
        for ($i = 1; $i <= 40; $i++) {
            $no = sprintf('PC-%03d', $i);
            $hp = $i % 3 === 0;
            $pcs[$no] = Equipment::create([
                'property_no' => $no,
                'name' => $hp ? 'HP Desktop' : 'Dell Desktop',
                'type' => 'Computer',
                'brand_model' => $hp ? 'HP ProDesk 400 G6' : 'Dell OptiPlex 3080',
                'serial_no' => ($hp ? 'HP400-' : 'DL3080-').sprintf('%03d', $i),
                'date_acquired' => $i <= 20 ? '2023-08-21' : '2024-06-10',
                'location' => 'Station '.$i.', Row '.(int) ceil($i / 10),
                'status' => $notWorking[$no] ?? 'Working',
                'lab_id' => $labId,
                'accountable_person' => 'Jose Dela Cruz',
                'acquisition_cost' => $hp ? 32500 : 35800,
                'supplier' => $hp ? 'Davao Computer Hub' : 'ABC Computer Center',
                'warranty_until' => $i <= 20 ? '2026-08-21' : '2027-06-10',
            ]);
        }

        $others = [
            ['MON-022', 'AOC Monitor', 'Monitor', 'AOC 22B1HS', 'AOC22-022', '2024-06-10', 'Station 22', 'Defective'],
            ['MON-023', 'AOC Monitor', 'Monitor', 'AOC 22B1HS', 'AOC22-023', '2024-06-10', 'Station 23', 'Working'],
            ['KB-005', 'Logitech Keyboard', 'Keyboard', 'Logitech K120', 'LGK120-005', '2024-06-10', 'Station 5', 'Working'],
            ['MS-009', 'Logitech Mouse', 'Mouse', 'Logitech B100', 'LGB100-009', '2024-06-10', 'Station 9', 'Working'],
            ['PRN-001', 'Epson Printer', 'Printer', 'Epson L3210', 'EPS-L3210-001', '2023-08-21', 'Teacher Desk', 'Working'],
            ['PRN-002', 'Epson Printer', 'Printer', 'Epson L3210', 'EPS-L3210-002', '2023-08-21', 'Teacher Desk', 'Working'],
            ['RTR-001', 'TP-Link Router', 'Network', 'TP-Link Archer C6', 'TPL-C6-001', '2023-08-21', 'Server Area', 'Working'],
            ['SW-001', 'TP-Link Switch', 'Network', 'TP-Link TL-SG1024', 'TPL-SG-001', '2023-08-21', 'Server Area', 'Working'],
            ['PRJ-001', 'Epson Projector', 'Projector', 'Epson EB-X51', 'EPS-X51-001', '2022-07-15', 'Front of room', 'Working'],
            ['PC-OLD-01', 'Acer Desktop (old)', 'Computer', 'Acer Veriton M200', 'ACR-M200-01', '2016-06-01', 'Storage', 'Archived'],
        ];
        $eq = [];
        foreach ($others as [$no, $name, $type, $bm, $sn, $date, $loc, $status]) {
            $eq[$no] = Equipment::create(compact('name', 'type', 'status') + [
                'property_no' => $no, 'brand_model' => $bm, 'serial_no' => $sn, 'date_acquired' => $date, 'location' => $loc, 'lab_id' => $labId,
                'accountable_person' => 'Jose Dela Cruz',
            ]);
        }
        $eq['PC-OLD-01']->update(['disposed_at' => '2025-06-15', 'disposal_reason' => 'Unserviceable / condemned', 'disposal_reference' => 'IIRUP 2025-014']);

        // Peripherals grouped under their workstation
        foreach (['MON-022' => 'PC-022', 'MON-023' => 'PC-023', 'KB-005' => 'PC-005', 'MS-009' => 'PC-009'] as $part => $pc) {
            $eq[$part]->update(['parent_id' => $pcs[$pc]->id]);
        }

        // ---------- Issue reports + maintenance ----------
        $i1 = IssueReport::create(['equipment_id' => $eq['MON-022']->id, 'reporter_id' => $ana->id, 'submitted_by' => $ana->id, 'report_date' => today()->subDays(1), 'description' => 'Monitor has no display even though the power light is on.', 'priority' => 'High', 'status' => 'Reported']);
        $i2 = IssueReport::create(['equipment_id' => $pcs['PC-031']->id, 'reporter_id' => $teacher->id, 'submitted_by' => $teacher->id, 'report_date' => today()->subDays(3), 'description' => 'Mouse is double-clicking and the system unit restarts by itself.', 'status' => 'In Progress']);
        $i3 = IssueReport::create(['equipment_id' => $eq['PRN-002']->id, 'reporter_id' => $teacher->id, 'submitted_by' => $custodian->id, 'report_date' => today()->subDays(6), 'description' => 'Printer paper jam on every print job.', 'status' => 'Resolved']);
        $i4 = IssueReport::create(['equipment_id' => $pcs['PC-014']->id, 'reporter_id' => $ana->id, 'submitted_by' => $ana->id, 'report_date' => today()->subDays(4), 'description' => 'System does not start; beeps three times on power on.', 'priority' => 'Urgent', 'status' => 'In Progress']);
        IssueReport::create(['equipment_id' => $pcs['PC-022']->id, 'reporter_id' => $ana->id, 'submitted_by' => $ana->id, 'report_date' => today()->subDays(2), 'description' => 'Keyboard keys "E" and "R" are not working.', 'status' => 'Reported']);

        MaintenanceTask::create(['equipment_id' => $pcs['PC-014']->id, 'issue_report_id' => $i4->id, 'assigned_to' => $custodian->id, 'task' => 'Repair desktop (no boot, RAM check)', 'scheduled_date' => today()->subDays(3), 'status' => 'In Progress']);
        MaintenanceTask::create(['equipment_id' => $pcs['PC-031']->id, 'issue_report_id' => $i2->id, 'assigned_to' => $admin->id, 'task' => 'Routine inspection and mouse replacement', 'scheduled_date' => today()->addDay(), 'status' => 'Scheduled']);
        MaintenanceTask::create(['equipment_id' => $eq['PRN-001']->id, 'assigned_to' => $custodian->id, 'task' => 'Clean paper feed rollers', 'scheduled_date' => today(), 'status' => 'Pending']);
        MaintenanceTask::create(['equipment_id' => $eq['PRN-002']->id, 'issue_report_id' => $i3->id, 'assigned_to' => $custodian->id, 'task' => 'Fix paper jam', 'scheduled_date' => today()->subDays(5), 'status' => 'Completed', 'actions_taken' => 'Removed torn paper, cleaned rollers, test print OK.', 'completed_at' => today()->subDays(5), 'parts_used' => 'Pickup roller', 'cost' => 450]);
        MaintenanceTask::create(['equipment_id' => $pcs['PC-007']->id, 'assigned_to' => $custodian->id, 'task' => 'Replace keyboard', 'scheduled_date' => today()->subDays(12), 'status' => 'Completed', 'actions_taken' => 'Replaced with spare Logitech K120 keyboard.', 'completed_at' => today()->subDays(12), 'parts_used' => 'Logitech K120 keyboard', 'cost' => 380]);
        MaintenanceTask::create(['equipment_id' => $pcs['PC-022']->id, 'assigned_to' => $custodian->id, 'task' => 'Check keyboard and replace if needed', 'priority' => 'High', 'scheduled_date' => today()->subDays(2), 'status' => 'Pending']);

        IssueComment::create(['issue_report_id' => $i2->id, 'user_id' => $custodian->id, 'body' => 'I checked the unit. The mouse will be replaced and the power supply tested tomorrow.']);
        IssueComment::create(['issue_report_id' => $i2->id, 'user_id' => $teacher->id, 'body' => 'Thank you. My class uses that station on Thursday.']);

        // ---------- Preventive schedules ----------
        foreach ($pcs as $no => $pc) {
            $n = (int) substr($no, 3);
            $last = today()->subDays(20 + ($n % 15));
            $schedule = PreventiveSchedule::create(['equipment_id' => $pc->id, 'task_type' => 'Cleaning', 'frequency_days' => 30, 'last_done' => $last, 'next_due' => $last->copy()->addDays(30)]);
            // Completion log: the last cleaning (some done a few days late) and the one before it.
            $late = $n % 4 === 0 ? 3 : 0;
            PreventiveLog::create(['preventive_schedule_id' => $schedule->id, 'equipment_id' => $pc->id, 'task_type' => 'Cleaning', 'due_on' => $last->copy()->subDays($late), 'done_on' => $last, 'done_by' => $custodian->id, 'notes' => $n % 5 === 0 ? 'Removed heavy dust from the CPU fan.' : null]);
            PreventiveLog::create(['preventive_schedule_id' => $schedule->id, 'equipment_id' => $pc->id, 'task_type' => 'Cleaning', 'due_on' => $last->copy()->subDays(30), 'done_on' => $last->copy()->subDays(31), 'done_by' => $custodian->id]);
        }
        foreach (['PC-001', 'PC-002', 'PC-003', 'PC-004', 'PC-005'] as $no) {
            PreventiveSchedule::create(['equipment_id' => $pcs[$no]->id, 'task_type' => 'Software Update', 'frequency_days' => 90, 'last_done' => today()->subDays(92), 'next_due' => today()->subDays(2)]);
        }
        PreventiveSchedule::create(['equipment_id' => $eq['RTR-001']->id, 'task_type' => 'Inspection', 'frequency_days' => 60, 'last_done' => today()->subDays(55), 'next_due' => today()->addDays(5)]);
        PreventiveSchedule::create(['equipment_id' => $eq['PRJ-001']->id, 'task_type' => 'Cleaning', 'frequency_days' => 90, 'last_done' => today()->subDays(90), 'next_due' => today()]);

        // ---------- Laboratory bookings ----------
        $working = collect($pcs)->filter(fn ($pc) => $pc->status === 'Working')->values();
        $sessions = [
            // [days ago, section, teacher, purpose, start, end, students, overstay minutes]
            [6, '12-ICT A', 'Ms. Cruz', 'Programming activity', '08:00', '10:00', 25, 0],
            [5, '11-STEM B', 'Mr. Reyes', 'Research encoding', '13:00', '15:00', 18, 12],
            [4, '12-HUMSS C', 'Ms. Lim', 'Online assessment', '20:00', '22:00', 20, 0],
            [3, '11-ICT B', 'Mr. Tan', 'Spreadsheet exercise', '08:00', '09:30', 30, 0],
            [2, '11-STEM B', 'Mr. Reyes', 'Research encoding', '15:30', '17:00', 22, 25],
            [2, '12-ICT A', 'Ms. Cruz', 'Laravel project work', '18:00', '20:00', 15, 0],
            [1, '12-HUMSS C', 'Ms. Lim', 'Typing practice', '10:00', '12:00', 28, 0],
        ];

        foreach ($sessions as $idx => [$daysAgo, $section, $teacherName, $purpose, $start, $end, $count, $over]) {
            $date = today()->subDays($daysAgo);
            $timeIn = $date->copy()->setTimeFromTimeString($start)->addMinutes(3 + $idx);
            $timeOut = $date->copy()->setTimeFromTimeString($end)->addMinutes($over ?: -(5 + $idx));

            $booking = LabBooking::create([
                'lab_id' => $labId,
                'recorded_by' => $custodian->id, 'section' => $section, 'teacher_in_charge' => $teacherName, 'purpose' => $purpose,
                'booking_date' => $date, 'start_time' => $start, 'end_time' => $end, 'number_of_students' => $count,
                'time_in' => $timeIn, 'time_out' => $timeOut, 'status' => 'Completed', 'overstay_minutes' => $over,
            ]);
            $this->addStudents($booking, $count, $working, $idx);
        }

        LabBooking::create([
            'recorded_by' => $custodian->id, 'section' => '11-ICT B', 'teacher_in_charge' => 'Mr. Tan', 'purpose' => 'Hardware lecture',
            'booking_date' => today()->subDays(1), 'start_time' => '14:00', 'end_time' => '15:00', 'number_of_students' => 1, 'status' => 'No-show',
        ])->students()->create(['student_name' => 'Kevin Manalo']);

        // Today: an evening session (the manuscript's 8:00 PM – 10:00 PM example) and tomorrow's booking.
        $tonight = LabBooking::create([
            'recorded_by' => $custodian->id, 'section' => '12-HUMSS C', 'teacher_in_charge' => 'Ms. Lim', 'purpose' => 'Online assessment',
            'booking_date' => today(), 'start_time' => '20:00', 'end_time' => '22:00', 'number_of_students' => 0, 'status' => 'Booked',
        ]);
        $this->addStudents($tonight, 20, $working, 3);

        $tomorrow = LabBooking::create([
            'recorded_by' => $custodian->id, 'section' => '12-ICT A', 'teacher_in_charge' => 'Ms. Cruz', 'purpose' => 'Programming activity',
            'booking_date' => today()->addDay(), 'start_time' => '13:00', 'end_time' => '15:00', 'number_of_students' => 0, 'status' => 'Booked',
        ]);
        $this->addStudents($tomorrow, 12, $working, 0, assignUnits: false);

        // ---------- Class lists ----------
        // Each class has a subject (fills a booking's purpose) and a seat plan (each student's usual PC).
        $classes = [
            '12-ICT A' => ['Ms. Cruz', 'Computer Programming 2'],
            '11-STEM B' => ['Mr. Reyes', 'Empowerment Technologies'],
            '12-HUMSS C' => ['Ms. Lim', 'Media and Information Literacy'],
            '11-ICT B' => ['Mr. Tan', 'Computer Systems Servicing'],
        ];
        foreach ($classes as $name => [$t, $subject]) {
            $section = Section::create(['name' => $name, 'teacher' => $t, 'subject' => $subject]);
            $offset = crc32($name) % count(self::STUDENTS);
            foreach (range(0, 19) as $k) {
                $section->students()->create([
                    'name' => self::STUDENTS[($k + $offset) % count(self::STUDENTS)],
                    'equipment_id' => $working[$k]->id ?? null,
                ]);
            }
        }

        // ---------- A teacher's request waiting for approval, and an upcoming closure ----------
        $request = LabBooking::create([
            'lab_id' => $labId, 'section' => '11-STEM B', 'teacher_in_charge' => $teacher->name, 'purpose' => 'Research paper encoding',
            'booking_date' => today()->addDays(2), 'start_time' => '15:30', 'end_time' => '17:00', 'number_of_students' => 22,
            'status' => 'Requested', 'requested_by' => $teacher->id, 'remarks' => 'We also need the printer.',
        ]);
        LabClosure::create(['lab_id' => null, 'closure_date' => today()->addDays(5), 'reason' => 'Quarterly examination week', 'created_by' => $admin->id]);

        // ---------- Notifications ----------
        foreach ([$admin, $custodian] as $staff) {
            $staff->notify(new LabTrackNotice('Booking request from '.$teacher->name, '11-STEM B · '.$request->booking_date->format('M j').' · '.$request->scheduleLabel(), '/bookings?date='.$request->booking_date->toDateString(), 'bi-calendar-plus', 'accent'));
            $staff->notify(new LabTrackNotice('New issue: MON-022 (High)', 'Monitor has no display even though the power light is on. — reported by Ana Cruz', '/issues/'.$i1->id, 'bi-exclamation-triangle', 'warning'));
        }
        $ana->notify(new LabTrackNotice('Issue #'.$i4->id.' is now Checking', 'PC-014 is being checked by the custodian.', '/issues/'.$i4->id, 'bi-hourglass-split', 'warning'));
    }

    private function addStudents(LabBooking $booking, int $count, $working, int $offset, bool $assignUnits = true): void
    {
        $count = min($count, $working->count());
        for ($s = 0; $s < $count; $s++) {
            $name = self::STUDENTS[($s + $offset * 3) % count(self::STUDENTS)];
            if ($s >= count(self::STUDENTS)) {
                $name .= ' '.chr(65 + intdiv($s, count(self::STUDENTS)));
            }
            $booking->students()->create([
                'student_name' => $name,
                'equipment_id' => $assignUnits ? $working[($s + $offset) % $working->count()]->id : null,
            ]);
        }
        $booking->update(['number_of_students' => $count]);
    }
}
