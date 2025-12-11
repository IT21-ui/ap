<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->get('per_page', 15);

        $query = Section::query();

        if ($search = $request->get('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($departmentId = $request->get('department_id')) {
            $query->where('department_id', $departmentId);
        }

        if ($yearLevel = $request->get('year_level')) {
            $query->where('year_level', $yearLevel);
        }

        $sections = $query
            ->with('department')
            ->with(['students', 'subjects'])
            ->withCount(['students', 'classes'])
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json($sections);
    }

    public function show(Section $section): JsonResponse
    {
        $section->load(['department', 'students', 'subjects'])
            ->loadCount(['students', 'classes']);

        return response()->json($section);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:sections,name'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'year_level' => ['required', 'integer', 'min:1'],
            'room' => ['nullable', 'string', 'max:255'],
            'max_students' => ['nullable', 'integer', 'min:1'],
            'subjectIds' => ['nullable', 'array'],
            'subjectIds.*' => ['integer', 'exists:subjects,id'],
        ]);

        $section = Section::create($validated);

        // Automatically attach subjects from the same department and year level
        $autoSubjectIds = Subject::query()
            ->where('department_id', $section->department_id)
            ->where('year_level', $section->year_level)
            ->pluck('id')
            ->all();

        if (! empty($autoSubjectIds)) {
            $section->subjects()->syncWithoutDetaching($autoSubjectIds);
        }

        // Attach any explicitly provided subjects
        if (! empty($validated['subjectIds'])) {
            $section->subjects()->syncWithoutDetaching($validated['subjectIds']);
        }

        $section->load(['department', 'subjects'])
            ->loadCount('students');

        return response()->json($section, 201);
    }

    public function update(Request $request, Section $section): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', 'unique:sections,name,' . $section->id],
            'department_id' => ['sometimes', 'required', 'integer', 'exists:departments,id'],
            'year_level' => ['sometimes', 'required', 'integer', 'min:1'],
            'room' => ['nullable', 'string', 'max:255'],
            'max_students' => ['nullable', 'integer', 'min:1'],
            'subjectIds' => ['nullable', 'array'],
            'subjectIds.*' => ['integer', 'exists:subjects,id'],
        ]);

        $section->update($validated);

        // If subjectIds is present in the payload, sync the pivot to match
        if ($request->has('subjectIds')) {
            $section->subjects()->sync($validated['subjectIds'] ?? []);
        }

        $section->load(['department', 'subjects'])
            ->loadCount('students');

        return response()->json($section);
    }

    public function destroy(Section $section): JsonResponse
    {
        $section->delete();

        return response()->json(null, 204);
    }

    public function addSubjects(Request $request, Section $section): JsonResponse
    {
        $validated = $request->validate([
            'subjectIds' => ['required', 'array', 'min:1'],
            'subjectIds.*' => ['integer', 'exists:subjects,id'],
        ]);

        $section->subjects()->syncWithoutDetaching($validated['subjectIds']);

        $section->load(['department', 'students', 'subjects'])
            ->loadCount('students');

        return response()->json($section);
    }

    public function removeSubjects(Request $request, Section $section): JsonResponse
    {
        $validated = $request->validate([
            'subjectIds' => ['required', 'array', 'min:1'],
            'subjectIds.*' => ['integer', 'exists:subjects,id'],
        ]);

        $section->subjects()->detach($validated['subjectIds']);

        $section->load(['department', 'students', 'subjects'])
            ->loadCount('students');

        return response()->json($section);
    }

    public function addSubject(Section $section, Subject $subject): JsonResponse
    {
        $section->subjects()->syncWithoutDetaching([$subject->id]);

        $section->load(['department', 'students', 'subjects'])
            ->loadCount('students');

        return response()->json($section);
    }

    public function removeSubject(Section $section, Subject $subject): JsonResponse
    {
        $section->subjects()->detach($subject->id);

        $section->load(['department', 'students', 'subjects'])
            ->loadCount('students');

        return response()->json($section);
    }

    public function addStudents(Request $request, Section $section): JsonResponse
    {
        $validated = $request->validate([
            'studentIds' => ['required', 'array', 'min:1'],
            'studentIds.*' => ['integer', 'exists:users,id'],
        ]);

        User::whereIn('id', $validated['studentIds'])
            ->update(['section_id' => $section->id]);

        $section->load(['department', 'students', 'subjects'])
            ->loadCount('students');

        return response()->json($section);
    }

    public function removeStudents(Request $request, Section $section): JsonResponse
    {
        $validated = $request->validate([
            'studentIds' => ['required', 'array', 'min:1'],
            'studentIds.*' => ['integer', 'exists:users,id'],
        ]);

        User::whereIn('id', $validated['studentIds'])
            ->where('section_id', $section->id)
            ->update(['section_id' => null]);

        $section->load(['department', 'students', 'subjects'])
            ->loadCount('students');

        return response()->json($section);
    }

    public function addStudent(Section $section, User $user): JsonResponse
    {
        $user->section_id = $section->id;
        $user->save();

        $section->load(['department', 'students', 'subjects'])
            ->loadCount('students');

        return response()->json($section);
    }

    public function removeStudent(Section $section, User $user): JsonResponse
    {
        if ($user->section_id === $section->id) {
            $user->section_id = null;
            $user->save();
        }

        $section->load(['department', 'students', 'subjects'])
            ->loadCount('students');

        return response()->json($section);
    }
}
