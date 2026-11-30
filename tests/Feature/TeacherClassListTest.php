<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Section;
use Tests\TestCase;

/** Teachers see every class list and manage the ones they made; students cannot see them; staff manage all. */
class TeacherClassListTest extends TestCase
{
    private function section(array $o = []): Section
    {
        $s = Section::create($o + ['name' => '12-ICT A', 'teacher' => 'Ms. Cruz', 'subject' => 'Programming']);
        $s->students()->create(['name' => 'Juan Dela Cruz', 'equipment_id' => Equipment::factory()->create(['property_no' => 'PC-031'])->id]);

        return $s;
    }

    public function test_teacher_sees_class_lists_read_only(): void
    {
        $section = $this->section();
        $teacher = $this->reporter('teacher');

        $this->actingAs($teacher)->get('/dashboard')->assertSee('Class Lists');          // in the menu
        $this->actingAs($teacher)->get('/class-lists')->assertOk()
            ->assertSee('12-ICT A')->assertSee('Programming')
            ->assertSee('New class list')                                       // teachers may make their own
            ->assertSee('Edit class list and seat plan – only the person who made it', false); // others' are greyed out
        $this->actingAs($teacher)->get("/class-lists/{$section->id}")->assertOk()
            ->assertSee('Juan Dela Cruz')->assertSee('PC-031')->assertDontSee(route('sections.edit', $section));
    }

    public function test_teacher_cannot_change_someone_elses_class_list(): void
    {
        $section = $this->section();   // made by staff (no creator)
        $teacher = $this->reporter('teacher');

        $this->actingAs($teacher)->get("/class-lists/{$section->id}/edit")->assertForbidden();
        $this->actingAs($teacher)->put("/class-lists/{$section->id}", ['name' => 'Y'])->assertForbidden();
        $this->actingAs($teacher)->delete("/class-lists/{$section->id}")->assertForbidden();
        $this->assertSame('12-ICT A', $section->fresh()->name);
    }

    public function test_teacher_creates_and_edits_their_own_class_list(): void
    {
        $teacher = $this->reporter('teacher');
        $other = $this->reporter('teacher');

        $this->actingAs($teacher)->get('/class-lists/create')->assertOk()->assertSee('value="'.e($teacher->name).'"', false); // teacher pre-filled
        $this->actingAs($teacher)->post('/class-lists', ['name' => '9-Rizal', 'teacher' => $teacher->name, 'subject' => 'ICT 9',
            'students' => [['name' => 'Ana Santos', 'equipment_id' => null]]])->assertSessionHasNoErrors();

        $section = Section::where('name', '9-Rizal')->firstOrFail();
        $this->assertSame($teacher->id, $section->created_by);

        $this->actingAs($teacher)->get("/class-lists/{$section->id}/edit")->assertOk();
        $this->actingAs($teacher)->put("/class-lists/{$section->id}", ['name' => '9-Rizal', 'subject' => 'ICT 9 (2nd sem)',
            'students' => [['name' => 'Ana Santos', 'equipment_id' => null], ['name' => 'Ben Reyes', 'equipment_id' => null]]])->assertSessionHasNoErrors();
        $this->assertSame('ICT 9 (2nd sem)', $section->fresh()->subject);
        $this->assertSame(2, $section->students()->count());

        // Another teacher can look at it but not change it.
        $this->actingAs($other)->get("/class-lists/{$section->id}")->assertOk()->assertDontSee(route('sections.edit', $section));
        $this->actingAs($other)->put("/class-lists/{$section->id}", ['name' => 'Hijacked'])->assertForbidden();
        $this->actingAs($other)->delete("/class-lists/{$section->id}")->assertForbidden();

        // The owner sees "Yours" and can delete it.
        $this->actingAs($teacher)->get('/class-lists')->assertSee('Yours');
        $this->actingAs($teacher)->delete("/class-lists/{$section->id}")->assertSessionHasNoErrors();
        $this->assertNull(Section::find($section->id));
    }

    public function test_staff_can_edit_class_lists_made_by_teachers(): void
    {
        $teacher = $this->reporter('teacher');
        $section = Section::create(['name' => '10-B', 'created_by' => $teacher->id]);
        $this->actingAs($this->custodian())->put("/class-lists/{$section->id}", ['name' => '10-B', 'subject' => 'Fixed by staff'])->assertSessionHasNoErrors();
        $this->assertSame('Fixed by staff', $section->fresh()->subject);
    }

    public function test_my_classes_filter(): void
    {
        $teacher = $this->reporter('teacher');
        $this->section(['name' => '11-A', 'teacher' => $teacher->name]);
        Section::create(['name' => '11-B', 'teacher' => 'Someone Else']);

        $this->actingAs($teacher)->get('/class-lists?mine=1')->assertOk()->assertSee('11-A')->assertDontSee('11-B');
    }

    public function test_students_cannot_see_class_lists(): void
    {
        $section = $this->section();
        $student = $this->reporter('student');

        $this->actingAs($student)->get('/class-lists')->assertForbidden();
        $this->actingAs($student)->get("/class-lists/{$section->id}")->assertForbidden();
        $this->actingAs($student)->get('/dashboard')->assertDontSee(route('sections.index'));
    }

    public function test_staff_still_manage_them(): void
    {
        $section = $this->section();
        $this->actingAs($this->custodian())->get('/class-lists')->assertOk()->assertSee('New class list')->assertSee('Edit class list and seat plan');
        $this->actingAs($this->custodian())->get("/class-lists/{$section->id}")->assertOk()->assertSee(route('sections.edit', $section));
    }
}
