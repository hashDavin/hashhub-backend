<?php

use App\Http\Controllers\API\Auth\AuthController;
use App\Http\Controllers\API\ProjectAssignments\ProjectAssignmentController;
use App\Http\Controllers\API\ProjectDetails\ProjectDetailController;
use App\Http\Controllers\API\Projects\ProjectController;
use App\Http\Controllers\API\Users\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::apiResource('users', UserController::class)
        ->middleware('role:'.User::ROLE_SUPER_ADMIN);

    Route::middleware('role:'.User::ROLE_SUPER_ADMIN.','.User::ROLE_ADMIN)
        ->group(function (): void {
            Route::post('/projects', [ProjectController::class, 'store']);
            Route::put('/projects/{project}', [ProjectController::class, 'update']);
            Route::patch('/projects/{project}', [ProjectController::class, 'update']);
            Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
            Route::post('/projects/{project}/assign-users', [ProjectAssignmentController::class, 'assignUsers']);
            Route::delete('/projects/{project}/users/{user}', [ProjectAssignmentController::class, 'destroy']);
            Route::post('/projects/{project}/details', [ProjectDetailController::class, 'store']);
            Route::put('/details/{detail}', [ProjectDetailController::class, 'update']);
            Route::delete('/details/{detail}', [ProjectDetailController::class, 'destroy']);
        });

    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);

    Route::get('/projects/{project}/users', [ProjectAssignmentController::class, 'users']);

    Route::get('/projects/{project}/details', [ProjectDetailController::class, 'index']);
});
