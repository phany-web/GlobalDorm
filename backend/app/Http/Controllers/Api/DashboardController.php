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
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function admin(Request $request = null)
    {
        $refresh = $request && $request->boolean('refresh');
        if ($refresh) {
            Cache::forget('admin_dashboard_data');
        }

        $data = Cache::remember('admin_dashboard_data', 30, function () {
            $bedCounts = Bed::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');
            $billCounts = Bill::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');
            $maintCounts = MaintenanceRequest::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');

            $totalStudents = Student::count();
            $occupiedBeds = (int) ($bedCounts['occupied'] ?? 0);
            $availableBeds = (int) ($bedCounts['available'] ?? 0);
            $unpaidBills = (int) (($billCounts['unpaid'] ?? 0) + ($billCounts['partial'] ?? 0) + ($billCounts['overdue'] ?? 0));
            $totalRevenue = (float) Payment::where('status', 'completed')->sum('amount');
            $pendingMaintenance = (int) (($maintCounts['submitted'] ?? 0) + ($maintCounts['in_progress'] ?? 0));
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

            $monthlyRevenue = (float) Payment::where('status', 'completed')
                ->whereYear('paid_at', now()->year)
                ->whereMonth('paid_at', now()->month)
                ->sum('amount');

            $outstanding = (float) Bill::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('remaining_balance');

            return [
                'stats' => [
                    'total_students' => $totalStudents,
                    'occupied_beds' => $occupiedBeds,
                    'available_beds' => $availableBeds,
                    'unpaid_bills' => $unpaidBills,
                    'total_revenue' => $totalRevenue,
                    'monthly_revenue' => $monthlyRevenue,
                    'outstanding_amount' => $outstanding,
                    'pending_maintenance' => $pendingMaintenance,
                ],
                // What the overview is drawn from: one bar chart of what was billed
                // against what came in, and a ring per breakdown. The ten latest
                // payments and repairs are still listed below for the pages that
                // want them, but the overview shows shapes instead of rows.
                'charts' => $this->charts($bedCounts, $billCounts, $maintCounts),
                'dorms' => $dorms,
                'students' => $students,
                'recent_payments' => $recentPayments,
                'recent_maintenance' => $recentMaintenance,
            ];
        });

        return response()->json($data);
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

    /**
     * The series the office overview is drawn from.
     *
     *   revenue      the last six months, billed against collected
     *   beds         occupied / available / out of service
     *   invoices     paid / part paid / unpaid / overdue
     *   maintenance  submitted / in progress / fixed / rejected
     *   methods      how many payments arrived by each method, and for how much
     *
     * Five small aggregates beat handing the browser every row and letting it
     * count: the overview stays one request, while the pages that want the rows
     * (payments, maintenance) still get them from their own endpoints.
     */
    private function charts($bedCounts = null, $billCounts = null, $maintCounts = null): array
    {
        $bedCounts = $bedCounts ?? Bed::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');
        $billCounts = $billCounts ?? Bill::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');
        $maintCounts = $maintCounts ?? MaintenanceRequest::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');

        return [
            'revenue' => $this->revenueByMonth(),
            'beds' => [
                'occupied' => (int) ($bedCounts['occupied'] ?? 0),
                'available' => (int) ($bedCounts['available'] ?? 0),
                'maintenance' => (int) ($bedCounts['maintenance'] ?? 0),
            ],
            'invoices' => [
                'paid' => (int) ($billCounts['paid'] ?? 0),
                'partial' => (int) ($billCounts['partial'] ?? 0),
                'unpaid' => (int) ($billCounts['unpaid'] ?? 0),
                'overdue' => (int) ($billCounts['overdue'] ?? 0),
            ],
            'maintenance' => [
                'submitted' => (int) ($maintCounts['submitted'] ?? 0),
                'in_progress' => (int) ($maintCounts['in_progress'] ?? 0),
                'fixed' => (int) ($maintCounts['fixed'] ?? 0),
                'rejected' => (int) ($maintCounts['rejected'] ?? 0),
            ],
            'methods' => Payment::where('status', 'completed')
                ->selectRaw('payment_method, COUNT(*) as payments_count, SUM(amount) as collected')
                ->groupBy('payment_method')
                ->orderByDesc('collected')
                ->get()
                ->map(fn ($row) => [
                    'method' => $row->payment_method,
                    'count' => (int) $row->payments_count,
                    'total' => round((float) $row->collected, 2),
                ])
                ->all(),
        ];
    }

    /**
     * Six months of bills and payments, oldest first, ready to plot.
     *
     * A bill carries the period it covers - `month` is the word 'October', with
     * the `year` beside it - while a payment carries the day it was taken, so
     * the two are filed under the same `Y-n` key before they are read out.
     *
     * The grouping is done here rather than in SQL on purpose: `MONTH(paid_at)`
     * is MySQL, `strftime()` is SQLite, and this app answers the same on both.
     *
     * @return array<int, array{label: string, year: int, month: int, billed: float, collected: float}>
     */
    private function revenueByMonth(): array
    {
        $months = collect(range(5, 0))
            ->map(function (int $back) {
                $month = now()->subMonths($back);

                return [
                    'label' => $month->format('M'),
                    'year' => (int) $month->year,
                    'month' => (int) $month->month,
                    'billed' => 0.0,
                    'collected' => 0.0,
                ];
            })
            ->keyBy(fn (array $entry) => $entry['year'] . '-' . $entry['month']);

        $collected = Payment::where('status', 'completed')
            ->where('paid_at', '>=', now()->subMonths(5)->startOfMonth())
            ->get(['amount', 'paid_at'])
            ->groupBy(fn (Payment $payment) => $payment->paid_at?->format('Y-n'))
            ->map(fn ($payments) => (float) $payments->sum('amount'));

        $billed = Bill::where('year', '>=', (int) now()->subMonths(5)->year)
            ->get(['month', 'year', 'total_due'])
            ->groupBy(function (Bill $bill) {
                $month = $this->monthNumber($bill->month);

                return $month ? ((int) $bill->year) . '-' . $month : null;
            })
            ->filter(fn ($bills, $key) => $key !== '')
            ->map(fn ($bills) => (float) $bills->sum('total_due'));

        foreach ($months as $key => $entry) {
            $months->put($key, array_merge($entry, [
                // Rounded on the way out: 1198.8999999999999 is not a figure
                // anyone wants to read off an axis.
                'collected' => round((float) $collected->get($key, 0.0), 2),
                'billed' => round((float) $billed->get($key, 0.0), 2),
            ]));
        }

        return $months->values()->all();
    }

    /** 'October' - or a plain 10 - as 10. Zero when it is neither. */
    private function monthNumber(?string $month): int
    {
        if (is_numeric($month)) {
            $number = (int) $month;

            return $number >= 1 && $number <= 12 ? $number : 0;
        }

        $stamp = strtotime(trim((string) $month) . ' 1 2000');

        return $stamp ? (int) date('n', $stamp) : 0;
    }
}