<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\User;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function getSchedule(Request $request, User $student): JsonResponse
    {
        // Ensure the user is a student
        if ($student->role !== 'student') {
            return response()->json(['message' => 'User is not a student'], 403);
        }

        // Get all classes where the student is enrolled through class_user table
        $classes = CourseClass::query()
            ->whereHas('students', function ($query) use ($student) {
                $query->where('users.id', $student->id);
            })
            ->with(['subject', 'section', 'teacher', 'department'])
            ->get();

        // Transform the data to match the expected format for Subjects.tsx
        $scheduleData = $classes->map(function ($class) {
            // Manually fetch schedules for this class
            $schedules = Schedule::where('class_id', $class->id)->get();
            $firstSchedule = $schedules->first();
            
            return [
                'id' => $class->id,
                'subject' => $class->subject,
                'section' => $class->section,
                'teacher' => $class->teacher,
                'department' => $class->department,
                'room' => $firstSchedule?->room ?? $class->section->room ?? 'TBD',
                'schedules' => $schedules->map(function ($schedule) {
                    return [
                        'day' => $schedule->day_of_week,
                        'timeStart' => $schedule->start_time,
                        'timeEnd' => $schedule->end_time,
                    ];
                })->toArray(),
                'subjects' => [$class->subject], // For Subjects.tsx compatibility
            ];
        });

        return response()->json($scheduleData);
    }

    public function getSubjects(Request $request, User $student): JsonResponse
    {
        // Ensure the user is a student
        if ($student->role !== 'student') {
            return response()->json(['message' => 'User is not a student'], 403);
        }

        // Get all unique subjects from classes where the student is enrolled
        $subjects = CourseClass::query()
            ->whereHas('students', function ($query) use ($student) {
                $query->where('users.id', $student->id);
            })
            ->with('subject')
            ->get()
            ->pluck('subject')
            ->unique('id')
            ->values();

        return response()->json($subjects);
    }

    public function getGrades(Request $request, User $student): JsonResponse
    {
        // Ensure the user is a student
        if ($student->role !== 'student') {
            return response()->json(['message' => 'User is not a student'], 403);
        }

        // This is a placeholder - implement actual grades logic
        // For now, return empty array since grades functionality isn't fully implemented
        return response()->json([]);
    }

    public function getAttendance(Request $request, User $student): JsonResponse
    {
        // Ensure the user is a student
        if ($student->role !== 'student') {
            return response()->json(['message' => 'User is not a student'], 403);
        }

        // This is a placeholder - implement actual attendance logic
        // For now, return empty array since attendance functionality isn't fully implemented
        return response()->json([]);
    }
}
