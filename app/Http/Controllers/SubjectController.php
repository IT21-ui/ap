<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->get('per_page', 15);

        $query = Subject::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($departmentId = $request->get('department_id')) {
            $query->where('department_id', $departmentId);
        }

        if ($yearLevel = $request->get('year_level')) {
            $query->where('year_level', $yearLevel);
        }

        $subjects = $query
            ->with('department')
            ->with('sections')
            ->withCount('classes')
            ->orderBy('code')
            ->paginate($perPage);

        return response()->json($subjects);
    }

    public function show(Subject $subject): JsonResponse
    {
        $subject->load(['department', 'sections'])
            ->loadCount('classes');

        return response()->json($subject);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255', 'unique:subjects,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'units' => ['required', 'integer', 'min:0'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'year_level' => ['required', 'integer', 'min:1'],
        ]);

        $subject = Subject::create($validated);

        $subject->load(['department', 'sections']);

        return response()->json($subject, 201);
    }

    public function update(Request $request, Subject $subject): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:255', 'unique:subjects,code,' . $subject->id],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'units' => ['sometimes', 'required', 'integer', 'min:0'],
            'department_id' => ['sometimes', 'required', 'integer', 'exists:departments,id'],
            'year_level' => ['sometimes', 'required', 'integer', 'min:1'],
        ]);

        $subject->update($validated);

        // Detach subject from sections that no longer match its department/year level
        $subject->sections()
            ->where(function ($q) use ($subject) {
                $q->where('sections.department_id', '!=', $subject->department_id)
                  ->orWhere('sections.year_level', '!=', $subject->year_level);
            })
            ->detach();

        $subject->load(['department', 'sections']);

        return response()->json($subject);
    }

    public function destroy(Subject $subject): JsonResponse
    {
        $subject->delete();

        return response()->json(null, 204);
    }
}
