<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Section;
use Tests\TestCase;

/** Class lists keep a subject and a seat plan; choosing the section in a booking fills them in. */
class ClassListSeatPlanTest extends TestCase
{
    public function test_class_list_saves_subject_and_seat_plan(): void
    {
        [$pc1, $pc2] = Equipment::factory()->count(2)->create();

        $this->actingAs($this->custodian())->post('/class-lists', [
            'name' => '12-ICT A', 'teacher' => 'Ms. Cruz', 'subject' => 'Computer Programming 2',
            'students' => [
                ['name' => 'Juan Dela Cruz', 'equipment_id' => $pc1->id],
                ['name' => 'Ana Santos', 'equipment_id' => $pc2->id],
                ['name' => '  ', 'equipment_id' => null],          // blank row is skipped
                ['name' => 'Ben Reyes', 'equipment_id' => null],    // no PC yet
            ],
        ])->assertRedirect('/class-lists')->assertSessionHasNoErrors();

        $section = Section::where('name', '12-ICT A')->firstOrFail();
        $this->assertSame('Computer Programming 2', $section->subject);
        $this->assertSame(3, $section->students()->count());
        $this->assertSame($pc1->id, $section->students()->where('name', 'Juan Dela Cruz')->value('equipment_id'));
        $this->assertNull($section->students()->where('name', 'Ben Reyes')->value('equipment_id'));
    }

    public function test_one_computer_cannot_be_given_to_two_students(): void
    {
        $pc = Equipment::factory()->create();

        $this->actingAs($this->custodian())->post('/class-lists', [
            'name' => '11-STEM B',
            'students' => [['name' => 'Juan', 'equipment_id' => $pc->id], ['name' => 'Ana', 'equipment_id' => $pc->id]],
        ])->assertSessionHasErrorsIn('section', 'seats');

        $this->assertSame(0, Section::count());
    }

    public function test_new_booking_for_a_section_is_prefilled(): void
    {
        $pc = Equipment::factory()->create();
        $section = Section::create(['name' => '12-ICT A', 'teacher' => 'Ms. Cruz', 'subject' => 'Web Development']);
        $section->students()->create(['name' => 'Juan Dela Cruz', 'equipment_id' => $pc->id]);

        $html = $this->actingAs($this->custodian())->get('/bookings/create?section=12-ICT+A')->assertOk()->getContent();

        $this->assertStringContainsString('value="Web Development"', $html);   // purpose filled from the subject
        $this->assertStringContainsString('value="Ms. Cruz"', $html);
        $this->assertStringContainsString('"equipment_id":'.$pc->id, $html);  // seat plan sent to the form
        $this->assertMatchesRegularExpression('/<option value="12-ICT A"\s+selected/', $html);
    }

    public function test_edit_page_shows_the_seat_plan(): void
    {
        $pc = Equipment::factory()->create(['property_no' => 'PC-077']);
        $section = Section::create(['name' => '10-A', 'subject' => 'ICT']);
        $section->students()->create(['name' => 'Ana Santos', 'equipment_id' => $pc->id]);

        $html = $this->actingAs($this->custodian())->get("/class-lists/{$section->id}/edit")->assertOk()
            ->assertSee('Ana Santos')->assertSee('ICT')->getContent();
        $this->assertMatchesRegularExpression('/<option value="'.$pc->id.'" data-lab="\d*" selected>PC-077/', $html);
        $this->actingAs($this->custodian())->get('/class-lists')->assertOk()->assertSee('All seated');
    }
}
