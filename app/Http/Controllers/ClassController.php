<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->get('per_page', 15);

        $query = CourseClass::query()
            ->with(['subject', 'section', 'teacher', 'department', 'students']);

        if ($subjectId = $request->get('subject_id')) {
            $query->where('subject_id', $subjectId);
        }

        if ($sectionId = $request->get('section_id')) {
            $query->where('section_id', $sectionId);
        }

        if ($teacherId = $request->get('teacher_id')) {
            $query->where('teacher_id', $teacherId);
        }

        if ($departmentId = $request->get('department_id')) {
            $query->where('department_id', $departmentId);
        }

        $classes = $query->paginate($perPage);

        return response()->json($classes);
    }

    public function show(CourseClass $class): JsonResponse
    {
        $class->load(['subject', 'section', 'teacher', 'department', 'students']);

        return response()->json($class);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'teacher_id' => ['required', 'integer', 'exists:users,id'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'schedules' => ['nullable', 'array'],
            'schedules.*.day' => ['required_with:schedules', 'integer'],
            'schedules.*.timeStart' => ['required_with:schedules', 'string'],
            'schedules.*.timeEnd' => ['required_with:schedules', 'string'],
            'studentIds' => ['nullable', 'array'],
            'studentIds.*' => ['integer', 'exists:users,id'],
        ]);

        $class = CourseClass::create($validated);

        // Collect students from the class section (if any)
        $studentIdsFromSection = [];
        if (! empty($class->section_id)) {
            $studentIdsFromSection = User::query()
                ->where('section_id', $class->section_id)
                ->where('role', 'student')
                ->pluck('id')
                ->all();
        }

        // Merge explicit studentIds (if provided) with section students
        $explicitStudentIds = $validated['studentIds'] ?? [];
        $allStudentIds = array_unique(array_merge($explicitStudentIds, $studentIdsFromSection));

        if (! empty($allStudentIds)) {
            $class->students()->syncWithoutDetaching($allStudentIds);
        }

        $class->load(['subject', 'section', 'teacher', 'department', 'schedules', 'students']);

        return response()->json($class, 201);
    }

    public function update(Request $request, CourseClass $class): JsonResponse
    {
        $validated = $request->validate([
            'subject_id' => ['sometimes', 'required', 'integer', 'exists:subjects,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'teacher_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
            'department_id' => ['sometimes', 'required', 'integer', 'exists:departments,id'],
            'schedules' => ['nullable', 'array'],
            'schedules.*.day' => ['required_with:schedules', 'integer'],
            'schedules.*.timeStart' => ['required_with:schedules', 'string'],
            'schedules.*.timeEnd' => ['required_with:schedules', 'string'],
            'studentIds' => ['nullable', 'array'],
            'studentIds.*' => ['integer', 'exists:users,id'],
        ]);

        $class->update($validated);

        // Rebuild the set of students for this class when studentIds/section changes
        if ($request->has('studentIds') || array_key_exists('section_id', $validated)) {
            // Students from the (possibly updated) section
            $studentIdsFromSection = [];
            if (! empty($class->section_id)) {
                $studentIdsFromSection = User::query()
                    ->where('section_id', $class->section_id)
                    ->where('role', 'student')
                    ->pluck('id')
                    ->all();
            }

            $explicitStudentIds = $validated['studentIds'] ?? [];
            $allStudentIds = array_unique(array_merge($explicitStudentIds, $studentIdsFromSection));

            $class->students()->sync($allStudentIds);
        }

        $class->load(['subject', 'section', 'teacher', 'department', 'schedules', 'students']);

        return response()->json($class);
    }

    public function destroy(CourseClass $class): JsonResponse
    {
        $class->delete();

        return response()->json(null, 204);
    }
}
