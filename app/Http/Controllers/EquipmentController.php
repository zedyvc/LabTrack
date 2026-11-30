<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Equipment;
use App\Models\Lab;
use App\Support\Qr;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EquipmentController extends Controller
{
    public const FILTERS = ['q', 'status', 'type', 'lab'];

    public function index(Request $request)
    {
        $filters = $request->only(self::FILTERS) + ['status' => 'active'];

        $equipment = Equipment::query()
            ->with(['parent:id,property_no', 'lab:id,name'])
            ->withCount('components')
            ->filter($filters)
            ->orderBy('property_no')
            ->paginate(\App\Support\PerPage::from($request))
            ->withQueryString();

        return view('equipment.index', [
            'equipment' => $equipment,
            'status' => $filters['status'],
            'type' => $filters['type'] ?? null,
            'search' => trim((string) ($filters['q'] ?? '')),
            'labFilter' => $filters['lab'] ?? null,
        ] + $this->formOptions());
    }

    public function show(Equipment $equipment)
    {
        $equipment->load([
            'issueReports' => fn ($q) => $q->with('reporter')->latest('report_date')->latest(),
            'maintenanceTasks' => fn ($q) => $q->with('assignee')->latest('scheduled_date')->latest(),
            'preventiveSchedules' => fn ($q) => $q->orderBy('next_due'),
            'preventiveLogs' => fn ($q) => $q->with('doneBy')->latest('done_on')->limit(15),
            'components', 'parent', 'lab',
        ]);

        return view('equipment.show', [
            'equipment' => $equipment,
            'lastUse' => $equipment->lastUse(),
            'history' => $equipment->usageHistory(),
            'activity' => ActivityLog::with('user')->where('subject_type', 'Equipment')->where('subject_id', $equipment->id)
                ->latest('created_at')->latest('id')->limit(15)->get(),
            'qr' => Qr::svg(Qr::equipmentUrl($equipment), 112),
        ] + $this->formOptions());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $equipment = Equipment::create($data);

        return redirect()->route('equipment.index')->with('success', "Equipment {$equipment->property_no} was added.");
    }

    public function update(Request $request, Equipment $equipment)
    {
        $data = $this->validated($request, $equipment);
        $equipment->update($data);

        return back()->with('success', "Equipment {$equipment->property_no} was updated.");
    }

    /** Archive = take out of the inventory, with the disposal details for the property office. */
    public function archive(Request $request, Equipment $equipment)
    {
        $data = $request->validateWithBag('archive', [
            'disposal_reason' => ['required', Rule::in(Equipment::DISPOSAL_REASONS)],
            'disposed_at' => ['required', 'date', 'before_or_equal:today'],
            'disposal_reference' => ['nullable', 'string', 'max:100'],
            'disposal_remarks' => ['nullable', 'string', 'max:1000'],
        ], [], ['disposal_reason' => 'reason', 'disposed_at' => 'date', 'disposal_reference' => 'reference no.']);

        $equipment->update($data + ['status' => 'Archived']);
        // Peripherals stay in the inventory but are no longer grouped under an archived unit.
        $equipment->components()->update(['parent_id' => null]);

        return back()->with('success', "Equipment {$equipment->property_no} was archived ({$data['disposal_reason']}). It stays in history but can no longer be selected for new reports, tasks, or bookings.");
    }

    public function restore(Equipment $equipment)
    {
        $equipment->update([
            'status' => 'Working', 'disposed_at' => null, 'disposal_reason' => null, 'disposal_reference' => null, 'disposal_remarks' => null,
        ]);

        return back()->with('success', "Equipment {$equipment->property_no} was restored as Working.");
    }

    /** Printable sheet of QR labels for the units in the current filter (or the chosen ids). */
    public function labels(Request $request)
    {
        $ids = array_filter(array_map('intval', (array) $request->query('ids', [])));

        $items = Equipment::query()
            ->when($ids, fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->filter($request->only(self::FILTERS) + ['status' => 'active']))
            ->orderBy('property_no')
            ->limit(300)
            ->get();

        return view('equipment.labels', [
            'items' => $items->map(fn ($e) => ['e' => $e, 'qr' => Qr::svg(Qr::equipmentUrl($e), 110)]),
            'localWarning' => Qr::usesLocalAddress(),
        ]);
    }

    public function qr(Equipment $equipment)
    {
        return response(Qr::svg(Qr::equipmentUrl($equipment), 300), 200, ['Content-Type' => 'image/svg+xml']);
    }

    /** Validation rules for add and edit. */
    public static function rules(?Equipment $equipment = null): array
    {
        return [
            'property_no' => ['required', 'string', 'max:50', Rule::unique('equipment', 'property_no')->ignore($equipment?->id)],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(Equipment::TYPES)],
            'brand_model' => ['nullable', 'string', 'max:100'],
            'serial_no' => ['nullable', 'string', 'max:100'],
            'date_acquired' => ['nullable', 'date', 'before_or_equal:today'],
            'location' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(Equipment::STATUSES)],
            'lab_id' => ['nullable', Rule::exists('labs', 'id')],
            'parent_id' => [
                'nullable',
                Rule::exists('equipment', 'id')->where(fn ($q) => $q->where('type', 'Computer')->where('status', '!=', 'Archived')),
                Rule::notIn(array_filter([$equipment?->id])),
            ],
            'accountable_person' => ['nullable', 'string', 'max:100'],
            'acquisition_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'supplier' => ['nullable', 'string', 'max:100'],
            'warranty_until' => ['nullable', 'date'],
        ];
    }

    private function validated(Request $request, ?Equipment $equipment = null): array
    {
        $request->merge(['property_no' => strtoupper(trim((string) $request->input('property_no')))]);

        $data = $request->validate(self::rules($equipment), [
            'property_no.unique' => 'This property number is already used by another equipment record.',
            'parent_id.exists' => 'A unit can only be grouped under a computer (system unit) that is not archived.',
            'parent_id.not_in' => 'A unit cannot be grouped under itself.',
        ], ['parent_id' => 'workstation', 'lab_id' => 'laboratory']);

        // Archiving goes through the Archive action so the disposal details are recorded.
        if ($data['status'] === 'Archived' && $equipment?->status !== 'Archived') {
            $data['status'] = $equipment?->status ?? 'Working';
            session()->flash('error', 'Use the Archive button to archive a unit, so the disposal reason is recorded.');
        }
        // Only peripherals are grouped under a computer.
        if ($data['type'] === 'Computer') {
            $data['parent_id'] = null;
        }
        $data['lab_id'] = $data['lab_id'] ?? Lab::default()?->id;

        return $data;
    }

    private function formOptions(): array
    {
        return [
            'labs' => Lab::orderBy('id')->get(),
            'workstations' => Equipment::where('type', 'Computer')->selectable()->orderBy('property_no')->get(['id', 'property_no', 'name']),
        ];
    }
}
