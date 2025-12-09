<?php

namespace App\Http\Controllers;

use App\Models\Section;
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
            ->withCount('students')
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json($sections);
    }

    public function show(Section $section): JsonResponse
    {
        $section->load(['department', 'students', 'subjects'])
            ->loadCount('students');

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
        ]);

        $section = Section::create($validated);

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
        ]);

        $section->update($validated);

        $section->load(['department', 'subjects'])
            ->loadCount('students');

        return response()->json($section);
    }

    public function destroy(Section $section): JsonResponse
    {
        $section->delete();

        return response()->json(null, 204);
    }
}
