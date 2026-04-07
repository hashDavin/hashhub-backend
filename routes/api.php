<?php

use App\Http\Controllers\API\Auth\AuthController;
use App\Http\Controllers\API\ProjectAssignments\ProjectAssignmentController;
use App\Http\Controllers\API\Projects\ProjectController;
use App\Http\Controllers\API\Users\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])
        ->middleware('role:'.User::ROLE_SUPER_ADMIN);

    Route::apiResource('users', UserController::class)
        ->middleware('role:'.User::ROLE_SUPER_ADMIN);

    Route::middleware('role:'.User::ROLE_SUPER_ADMIN.','.User::ROLE_ADMIN)
        ->group(function (): void {
            Route::post('/projects', [ProjectController::class, 'store']);
            Route::put('/projects/{project}', [ProjectController::class, 'update']);
            Route::patch('/projects/{project}', [ProjectController::class, 'update']);
            Route::patch('/projects/{project}/status', [ProjectController::class, 'toggleStatus']);
            Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
            Route::post('/projects/{project}/assign-users', [ProjectAssignmentController::class, 'assignUsers']);
            Route::delete('/projects/{project}/users/{user}', [ProjectAssignmentController::class, 'destroy']);
            Route::post('/projects/{project}/details', [ProjectController::class, 'detailsStore']);
            Route::post('/projects/{project}/details/bulk', [ProjectController::class, 'detailsBulkStore']);
            Route::put('/projects/{project}/details/{detail}', [ProjectController::class, 'detailsUpdate']);
            Route::patch('/projects/{project}/details/{detail}', [ProjectController::class, 'detailsUpdate']);
            Route::delete('/projects/{project}/details/{detail}', [ProjectController::class, 'detailsDestroy']);
        });

    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);

    Route::get('/projects/{project}/users', [ProjectAssignmentController::class, 'users']);

    Route::get('/projects/{project}/details', [ProjectController::class, 'detailsIndex']);
    Route::get('/projects/{project}/details-grouped', [ProjectController::class, 'detailsIndexGrouped']);
});
