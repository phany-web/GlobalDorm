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
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\SuperAdminController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);

// Five attempts a minute per account+address, twenty per address (the limits
// are defined in AppServiceProvider::defineRateLimits). Over that the answer is
// a 429, which the sign-in page shows as the message it carries.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

// Google OAuth 2.0 ("Continue with Google")
Route::get('/auth/google/status', [GoogleAuthController::class, 'status']);
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);

// Protected routes
Route::middleware(['auth:sanctum', 'suspended'])->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('throttle:logout');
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

    // Estate structure: readable by all authenticated roles (admin, leader, student)
    Route::get('/dorms', [DormController::class, 'index']);
    Route::get('/dorms/{dorm}', [DormController::class, 'show']);
    Route::get('/buildings', [BuildingController::class, 'index']);
    Route::get('/buildings/{building}', [BuildingController::class, 'show']);
    Route::get('/floors', [FloorController::class, 'index']);
    Route::get('/floors/{floor}', [FloorController::class, 'show']);
    Route::get('/rooms', [RoomController::class, 'index']);
    Route::get('/rooms/{room}', [RoomController::class, 'show']);
    Route::get('/beds', [BedController::class, 'index']);
    Route::get('/beds/{bed}', [BedController::class, 'show']);

    // Leaders: readable by all authenticated roles
    Route::get('/leaders', [LeaderController::class, 'index']);
    Route::get('/leaders/{user}', [LeaderController::class, 'show']);

    // Students registration approval queue & export (admin only, must stay above /students/{student})
    Route::get('/students/pending', [StudentController::class, 'pending'])->middleware('role:admin');
    Route::get('/students/export', [StudentController::class, 'export'])->middleware('role:admin');
    Route::get('/students', [StudentController::class, 'index'])->middleware('role:admin,leader');
    Route::get('/students/{student}', [StudentController::class, 'show'])->middleware('role:admin,leader');
    Route::put('/students/{student}', [StudentController::class, 'update'])->middleware('role:admin,leader');

    Route::middleware('role:admin')->group(function () {
        // Dorms write
        Route::post('/dorms', [DormController::class, 'store']);
        Route::put('/dorms/{dorm}', [DormController::class, 'update']);
        Route::delete('/dorms/{dorm}', [DormController::class, 'destroy']);

        // Buildings write
        Route::post('/buildings', [BuildingController::class, 'store']);
        Route::put('/buildings/{building}', [BuildingController::class, 'update']);
        Route::delete('/buildings/{building}', [BuildingController::class, 'destroy']);

        // Floors write
        Route::post('/floors', [FloorController::class, 'store']);
        Route::put('/floors/{floor}', [FloorController::class, 'update']);
        Route::delete('/floors/{floor}', [FloorController::class, 'destroy']);

        // Rooms write
        Route::post('/rooms', [RoomController::class, 'store']);
        Route::put('/rooms/{room}', [RoomController::class, 'update']);
        Route::delete('/rooms/{room}', [RoomController::class, 'destroy']);

        // Beds write
        Route::post('/beds', [BedController::class, 'store']);
        Route::put('/beds/{bed}', [BedController::class, 'update']);
        Route::delete('/beds/{bed}', [BedController::class, 'destroy']);

        // Students write operations
        Route::post('/students', [StudentController::class, 'store']);
        Route::put('/students/{student}/approve', [StudentController::class, 'approve']);
        Route::put('/students/{student}/reject', [StudentController::class, 'reject']);
        Route::get('/students/{student}/discount', [StudentController::class, 'discount']);
        Route::put('/students/{student}/discount', [StudentController::class, 'updateDiscount']);
        Route::delete('/students/{student}', [StudentController::class, 'destroy']);

        // Leaders write operations
        Route::post('/leaders', [LeaderController::class, 'store']);
        Route::put('/leaders/{user}', [LeaderController::class, 'update']);
        Route::delete('/leaders/{user}', [LeaderController::class, 'destroy']);

        // Bills & payments: admin-only write operations
        Route::get('/bills/room-summary', [BillController::class, 'roomSummary']);
        Route::get('/bills/quick-role-counts', [BillController::class, 'quickRoleCounts']);
        Route::post('/bills/quick-role', [BillController::class, 'quickRoleBilling']);
        Route::post('/bills/generate', [BillController::class, 'generate']);
        Route::post('/bills', [BillController::class, 'store']);
        Route::put('/bills/{bill}', [BillController::class, 'update']);
        Route::delete('/bills/{bill}', [BillController::class, 'destroy']);

        // The room-wide discount: the whole room, one month only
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
    // the check that books the payment once the money has landed, plus two
    // diagnostic routes (token health, reading a code back).
    // Contract + flow: backend/docs/BAKONG_KHQR.md
    Route::get('/bakong/config', [BakongController::class, 'config']);
    Route::get('/bakong/health', [BakongController::class, 'health']);
    Route::post('/bakong/khqr', [BakongController::class, 'khqr']);
    Route::post('/bakong/check', [BakongController::class, 'check']);
    Route::post('/bakong/decode', [BakongController::class, 'decode']);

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
    Route::match(['get', 'post'], '/meetings/my-code', [MeetingController::class, 'myCode']);
    Route::post('/meetings/my-code/refresh', [MeetingController::class, 'refreshMyCode']);
    Route::post('/meetings/scan', [MeetingController::class, 'scan']);

    Route::get('/meetings/{meeting}', [MeetingController::class, 'show']);
    Route::put('/meetings/{meeting}', [MeetingController::class, 'update']);
    Route::delete('/meetings/{meeting}', [MeetingController::class, 'destroy']);
    Route::put('/meetings/{meeting}/status', [MeetingController::class, 'setStatus']);
    Route::put('/meetings/{meeting}/attendance/{user}', [MeetingController::class, 'markAttendance']);
    Route::post('/meetings/{meeting}/mark-absent', [MeetingController::class, 'markAbsent']);
    Route::get('/meetings/{meeting}/export', [MeetingController::class, 'export']);

    // Reports & Analytics Suite for Admin & Super Admin
    Route::middleware('role:admin,super_admin')->prefix('reports')->group(function () {
        Route::get('/overview', [ReportController::class, 'overview']);
        Route::get('/payments', [ReportController::class, 'payments']);
        Route::get('/bills', [ReportController::class, 'bills']);
        Route::get('/occupancy', [ReportController::class, 'occupancy']);
        Route::get('/export', [ReportController::class, 'export']);
    });

    // Super Admin / Developer Control Suite
    Route::middleware('role:super_admin')->prefix('super-admin')->group(function () {
        Route::get('/users', [SuperAdminController::class, 'users']);
        Route::post('/users', [SuperAdminController::class, 'createUser']);
        Route::put('/users/{user}', [SuperAdminController::class, 'updateUser']);
        Route::put('/users/{user}/role', [SuperAdminController::class, 'updateRole']);
        Route::put('/users/{user}/password', [SuperAdminController::class, 'resetPassword']);
        Route::put('/users/{user}/suspend', [SuperAdminController::class, 'suspendUser']);
        Route::put('/users/{user}/unsuspend', [SuperAdminController::class, 'unsuspendUser']);
        Route::delete('/users/{user}', [SuperAdminController::class, 'deleteUser']);
        Route::get('/system-info', [SuperAdminController::class, 'systemInfo']);
        Route::get('/database/backup', [SuperAdminController::class, 'backupDatabase']);
        Route::post('/clear-cache', [SuperAdminController::class, 'clearCache']);

        // Feature & Route Kill-Switch Suite
        Route::get('/features', [SuperAdminController::class, 'features']);
        Route::put('/features/{key}/toggle', [SuperAdminController::class, 'toggleFeature']);
        Route::put('/features/{key}', [SuperAdminController::class, 'updateFeature']);
        Route::post('/features/custom-rule', [SuperAdminController::class, 'addCustomRule']);
        Route::put('/features/custom-rule/{id}/toggle', [SuperAdminController::class, 'toggleCustomRule']);
        Route::delete('/features/custom-rule/{id}', [SuperAdminController::class, 'deleteCustomRule']);

        // Audit Logs & Security Attack Intelligence Suite
        Route::get('/audit-logs', [SuperAdminController::class, 'auditLogs']);
        Route::get('/audit-logs/stats', [SuperAdminController::class, 'auditLogStats']);
        Route::post('/audit-logs/simulate-attack', [SuperAdminController::class, 'simulateAttack']);
        Route::delete('/audit-logs', [SuperAdminController::class, 'clearAuditLogs']);

        // Active Defense Firewall & Threat Mitigation Suite
        Route::get('/security/defense', [SuperAdminController::class, 'getSecurityDefense']);
        Route::put('/security/defense', [SuperAdminController::class, 'updateSecurityDefense']);
        Route::post('/security/ban-ip', [SuperAdminController::class, 'banIp']);
        Route::delete('/security/ban-ip/{ip}', [SuperAdminController::class, 'unbanIp']);
    });

    // General feature status check for frontend UI
    Route::get('/system-features/status', [SuperAdminController::class, 'publicFeatureStatus']);
});