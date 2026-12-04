<?php

use App\Http\Controllers\Admin\AdminEmployeeController;
use App\Http\Controllers\Admin\AdminMeetingController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\LookupController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\EmployeePushTokenController;
use App\Http\Controllers\Api\MeetingController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\TaskCommentController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskWorkflowController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BurnoutController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public auth routes (no token)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::post('/refresh', [AuthController::class, 'refresh'])
        ->middleware('throttle:10,1');

    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:forgot-password');

    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])
        ->middleware('throttle:verify-otp');

    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:reset-password');
});


/*
|--------------------------------------------------------------------------
| Protected routes (Bearer access token required)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::put('/auth/password', [AuthController::class, 'changePassword'])
        ->middleware('throttle:5,1');

    // Profile
    Route::get('/me', [ProfileController::class, 'show']);
    Route::get('/me/personal-data', [ProfileController::class, 'personalData']);
    Route::patch('/me/personal-data', [ProfileController::class, 'updatePersonalData']);
    Route::put('/me/avatar', [ProfileController::class, 'updateAvatar']);

    // Assets
    Route::get('/me/assets', AssetController::class);

    // Payroll
    Route::get('/me/payroll', [PayrollController::class, 'index']);
    Route::get('/me/payroll/{id}', [PayrollController::class, 'show'])->whereUuid('id');
    Route::get('/me/payroll/{id}/pdf', [PayrollController::class, 'pdf'])->whereUuid('id');

    // Colleagues
    Route::get('/departments', [DepartmentController::class, 'index']);
    Route::get('/employees', [EmployeeController::class, 'index']);
    // TODO: GET /employees/{id} (EmployeeProfile)

    // Meetings
    Route::get('/meetings/today', [MeetingController::class, 'today']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->whereUuid('id');
    Route::post('/devices/push-token', [EmployeePushTokenController::class, 'store']);

    // Chat
    Route::get('/conversations', [ConversationController::class, 'index']);
    Route::post('/conversations', [ConversationController::class, 'store']);
    Route::get('/conversations/{conversationId}/messages', [MessageController::class, 'index'])->whereUuid('conversationId');
    Route::post('/conversations/{conversationId}/messages', [MessageController::class, 'store'])->whereUuid('conversationId');
    Route::post('/conversations/{conversationId}/read', [MessageController::class, 'markAsRead'])->whereUuid('conversationId');

    // Burnout (must stay BEFORE /tasks/{task})
    Route::get('/tasks/burnout', [BurnoutController::class, 'stats']);
    Route::get('/tasks/burnout/details', [BurnoutController::class, 'details']);

    // Tasks (static routes first, then /{task})
    Route::prefix('tasks')->group(function () {
        Route::get('/today', [TaskController::class, 'today']);
        Route::get('/summary', [TaskController::class, 'summary']);
        Route::get('/permissions', [TaskController::class, 'permissions']);
        Route::get('/assignable-employees', [TaskController::class, 'assignableEmployees']);

        Route::get('/', [TaskController::class, 'index']);
        Route::post('/', [TaskController::class, 'store']);
        Route::get('/{task}', [TaskController::class, 'show'])->whereUuid('task');

        Route::get('/{task}/comments', [TaskCommentController::class, 'index'])->whereUuid('task');
        Route::post('/{task}/comments', [TaskCommentController::class, 'store'])->whereUuid('task');

        Route::post('/{task}/start', [TaskWorkflowController::class, 'start'])->whereUuid('task');
        Route::patch('/{task}/progress', [TaskWorkflowController::class, 'updateProgress'])->whereUuid('task');
        Route::post('/{task}/complete', [TaskWorkflowController::class, 'complete'])->whereUuid('task');
    });

    // TODO: attendance (Mahmoud), expenses and leave (Mohamed)

    // Admin (HR client)
    Route::prefix('admin')->middleware('permission:employees.manage')->group(function () {
        Route::get('/lookups/positions', [LookupController::class, 'positions']);

        Route::get('/locations/countries', [LocationController::class, 'countries']);
        Route::get('/locations/countries/{countryId}/governorates', [LocationController::class, 'governorates'])->whereUuid('countryId');
        Route::get('/locations/governorates/{governorateId}/cities', [LocationController::class, 'cities'])->whereUuid('governorateId');

        Route::get('/employees', [AdminEmployeeController::class, 'index']);
        Route::post('/employees', [AdminEmployeeController::class, 'store']);
        Route::patch('/employees/{id}', [AdminEmployeeController::class, 'update'])->whereUuid('id');

        Route::post('/meetings', [AdminMeetingController::class, 'store']);

        // TODO: expenses/leave review (permissions: expenses.review / leaves.review)
    });
});
