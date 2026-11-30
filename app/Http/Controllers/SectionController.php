<?php

namespace App\Http\Controllers;

use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Class lists: saved student names per section, used to fill a booking in one click. */
class SectionController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));

        $sections = Section::withCount('students')->with('students')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('teacher', 'like', "%{$search}%")
                ->orWhereHas('students', fn ($s) => $s->where('name', 'like', "%{$search}%")))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('sections.index', compact('sections', 'search'));
    }

    public function store(Request $request)
    {
        [$data, $names] = $this->validated($request);

        $section = DB::transaction(function () use ($data, $names) {
            $section = Section::create($data);
            $this->syncNames($section, $names);

            return $section;
        });

        return back()->with('success', "Class list {$section->name} saved with ".count($names).' student(s).');
    }

    public function update(Request $request, Section $section)
    {
        [$data, $names] = $this->validated($request, $section);

        DB::transaction(function () use ($section, $data, $names) {
            $section->update($data);
            $this->syncNames($section, $names);
        });

        return back()->with('success', "Class list {$section->name} updated (".count($names).' student(s)).');
    }

    public function destroy(Section $section)
    {
        $section->delete();

        return back()->with('success', "Class list {$section->name} was deleted. Past bookings are not affected.");
    }

    private function validated(Request $request, ?Section $section = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $data = $request->validateWithBag('section', [
            'name' => ['required', 'string', 'max:50', Rule::unique('sections', 'name')->ignore($section?->id)],
            'teacher' => ['nullable', 'string', 'max:100'],
            'students' => ['nullable', 'string', 'max:20000'],
        ], ['name.unique' => 'A class list for this section already exists.'], ['name' => 'section']);

        $names = collect(preg_split('/\r\n|\r|\n|;/', (string) ($data['students'] ?? '')))
            ->map(fn ($n) => trim(preg_replace('/\s+/', ' ', $n)))
            ->filter()
            ->map(fn ($n) => mb_substr($n, 0, 100))
            ->unique(fn ($n) => mb_strtolower($n))
            ->values()->all();
        unset($data['students']);

        return [$data, $names];
    }

    private function syncNames(Section $section, array $names): void
    {
        $section->students()->delete();
        foreach ($names as $name) {
            $section->students()->create(['name' => $name]);
        }
    }
}
