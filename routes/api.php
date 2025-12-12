<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\StudentController;
// Public read-only endpoints
Route::get('/departments', [DepartmentController::class, 'index']);
Route::get('/departments/{department}', [DepartmentController::class, 'show']);

// Public user creation (registration)
Route::post('/users', [UserController::class, 'store']);

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/students', [UserController::class, 'students']);
    Route::get('/users/teachers', [UserController::class, 'teachers']);
    Route::get('/users/registration-requests', [UserController::class, 'registrationRequests']);
    Route::get('/users/registration-requests/{user}', [UserController::class, 'getRegistrationRequest']);
    Route::post('/users/registration-requests/{user}/approve', [UserController::class, 'approveRegistrationRequest']);
    Route::post('/users/registration-requests/{user}/reject', [UserController::class, 'rejectRegistrationRequest']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::patch('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);

    // Departments write operations
    Route::post('/departments', [DepartmentController::class, 'store']);
    Route::put('/departments/{department}', [DepartmentController::class, 'update']);
    Route::patch('/departments/{department}', [DepartmentController::class, 'update']);
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy']);

    // Subjects CRUD
    Route::get('/subjects', [SubjectController::class, 'index']);
    Route::get('/subjects/{subject}', [SubjectController::class, 'show']);
    Route::post('/subjects', [SubjectController::class, 'store']);
    Route::put('/subjects/{subject}', [SubjectController::class, 'update']);
    Route::patch('/subjects/{subject}', [SubjectController::class, 'update']);
    Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy']);

    // Sections CRUD
    Route::get('/sections', [SectionController::class, 'index']);
    Route::get('/sections/{section}', [SectionController::class, 'show']);
    Route::post('/sections', [SectionController::class, 'store']);
    Route::put('/sections/{section}', [SectionController::class, 'update']);
    Route::patch('/sections/{section}', [SectionController::class, 'update']);
    Route::delete('/sections/{section}', [SectionController::class, 'destroy']);

    // Classes CRUD
    Route::get('/classes', [ClassController::class, 'index']);
    Route::get('/classes/{class}', [ClassController::class, 'show']);
    Route::post('/classes', [ClassController::class, 'store']);
    Route::put('/classes/{class}', [ClassController::class, 'update']);
    Route::patch('/classes/{class}', [ClassController::class, 'update']);
    Route::delete('/classes/{class}', [ClassController::class, 'destroy']);

    // Section subjects management
    Route::post('/sections/{section}/subjects', [SectionController::class, 'addSubjects']);
    Route::delete('/sections/{section}/subjects', [SectionController::class, 'removeSubjects']);
    Route::post('/sections/{section}/subjects/{subject}', [SectionController::class, 'addSubject']);
    Route::delete('/sections/{section}/subjects/{subject}', [SectionController::class, 'removeSubject']);

    // Section students management
    Route::post('/sections/{section}/students', [SectionController::class, 'addStudents']);
    Route::delete('/sections/{section}/students', [SectionController::class, 'removeStudents']);
    Route::post('/sections/{section}/students/{user}', [SectionController::class, 'addStudent']);
    Route::delete('/sections/{section}/students/{user}', [SectionController::class, 'removeStudent']);

    // Student specific endpoints
    Route::get('/students/{student}/schedule', [StudentController::class, 'getSchedule']);
    Route::get('/students/{student}/subjects', [StudentController::class, 'getSubjects']);
    Route::get('/students/{student}/grades', [StudentController::class, 'getGrades']);
    Route::get('/students/{student}/attendance', [StudentController::class, 'getAttendance']);
});
