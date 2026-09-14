<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\Bill;
use App\Models\Dorm;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function admin()
    {
        $totalStudents = Student::count();
        $occupiedBeds = Bed::where('status', 'occupied')->count();
        $availableBeds = Bed::where('status', 'available')->count();
        $unpaidBills = Bill::whereIn('status', ['unpaid', 'partial', 'overdue'])->count();
        $totalRevenue = Payment::where('status', 'completed')->sum('amount');
        $pendingMaintenance = MaintenanceRequest::whereIn('status', ['submitted', 'in_progress'])->count();
        $dorms = Dorm::withCount(['buildings'])->get();

        // Full student details for the dashboard table.
        $students = Student::with(['user', 'bed.room.floor.building.dorm'])
            ->withCount([
                'bills as unpaid_bills_count' => fn ($query) => $query->whereIn('status', ['unpaid', 'partial', 'overdue']),
            ])
            ->orderBy('full_name')
            ->get();

        $recentPayments = Payment::with(['student.user', 'bill'])
            ->where('status', 'completed')
            ->orderBy('paid_at', 'desc')
            ->take(10)
            ->get();

        $recentMaintenance = MaintenanceRequest::with(['student.user', 'room'])
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        $monthlyRevenue = Payment::where('status', 'completed')
            ->whereYear('paid_at', now()->year)
            ->whereMonth('paid_at', now()->month)
            ->sum('amount');

        return response()->json([
            'stats' => [
                'total_students' => $totalStudents,
                'occupied_beds' => $occupiedBeds,
                'available_beds' => $availableBeds,
                'unpaid_bills' => $unpaidBills,
                'total_revenue' => $totalRevenue,
                'monthly_revenue' => $monthlyRevenue,
                'pending_maintenance' => $pendingMaintenance,
            ],
            'dorms' => $dorms,
            'students' => $students,
            'recent_payments' => $recentPayments,
            'recent_maintenance' => $recentMaintenance,
        ]);
    }

    public function leader(Request $request)
    {
        $user = $request->user();
        $floorIds = $user->floors()->pluck('floors.id');

        $students = Student::whereHas('bed.room.floor', function ($q) use ($floorIds) {
            $q->whereIn('floors.id', $floorIds);
        })
            ->with(['user', 'bed.room.floor.building.dorm'])
            ->withCount([
                'bills as unpaid_bills_count' => fn ($query) => $query->whereIn('status', ['unpaid', 'partial', 'overdue']),
            ])
            ->orderBy('full_name')
            ->get();

        $bills = Bill::whereIn('student_id', $students->pluck('id'))->get();

        $paidCount = $bills->where('status', 'paid')->count();
        $unpaidCount = $bills->whereIn('status', ['unpaid', 'partial', 'overdue'])->count();
        $totalCollected = Payment::whereIn('student_id', $students->pluck('id'))
            ->where('status', 'completed')
            ->sum('amount');

        $maintenance = MaintenanceRequest::whereIn('student_id', $students->pluck('id'))
            ->with(['student.user', 'room'])
            ->orderBy('created_at', 'desc')
            ->get();

        $floors = $user->floors()->with(['building.dorm', 'rooms.beds'])->get();

        return response()->json([
            'stats' => [
                'total_students' => $students->count(),
                'paid_count' => $paidCount,
                'unpaid_count' => $unpaidCount,
                'total_collected' => $totalCollected,
                'pending_maintenance' => $maintenance->whereIn('status', ['submitted', 'in_progress'])->count(),
            ],
            'floors' => $floors,
            'students' => $students,
            'bills' => $bills,
            'maintenance' => $maintenance,
        ]);
    }

    public function student(Request $request)
    {
        $user = $request->user();
        $student = $user->student()->with(['bed.room.floor.building.dorm'])->first();

        if (!$student) {
            return response()->json(['message' => 'Student profile not found'], 404);
        }

        $currentBill = Bill::where('student_id', $student->id)
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->orderBy('due_date', 'desc')
            ->first();

        $bills = Bill::where('student_id', $student->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $payments = Payment::where('student_id', $student->id)
            ->with('bill')
            ->orderBy('paid_at', 'desc')
            ->get();

        $maintenance = MaintenanceRequest::where('student_id', $student->id)
            ->with(['room', 'bed'])
            ->orderBy('created_at', 'desc')
            ->get();

        $announcements = \App\Models\Announcement::where('is_published', true)
            ->where(function ($q) use ($student) {
                $q->where('audience', 'all')
                    ->orWhere('audience', 'students');
                if ($student->bed && $student->bed->room && $student->bed->room->floor_id) {
                    $q->orWhere(function ($q2) use ($student) {
                        $q2->where('audience', 'specific_floor')
                            ->where('floor_id', $student->bed->room->floor_id);
                    });
                }
            })
            ->orderBy('published_at', 'desc')
            ->take(10)
            ->get();

        $documents = \App\Models\Document::where(function ($q) use ($student) {
            $q->whereNull('student_id')
                ->orWhere('student_id', $student->id);
        })->orderBy('created_at', 'desc')->get();

        // Roommates: the other students sharing this room. Students are not
        // allowed to read the /students list (that is admin only, and calling it
        // from the room page returned 403), so the room page gets them from here.
        $roommates = $student->bed && $student->bed->room_id
            ? Student::where('id', '!=', $student->id)
                ->whereHas('bed', fn ($query) => $query->where('room_id', $student->bed->room_id))
                ->with(['user', 'bed'])
                ->orderBy('full_name')
                ->get()
            : collect();

        return response()->json([
            'student' => $student,
            'roommates' => $roommates,
            'current_bill' => $currentBill,
            'bills' => $bills,
            'payments' => $payments,
            'maintenance' => $maintenance,
            'announcements' => $announcements,
            'documents' => $documents,
        ]);
    }
}