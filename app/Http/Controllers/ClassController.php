<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\User;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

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
        $validator = Validator::make($request->all(), [
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'teacher_id' => [
                'required',
                'integer',
                'exists:users,id',
                Rule::unique('course_classes', 'teacher_id')->where(function ($query) use ($request) {
                    return $query
                        ->where('subject_id', $request->input('subject_id'))
                        ->where('section_id', $request->input('section_id'));
                }),
            ],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'schedules' => ['nullable', 'array'],
            'schedules.*.day' => ['required_with:schedules', 'integer'],
            'schedules.*.timeStart' => ['required_with:schedules', 'string'],
            'schedules.*.timeEnd' => ['required_with:schedules', 'string'],
            'studentIds' => ['nullable', 'array'],
            'studentIds.*' => ['integer', 'exists:users,id'],
        ], [
            'teacher_id.unique' => 'Teacher has already the same class with the subject and section.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $teacherId = $request->input('teacher_id');
            $schedules = $request->input('schedules', []);

            if (empty($teacherId) || empty($schedules)) {
                return;
            }

            $existingClasses = CourseClass::query()
                ->where('teacher_id', $teacherId)
                ->whereNotNull('schedules')
                ->get(['id', 'schedules']);

            foreach ($schedules as $index => $schedule) {
                if (! isset($schedule['day'], $schedule['timeStart'], $schedule['timeEnd'])) {
                    continue;
                }

                $day = $schedule['day'];
                $start = $schedule['timeStart'];
                $end = $schedule['timeEnd'];

                foreach ($existingClasses as $class) {
                    $classSchedules = $class->schedules ?? [];

                    foreach ($classSchedules as $existingSchedule) {
                        if (! isset($existingSchedule['day'], $existingSchedule['timeStart'], $existingSchedule['timeEnd'])) {
                            continue;
                        }

                        if ($existingSchedule['day'] !== $day) {
                            continue;
                        }

                        $existingStart = $existingSchedule['timeStart'];
                        $existingEnd = $existingSchedule['timeEnd'];

                        // Overlap check: (start < existingEnd) && (end > existingStart)
                        if ($start < $existingEnd && $end > $existingStart) {
                            $validator->errors()->add(
                                'schedules.' . $index,
                                'Teacher\'s schedule overlaps with another class.'
                            );

                            return;
                        }
                    }
                }
            }
        });

        $validated = $validator->validate();

        $class = CourseClass::create($validated);

        // Save schedules to the schedules table
        if (!empty($validated['schedules'])) {
            foreach ($validated['schedules'] as $scheduleData) {
                Schedule::create([
                    'class_id' => $class->id,
                    'day_of_week' => $scheduleData['day'],
                    'start_time' => $scheduleData['timeStart'],
                    'end_time' => $scheduleData['timeEnd'],
                    'room' => $class->section->room ?? 'TBD',
                ]);
            }
        }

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

        $class->load(['subject', 'section', 'teacher', 'department', 'students', 'schedules']);

        return response()->json($class, 201);
    }

    public function update(Request $request, CourseClass $class): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'subject_id' => ['sometimes', 'required', 'integer', 'exists:subjects,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'teacher_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:users,id',
                Rule::unique('course_classes', 'teacher_id')
                    ->ignore($class->id)
                    ->where(function ($query) use ($request, $class) {
                        $subjectId = $request->input('subject_id', $class->subject_id);
                        $sectionId = $request->input('section_id', $class->section_id);

                        return $query
                            ->where('subject_id', $subjectId)
                            ->where('section_id', $sectionId);
                    }),
            ],
            'department_id' => ['sometimes', 'required', 'integer', 'exists:departments,id'],
            'schedules' => ['nullable', 'array'],
            'schedules.*.day' => ['required_with:schedules', 'integer'],
            'schedules.*.timeStart' => ['required_with:schedules', 'string'],
            'schedules.*.timeEnd' => ['required_with:schedules', 'string'],
            'studentIds' => ['nullable', 'array'],
            'studentIds.*' => ['integer', 'exists:users,id'],
            'skipSectionStudents' => ['nullable', 'boolean'],
        ], [
            'teacher_id.unique' => 'Teacher has already the same class with the subject and section.',
        ]);

        $validator->after(function ($validator) use ($request, $class) {
            $teacherId = $request->input('teacher_id', $class->teacher_id);
            $schedules = $request->input('schedules', []);

            if (empty($teacherId) || empty($schedules)) {
                return;
            }

            $existingClasses = CourseClass::query()
                ->where('teacher_id', $teacherId)
                ->where('id', '!=', $class->id)
                ->whereNotNull('schedules')
                ->get(['id', 'schedules']);

            foreach ($schedules as $index => $schedule) {
                if (! isset($schedule['day'], $schedule['timeStart'], $schedule['timeEnd'])) {
                    continue;
                }

                $day = $schedule['day'];
                $start = $schedule['timeStart'];
                $end = $schedule['timeEnd'];

                foreach ($existingClasses as $existingClass) {
                    $classSchedules = $existingClass->schedules ?? [];

                    foreach ($classSchedules as $existingSchedule) {
                        if (! isset($existingSchedule['day'], $existingSchedule['timeStart'], $existingSchedule['timeEnd'])) {
                            continue;
                        }

                        if ($existingSchedule['day'] !== $day) {
                            continue;
                        }

                        $existingStart = $existingSchedule['timeStart'];
                        $existingEnd = $existingSchedule['timeEnd'];

                        // Overlap check: (start < existingEnd) && (end > existingStart)
                        if ($start < $existingEnd && $end > $existingStart) {
                            $validator->errors()->add(
                                'schedules.' . $index,
                                'Teacher\'s schedule overlaps with another class.'
                            );

                            return;
                        }
                    }
                }
            }
        });

        $validated = $validator->validate();

        $class->update($validated);

        // Handle schedules update
        if (array_key_exists('schedules', $validated)) {
            // Delete existing schedules
            $class->schedules()->delete();
            
            // Create new schedules
            if (!empty($validated['schedules'])) {
                foreach ($validated['schedules'] as $scheduleData) {
                    Schedule::create([
                        'class_id' => $class->id,
                        'day_of_week' => $scheduleData['day'],
                        'start_time' => $scheduleData['timeStart'],
                        'end_time' => $scheduleData['timeEnd'],
                        'room' => $class->section->room ?? 'TBD',
                    ]);
                }
            }
        }

        // Rebuild the set of students for this class when studentIds/section changes
        if ($request->has('studentIds') || array_key_exists('section_id', $validated)) {
            $explicitStudentIds = $validated['studentIds'] ?? [];
            $skipSectionStudents = $validated['skipSectionStudents'] ?? false;
            
            // Only include section students if not skipping them
            $studentIdsFromSection = [];
            if (! $skipSectionStudents && ! empty($class->section_id)) {
                $studentIdsFromSection = User::query()
                    ->where('section_id', $class->section_id)
                    ->where('role', 'student')
                    ->pluck('id')
                    ->all();
            }

            $allStudentIds = array_unique(array_merge($explicitStudentIds, $studentIdsFromSection));

            $class->students()->sync($allStudentIds);
        }

        $class->load(['subject', 'section', 'teacher', 'department', 'students', 'schedules']);

        return response()->json($class);
    }

    public function destroy(CourseClass $class): JsonResponse
    {
        $class->delete();

        return response()->json(null, 204);
    }
}
