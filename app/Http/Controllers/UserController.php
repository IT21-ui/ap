<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->get('per_page', 15);

        $query = User::query()->with(['subjects', 'department']);

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($role = $request->get('role')) {
            $query->where('role', $role);
        }

        $users = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json($users);
    }

    public function students(Request $request): JsonResponse
    {
        $request->merge([
            'role' => 'student', 
            'status' => 'approved',
    ]);
        return $this->index($request);
    }

    public function teachers(Request $request): JsonResponse
    {
        $request->merge([
            'role' => 'instructor',
            'status' => 'approved',
        ]);
        return $this->index($request);
    }

    public function registrationRequests(Request $request): JsonResponse
    {
        // Force filter to pending status, but allow other filters like search / role / pagination
        $request->merge(['status' => 'pending']);
        return $this->index($request);
    }

    public function getRegistrationRequest(User $user): JsonResponse
    {
        // Optionally, you could enforce status === 'pending' here
        return response()->json($user);
    }

    public function approveRegistrationRequest(User $user): JsonResponse
    {
        $user->update(['status' => 'approved']);

        return response()->json($user);
    }

    public function rejectRegistrationRequest(Request $request, User $user): JsonResponse
    {
        // Reason is accepted but not stored, as there is no column for it yet
        $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $user->update(['status' => 'rejected']);

        return response()->json($user);
    }

    public function show(User $user): JsonResponse
    {
        $user->load(['subjects', 'department']);

        return response()->json($user);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'year_level' => ['nullable', 'integer'],
            'role' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['password'] = bcrypt($validated['password']);

        if (! empty($validated['section_id'])) {
            $section = Section::find($validated['section_id']);

            if ($section && ! is_null($section->max_students)) {
                $currentCount = $section->students()->count();

                if ($currentCount >= $section->max_students) {
                    return response()->json([
                        'message' => 'Validation error',
                        'errors' => [
                            'section_id' => ['This section has reached its maximum number of students.'],
                        ],
                    ], 422);
                }
            }
        }

        $user = User::create($validated);

        $user->load(['subjects', 'department']);

        return response()->json($user, 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['sometimes', 'required', 'string', 'max:255'],
            'last_name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'year_level' => ['nullable', 'integer'],
            'role' => ['sometimes', 'required', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:255'],
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = bcrypt($validated['password']);
        }

        if (! empty($validated['section_id']) && $validated['section_id'] != $user->section_id) {
            $section = Section::find($validated['section_id']);

            if ($section && ! is_null($section->max_students)) {
                $currentCount = $section->students()->count();

                if ($currentCount >= $section->max_students) {
                    return response()->json([
                        'message' => 'Validation error',
                        'errors' => [
                            'section_id' => ['This section has reached its maximum number of students.'],
                        ],
                    ], 422);
                }
            }
        }

        $user->update($validated);

        $user->load(['subjects', 'department']);

        return response()->json($user);
    }

    public function destroy(User $user): JsonResponse
    {
        $user->delete();

        return response()->json(null, 204);
    }
}
