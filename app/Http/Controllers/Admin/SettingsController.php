<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Lab;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Administrator: laboratories and backups. */
class SettingsController extends Controller
{
    public function index()
    {
        $dbPath = config('database.connections.sqlite.database');

        return view('admin.settings', [
            'labs' => Lab::withCount(['equipment', 'bookings'])->orderBy('id')->get(),
            'defaultLabId' => Lab::default()?->id,
            'lastBackup' => Setting::get('last_backup_at'),
            'dbSize' => config('database.default') === 'sqlite' && is_file($dbPath) ? filesize($dbPath) : null,
            'photoCount' => count(Storage::disk('local')->files('issue-photos')),
        ]);
    }

    public function storeLab(Request $request)
    {
        $lab = Lab::create($this->validatedLab($request));

        return back()->with('success', "Laboratory {$lab->name} was added.");
    }

    public function updateLab(Request $request, Lab $lab)
    {
        $data = $this->validatedLab($request, $lab);
        if ($lab->isDefault() && ! $data['is_active']) {
            return back()->with('error', 'The main laboratory cannot be deactivated.');
        }
        $lab->update($data);
        Lab::forgetDefault();

        return back()->with('success', "Laboratory {$lab->name} was updated.");
    }

    /**
     * Downloads a ZIP with a consistent copy of the database and all issue photos.
     * Restore: stop the server, replace database/database.sqlite and storage/app/private/issue-photos with the files in the ZIP.
     */
    public function backup(Request $request)
    {
        abort_unless(config('database.default') === 'sqlite', 400, 'In-app backup supports the SQLite database only.');

        $tmpDir = storage_path('app/backups');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }
        $stamp = now()->format('Ymd_His');
        $dbCopy = $tmpDir."/database_{$stamp}.sqlite";
        $zipPath = $tmpDir."/labtrack_backup_{$stamp}.zip";

        // VACUUM INTO writes a clean, consistent copy even while the system is in use.
        DB::statement('VACUUM INTO ?', [$dbCopy]);

        $zip = new \ZipArchive;
        $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFile($dbCopy, 'database/database.sqlite');
        foreach (Storage::disk('local')->files('issue-photos') as $file) {
            $zip->addFile(Storage::disk('local')->path($file), 'storage/app/private/'.$file);
        }
        $zip->addFromString('README.txt', implode("\r\n", [
            'LabTrack backup created '.now()->format('F j, Y g:i A').' by '.$request->user()->name.'.',
            '',
            'To restore:',
            '1. Stop the LabTrack server.',
            '2. Copy database/database.sqlite over the one in the LabTrack folder.',
            '3. Copy storage/app/private/issue-photos into the LabTrack folder.',
            '4. Start the server again.',
        ]));
        $zip->close();
        @unlink($dbCopy);

        Setting::put('last_backup_at', now()->toDateTimeString());
        ActivityLog::record('backup', 'Backup downloaded', 'System');

        return response()->download($zipPath, basename($zipPath))->deleteFileAfterSend();
    }

    private function validatedLab(Request $request, ?Lab $lab = null): array
    {
        $data = $request->validateWithBag('lab', [
            'name' => ['required', 'string', 'max:100', Rule::unique('labs', 'name')->ignore($lab?->id)],
            'room' => ['nullable', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ], [], ['name' => 'laboratory name']);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }
}
