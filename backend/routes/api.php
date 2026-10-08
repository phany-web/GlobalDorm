<?php

use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BakongController;
use App\Http\Controllers\Api\BedController;
use App\Http\Controllers\Api\BillController;
use App\Http\Controllers\Api\BuildingController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\DormController;
use App\Http\Controllers\Api\FloorController;
use App\Http\Controllers\Api\GoogleAuthController;
use App\Http\Controllers\Api\LeaderController;
use App\Http\Controllers\Api\MaintenanceController;
use App\Http\Controllers\Api\MeetingController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Google OAuth 2.0 ("Continue with Google")
Route::get('/auth/google/status', [GoogleAuthController::class, 'status']);
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // My Profile - available to every authenticated role.
    // POST (not just PUT) because the payload may carry file uploads, and PHP
    // does not parse multipart bodies for PUT requests.
    Route::match(['post', 'put'], '/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'password']);

    // Currency / exchange rate / dorm name / language - needed by every role.
    Route::get('/app-settings', [SettingController::class, 'appSettings']);

    // Dashboard
    Route::get('/dashboard/admin', [DashboardController::class, 'admin'])->middleware('role:admin');
    Route::get('/dashboard/leader', [DashboardController::class, 'leader'])->middleware('role:leader');
    Route::get('/dashboard/student', [DashboardController::class, 'student'])->middleware('role:student');

    // Dorms (admin only for write, all authenticated can read)
    Route::get('/dorms', [DormController::class, 'index']);
    Route::get('/dorms/{dorm}', [DormController::class, 'show']);
    Route::middleware('role:admin')->group(function () {
        Route::post('/dorms', [DormController::class, 'store']);
        Route::put('/dorms/{dorm}', [DormController::class, 'update']);
        Route::delete('/dorms/{dorm}', [DormController::class, 'destroy']);

        Route::get('/buildings', [BuildingController::class, 'index']);
        Route::post('/buildings', [BuildingController::class, 'store']);
        Route::get('/buildings/{building}', [BuildingController::class, 'show']);
        Route::put('/buildings/{building}', [BuildingController::class, 'update']);
        Route::delete('/buildings/{building}', [BuildingController::class, 'destroy']);

        Route::get('/floors', [FloorController::class, 'index']);
        Route::post('/floors', [FloorController::class, 'store']);
        Route::get('/floors/{floor}', [FloorController::class, 'show']);
        Route::put('/floors/{floor}', [FloorController::class, 'update']);
        Route::delete('/floors/{floor}', [FloorController::class, 'destroy']);

        Route::get('/rooms', [RoomController::class, 'index']);
        Route::post('/rooms', [RoomController::class, 'store']);
        Route::get('/rooms/{room}', [RoomController::class, 'show']);
        Route::put('/rooms/{room}', [RoomController::class, 'update']);
        Route::delete('/rooms/{room}', [RoomController::class, 'destroy']);

        Route::get('/beds', [BedController::class, 'index']);
        Route::post('/beds', [BedController::class, 'store']);
        Route::get('/beds/{bed}', [BedController::class, 'show']);
        Route::put('/beds/{bed}', [BedController::class, 'update']);
        Route::delete('/beds/{bed}', [BedController::class, 'destroy']);

        // Students
        Route::get('/students', [StudentController::class, 'index']);
        // Registration approval queue (must stay above /students/{student}).
        Route::get('/students/pending', [StudentController::class, 'pending']);
        // The whole register as one spreadsheet (also above /students/{student}).
        Route::get('/students/export', [StudentController::class, 'export']);
        Route::post('/students', [StudentController::class, 'store']);
        Route::put('/students/{student}/approve', [StudentController::class, 'approve']);
        Route::put('/students/{student}/reject', [StudentController::class, 'reject']);
        // The two personal discounts of one student, both opened from the
        // Create Invoice page: the individual one, which is only good for the
        // month it was given for, and the comprehensive one, which is saved on
        // the student and reaches every cost, the arrears included.
        Route::get('/students/{student}/discount', [StudentController::class, 'discount']);
        Route::put('/students/{student}/discount', [StudentController::class, 'updateDiscount']);
        Route::get('/students/{student}', [StudentController::class, 'show']);
        Route::put('/students/{student}', [StudentController::class, 'update']);
        Route::delete('/students/{student}', [StudentController::class, 'destroy']);

        // Leaders
        Route::get('/leaders', [LeaderController::class, 'index']);
        Route::post('/leaders', [LeaderController::class, 'store']);
        Route::get('/leaders/{user}', [LeaderController::class, 'show']);
        Route::put('/leaders/{user}', [LeaderController::class, 'update']);
        Route::delete('/leaders/{user}', [LeaderController::class, 'destroy']);

        // Bills & payments: admin-only write operations
        Route::get('/bills/room-summary', [BillController::class, 'roomSummary']);
        Route::post('/bills/generate', [BillController::class, 'generate']);
        Route::post('/bills', [BillController::class, 'store']);
        Route::put('/bills/{bill}', [BillController::class, 'update']);
        Route::delete('/bills/{bill}', [BillController::class, 'destroy']);

        // The room-wide discount: the whole room, one month only, set from the
        // Create Invoice page.
        Route::get('/rooms/{room}/discount', [RoomController::class, 'discount']);
        Route::put('/rooms/{room}/discount', [RoomController::class, 'updateDiscount']);

        Route::put('/payments/{payment}', [PaymentController::class, 'update']);
        Route::delete('/payments/{payment}', [PaymentController::class, 'destroy']);

        // Settings
        Route::get('/settings', [SettingController::class, 'index']);
        Route::post('/settings', [SettingController::class, 'store']);
        Route::put('/settings/{setting}', [SettingController::class, 'update']);
        Route::delete('/settings/{setting}', [SettingController::class, 'destroy']);

    });

    // Bills & payments: readable by any authenticated user; students can pay their own bills
    // (ownership enforced in PaymentController)
    Route::get('/bills', [BillController::class, 'index']);
    Route::get('/bills/{bill}', [BillController::class, 'show']);
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::post('/payments', [PaymentController::class, 'store']);
    Route::get('/payments/{payment}', [PaymentController::class, 'show']);

    // Bakong (National Bank of Cambodia) KHQR - the student's "Pay Now" code,
    // and the check that books the payment once the money has landed.
    Route::get('/bakong/config', [BakongController::class, 'config']);
    Route::post('/bakong/khqr', [BakongController::class, 'khqr']);
    Route::post('/bakong/check', [BakongController::class, 'check']);

    // Maintenance (students can create, leaders/admin can update)
    Route::get('/maintenance', [MaintenanceController::class, 'index']);
    Route::post('/maintenance', [MaintenanceController::class, 'store']);
    Route::get('/maintenance/{maintenanceRequest}', [MaintenanceController::class, 'show']);
    Route::put('/maintenance/{maintenanceRequest}', [MaintenanceController::class, 'update']);
    Route::delete('/maintenance/{maintenanceRequest}', [MaintenanceController::class, 'destroy']);

    // Announcements
    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::post('/announcements', [AnnouncementController::class, 'store']);
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show']);
    Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update']);
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy']);

    // Documents
    Route::get('/documents', [DocumentController::class, 'index']);
    Route::post('/documents', [DocumentController::class, 'store']);
    Route::get('/documents/{document}', [DocumentController::class, 'show']);
    Route::get('/documents/{document}/download', [DocumentController::class, 'download']);
    Route::put('/documents/{document}', [DocumentController::class, 'update']);
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::put('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // Chat - every role can message every other role, one to one or in a group.
    Route::get('/chat/users', [ChatController::class, 'users']);
    Route::get('/chat/unread-count', [ChatController::class, 'unreadCount']);
    Route::get('/chat/conversations', [ChatController::class, 'conversations']);
    Route::post('/chat/conversations', [ChatController::class, 'store']);
    Route::get('/chat/conversations/{conversation}/messages', [ChatController::class, 'messages']);
    Route::post('/chat/conversations/{conversation}/messages', [ChatController::class, 'send']);
    Route::post('/chat/conversations/{conversation}/read', [ChatController::class, 'read']);
    Route::post('/chat/conversations/{conversation}/participants', [ChatController::class, 'addParticipants']);
    Route::delete('/chat/conversations/{conversation}/leave', [ChatController::class, 'leave']);

    // Meetings + QR attendance. Staff (admin/leader) manage the register.
    // Each person carries their own QR code, which the office scans for them.
    Route::get('/meetings', [MeetingController::class, 'index']);
    Route::post('/meetings', [MeetingController::class, 'store']);
    Route::post('/meetings/check-in', [MeetingController::class, 'checkIn']);

    // A person's own code, and the scan the office performs with it. These sit
    // ahead of /meetings/{meeting} so the wildcard does not swallow "my-code"
    // and try to load a meeting with that id.
    Route::get('/meetings/my-code', [MeetingController::class, 'myCode']);
    Route::post('/meetings/my-code/refresh', [MeetingController::class, 'refreshMyCode']);
    Route::post('/meetings/scan', [MeetingController::class, 'scan']);

    Route::get('/meetings/{meeting}', [MeetingController::class, 'show']);
    Route::put('/meetings/{meeting}', [MeetingController::class, 'update']);
    Route::delete('/meetings/{meeting}', [MeetingController::class, 'destroy']);
    Route::put('/meetings/{meeting}/status', [MeetingController::class, 'setStatus']);
    Route::put('/meetings/{meeting}/attendance/{user}', [MeetingController::class, 'markAttendance']);
    Route::post('/meetings/{meeting}/mark-absent', [MeetingController::class, 'markAbsent']);
    Route::get('/meetings/{meeting}/export', [MeetingController::class, 'export']);
});