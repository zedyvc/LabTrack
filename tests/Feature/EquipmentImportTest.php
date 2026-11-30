<?php

namespace Tests\Feature;

use App\Models\Equipment;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EquipmentImportTest extends TestCase
{
    private function csv(array $rows): UploadedFile
    {
        $lines = ['Property No,Name,Type,Brand Model,Serial No,Date Acquired,Location,Status'];
        foreach ($rows as $r) {
            $lines[] = implode(',', $r);
        }

        return UploadedFile::fake()->createWithContent('inventory.csv', implode("\n", $lines)."\n");
    }

    /** TC-21 */
    public function test_valid_rows_are_previewed_then_imported(): void
    {
        $c = $this->custodian();
        $rows = [];
        for ($i = 1; $i <= 40; $i++) {
            $rows[] = [sprintf('PC-%03d', $i), 'Dell Desktop', 'Computer', 'Dell OptiPlex', "SN{$i}", '2024-06-10', "Station {$i}", 'Working'];
        }

        $this->actingAs($c)->post('/equipment/import/preview', ['file' => $this->csv($rows)])->assertRedirect('/equipment/import');
        $this->assertSame(40, session('equipment_import_preview')['valid']);
        $this->assertSame(0, Equipment::count(), 'Nothing is saved before confirmation.');

        $this->actingAs($c)->get('/equipment/import')->assertSee('40 valid');

        $this->actingAs($c)->post('/equipment/import/confirm')->assertRedirect('/equipment/import');
        $this->assertSame(40, Equipment::count());
    }

    /** TC-22 */
    public function test_duplicate_and_invalid_rows_are_flagged_and_skipped(): void
    {
        Equipment::factory()->create(['property_no' => 'PC-014']);
        $c = $this->custodian();

        $this->actingAs($c)->post('/equipment/import/preview', ['file' => $this->csv([
            ['PC-001', 'Dell Desktop', 'Computer', '', '', '2024-06-10', 'Station 1', 'Working'],
            ['PC-014', 'HP Desktop', 'Computer', '', '', '2024-06-10', 'Station 14', 'Working'],  // duplicate in DB
            ['MON-030', '', 'Monitor', '', '', '2024-06-10', '', 'Working'],                     // missing name
            ['PC-001', 'Dup in file', 'Computer', '', '', '', '', 'Working'],                      // duplicate in file
            ['PC-050', 'Bad status', 'Computer', '', '', '', '', 'Broken'],                       // invalid status
            ['PC-051', 'Bad date', 'Computer', '', '', '31/31/2024', '', 'Working'],              // invalid date
            ['PC-052', 'System unit', 'System Unit', '', '', '06/10/2024', '', 'under repair'],   // synonym + case
        ])]);

        $preview = session('equipment_import_preview');
        $this->assertSame(2, $preview['valid']);
        $this->assertSame(5, $preview['invalid']);

        $this->actingAs($c)->post('/equipment/import/confirm');
        $this->assertTrue(Equipment::where('property_no', 'PC-001')->exists());
        $pc52 = Equipment::where('property_no', 'PC-052')->firstOrFail();
        $this->assertSame('Computer', $pc52->type);
        $this->assertSame('Under Repair', $pc52->status);
        $this->assertSame('2024-06-10', $pc52->date_acquired->toDateString());
        $this->assertSame(3, Equipment::count()); // PC-014 (existing) + 2 imported
        $this->assertCount(5, session('import_summary')['skipped']);
    }

    public function test_xlsx_template_downloads_and_can_be_imported(): void
    {
        $c = $this->custodian();
        $response = $this->actingAs($c)->get('/equipment/import/template/xlsx');
        $response->assertOk();

        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        file_put_contents($path, $response->streamedContent() ?: file_get_contents($response->getFile()->getPathname()));
        $file = new UploadedFile($path, 'equipment_import_template.xlsx', null, null, true);

        $this->actingAs($c)->post('/equipment/import/preview', ['file' => $file])->assertSessionHasNoErrors();
        $this->assertSame(2, session('equipment_import_preview')['valid']);
        @unlink($path);
    }

    /** TC-23 */
    public function test_pdf_upload_is_rejected(): void
    {
        $this->actingAs($this->custodian())
            ->post('/equipment/import/preview', ['file' => UploadedFile::fake()->create('inventory.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors(['file' => 'Only CSV or XLSX files are accepted. Please use the provided template.']);
    }

    /** TC-24 */
    public function test_reporter_cannot_open_import(): void
    {
        $r = $this->reporter();
        $this->actingAs($r)->get('/equipment/import')->assertForbidden();
        $this->actingAs($r)->post('/equipment/import/preview', ['file' => $this->csv([])])->assertForbidden();
    }
}
