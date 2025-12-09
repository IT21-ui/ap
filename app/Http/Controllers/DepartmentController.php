<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->get('per_page', 15);
        $query = Department::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $departments = $query
            ->with('head')
            ->withCount(['students', 'teachers'])
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json($departments);
    }

    public function show(Department $department): JsonResponse
    {
        $department->load('head')
            ->loadCount(['students', 'teachers']);

        return response()->json($department);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:255', 'unique:departments,code'],
            'description' => ['nullable', 'string'],
            'head_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $department = Department::create($validated);

        $department->load('head')
            ->loadCount(['students', 'teachers']);

        return response()->json($department, 201);
    }

    public function update(Request $request, Department $department): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['sometimes', 'required', 'string', 'max:255', 'unique:departments,code,' . $department->id],
            'description' => ['nullable', 'string'],
            'head_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $department->update($validated);

        $department->load('head')
            ->loadCount(['students', 'teachers']);

        return response()->json($department);
    }

    public function destroy(Department $department): JsonResponse
    {
        $department->delete();

        return response()->json(null, 204);
    }
}
