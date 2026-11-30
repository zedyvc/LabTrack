<?php

namespace App\Http\Controllers;

use App\Exports\EquipmentTemplateExport;
use App\Services\EquipmentImportService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

class EquipmentImportController extends Controller
{
    private const SESSION_KEY = 'equipment_import_preview';

    public function create(Request $request)
    {
        return view('equipment.import', [
            'preview' => $request->session()->get(self::SESSION_KEY),
            'summary' => $request->session()->get('import_summary'),
        ]);
    }

    public function template(string $format = 'xlsx')
    {
        return $format === 'csv'
            ? Excel::download(new EquipmentTemplateExport, 'equipment_import_template.csv', ExcelFormat::CSV)
            : Excel::download(new EquipmentTemplateExport, 'equipment_import_template.xlsx', ExcelFormat::XLSX);
    }

    public function preview(Request $request, EquipmentImportService $service)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'extensions:csv,xlsx', 'mimes:csv,txt,xlsx,zip'],
        ], [
            'file.extensions' => 'Only CSV or XLSX files are accepted. Please use the provided template.',
            'file.mimes' => 'Only CSV or XLSX files are accepted. Please use the provided template.',
        ]);

        try {
            $result = $service->parse($request->file('file'));
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['file' => 'The file could not be read. Make sure it follows the template. ('.$e->getMessage().')']);
        }

        if (empty($result['rows'])) {
            return back()->withErrors(['file' => 'No equipment rows were found in the file. Check that the first row contains the template headings.']);
        }

        $request->session()->put(self::SESSION_KEY, $result + ['filename' => $request->file('file')->getClientOriginalName()]);

        return redirect()->route('equipment.import');
    }

    public function confirm(Request $request, EquipmentImportService $service)
    {
        $preview = $request->session()->pull(self::SESSION_KEY);
        if (! $preview) {
            return redirect()->route('equipment.import')->withErrors(['file' => 'The preview has expired. Please upload the file again.']);
        }

        $summary = $service->import($preview['rows']);

        return redirect()->route('equipment.import')
            ->with('import_summary', $summary)
            ->with('success', "{$summary['imported']} equipment record(s) imported, ".count($summary['skipped']).' skipped.');
    }

    public function cancel(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('equipment.import');
    }
}
