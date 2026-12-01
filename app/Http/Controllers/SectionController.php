<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Lab;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Class lists: the students of each section and the computer unit each one usually sits at (seat plan).
 * Choosing the section in a booking fills the teacher, the students and their PCs in one step.
 */
class SectionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canViewClassLists(), 403);
        $search = trim((string) $request->query('q'));
        $mine = $request->boolean('mine');
        $canManage = $user->canDo('bookings', 'create');

        $sections = Section::withCount('students')->with('students')
            ->withCount(['students as seated_count' => fn ($q) => $q->whereNotNull('equipment_id')])
            // "My classes": lists the signed-in teacher made, or where they are the usual teacher.
            ->when($mine, fn ($q) => $q->where(fn ($q) => $q->where('created_by', $user->id)->orWhere('teacher', $user->name)))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('teacher', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%")
                ->orWhereHas('students', fn ($s) => $s->where('name', 'like', "%{$search}%"))))
            ->orderBy('name')->paginate(\App\Support\PerPage::from($request))->withQueryString();

        return view('sections.index', compact('sections', 'search', 'mine', 'canManage'));
    }

    /** One class list: subject, teacher, and the seat plan. Staff and teachers can look; editors also get Edit. */
    public function show(Request $request, Section $section)
    {
        abort_unless($request->user()->canViewClassLists(), 403);

        return view('sections.show', [
            'section' => $section->load(['students.equipment', 'creator']),
            'canManage' => $request->user()->canDo('bookings', 'create'),
            'canEdit' => $section->canBeEditedBy($request->user()),
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->canCreateClassLists(), 403);
        // A teacher making a class list is usually its teacher.
        $section = new Section(['teacher' => $request->user()->isTeacher() ? $request->user()->name : null]);

        return view('sections.form', $this->formData($section));
    }

    public function edit(Request $request, Section $section)
    {
        $this->authorizeEdit($request, $section);

        return view('sections.form', $this->formData($section->load('students')));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->canCreateClassLists(), 403);
        [$data, $rows] = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        $section = DB::transaction(function () use ($data, $rows) {
            $section = Section::create($data);
            $this->syncStudents($section, $rows);

            return $section;
        });

        return redirect()->route('sections.index')->with('success', "Class list {$section->name} saved with ".count($rows).' student(s).');
    }

    public function update(Request $request, Section $section)
    {
        $this->authorizeEdit($request, $section);
        [$data, $rows] = $this->validated($request, $section);

        DB::transaction(function () use ($section, $data, $rows) {
            $section->update($data);
            $this->syncStudents($section, $rows);
        });

        return redirect()->route('sections.index')->with('success', "Class list {$section->name} updated (".count($rows).' student(s)).');
    }

    public function destroy(Request $request, Section $section)
    {
        $this->authorizeEdit($request, $section);
        $section->delete();

        return back()->with('success', "Class list {$section->name} was deleted. Past bookings are not affected.");
    }

    /** Booking staff may change any class list; a teacher only the ones they made. */
    private function authorizeEdit(Request $request, Section $section): void
    {
        abort_unless($section->canBeEditedBy($request->user()), 403, 'You can only change the class lists you made.');
    }

    private function formData(Section $section): array
    {
        $seated = $section->exists ? $section->students->pluck('equipment_id')->filter()->all() : [];
        $defaultLabId = Lab::default()?->id;

        return [
            'section' => $section,
            // Working computers, plus any unit already in this seat plan (so it still shows if it broke since).
            'units' => Equipment::where(fn ($q) => $q->assignable())->orWhereIn('id', $seated)
                ->orderBy('property_no')->get()
                ->each(fn ($u) => $u->lab_key = $u->lab_id ?? $defaultLabId),
            'labs' => Lab::active()->orderBy('id')->get(),
            // Accounts offered for "Usual teacher": active teachers first, then staff. A typed name is still allowed.
            'teachers' => User::where('is_active', true)
                ->where(fn ($q) => $q->where('reporter_type', 'teacher')->orWhereIn('role', ['admin', 'custodian']))
                ->orderByRaw("CASE WHEN reporter_type = 'teacher' THEN 0 ELSE 1 END")->orderBy('name')
                ->get(['id', 'name', 'role', 'reporter_type']),
        ];
    }

    /**
     * Students come as rows (students[i][name], students[i][equipment_id]) from the seat-plan form,
     * or as plain text (one name per line) from older forms and pasted lists.
     *
     * @return array{0: array, 1: array<int, array{name: string, equipment_id: ?int}>}
     */
    private function validated(Request $request, ?Section $section = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $raw = $request->input('students');
        $rows = is_array($raw)
            ? collect($raw)->map(fn ($r) => ['name' => (string) ($r['name'] ?? ''), 'equipment_id' => $r['equipment_id'] ?? null])
            : collect(preg_split('/\r\n|\r|\n|;/', (string) $raw))->map(fn ($n) => ['name' => $n, 'equipment_id' => null]);

        // Tidy names, drop blank rows and repeated names (the first one wins).
        $rows = $rows->map(fn ($r) => ['name' => mb_substr(trim(preg_replace('/\s+/', ' ', $r['name'])), 0, 100), 'equipment_id' => $r['equipment_id'] ?: null])
            ->filter(fn ($r) => $r['name'] !== '')
            ->unique(fn ($r) => mb_strtolower($r['name']))
            ->values();
        $request->merge(['seats' => $rows->all()]);

        $data = $request->validateWithBag('section', [
            'name' => ['required', 'string', 'max:50', Rule::unique('sections', 'name')->ignore($section?->id)],
            'teacher' => ['nullable', 'string', 'max:100'],
            'subject' => ['nullable', 'string', 'max:150'],
            'seats' => ['array', 'max:200'],
            'seats.*.equipment_id' => ['nullable', 'integer', Rule::exists('equipment', 'id')],
        ], ['name.unique' => 'A class list for this section already exists.'], ['name' => 'section', 'seats.*.equipment_id' => 'computer unit']);

        // One student per computer.
        $taken = $rows->pluck('equipment_id')->filter();
        if ($taken->count() !== $taken->unique()->count()) {
            $dupe = Equipment::find($taken->duplicates()->first());
            throw \Illuminate\Validation\ValidationException::withMessages(['seats' => "{$dupe?->property_no} is given to more than one student. Each student needs their own computer."])
                ->errorBag('section');
        }

        return [['name' => $data['name'], 'teacher' => $data['teacher'] ?? null, 'subject' => $data['subject'] ?? null], $rows->all()];
    }

    private function syncStudents(Section $section, array $rows): void
    {
        $section->students()->delete();
        foreach ($rows as $r) {
            $section->students()->create(['name' => $r['name'], 'equipment_id' => $r['equipment_id'] ? (int) $r['equipment_id'] : null]);
        }
    }
}
