<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\Bill;
use App\Models\Building;
use App\Models\Dorm;
use App\Models\Floor;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\ReportExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Executive Overview: Complete Payment & Dormitory Intelligence Report
     */
    public function overview(Request $request)
    {
        [$startDate, $endDate, $periodLabel] = $this->resolveDateRange($request);
        $khrRate = $this->getKhrRate();

        // 1. Financial & Payment Metrics in Period
        $paymentQuery = Payment::where('status', 'completed')
            ->whereBetween('paid_at', [$startDate, $endDate]);

        $totalCollected = (float) (clone $paymentQuery)->sum('amount');
        $paymentsCount = (int) (clone $paymentQuery)->count();
        $averagePayment = $paymentsCount > 0 ? round($totalCollected / $paymentsCount, 2) : 0.0;
        $totalCollectedKhr = round($totalCollected * $khrRate, 0);

        // Billed / Invoices in period
        $billQuery = Bill::where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('due_date', [$startDate, $endDate])
              ->orWhereBetween('created_at', [$startDate, $endDate]);
        });

        $totalInvoiced = (float) (clone $billQuery)->sum('total_due');
        $totalDiscounts = (float) (clone $billQuery)->sum('discounts');
        $billsCount = (int) (clone $billQuery)->count();
        $paidBillsCount = (int) (clone $billQuery)->where('status', 'paid')->count();
        $unpaidBillsCount = (int) (clone $billQuery)->whereIn('status', ['unpaid', 'partial'])->count();
        $overdueBillsCount = (int) (clone $billQuery)->where('status', 'overdue')->count();

        // Outstanding receivable (global current debt)
        $totalOutstanding = (float) Bill::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('remaining_balance');

        // Collection efficiency
        $collectionRate = $totalInvoiced > 0 ? round(min(100, ($totalCollected / $totalInvoiced) * 100), 1) : 100.0;

        // Revenue by Bill Categories in period
        $categoryBreakdown = [
            'rent' => (float) (clone $billQuery)->sum('monthly_rent'),
            'electricity' => (float) (clone $billQuery)->sum('electricity'),
            'water' => (float) (clone $billQuery)->sum('water'),
            'internet' => (float) (clone $billQuery)->sum('internet'),
            'cleaning' => (float) (clone $billQuery)->sum('cleaning_fee'),
            'other' => (float) (clone $billQuery)->sum('other_charges'),
            'late_fees' => (float) (clone $billQuery)->sum('late_fees'),
            'discounts' => $totalDiscounts,
        ];

        // Payment Methods breakdown in period
        $methodStats = (clone $paymentQuery)
            ->selectRaw("COALESCE(payment_method, 'cash') as method, count(*) as count, sum(amount) as total")
            ->groupBy('method')
            ->get();

        $paymentMethods = $methodStats->map(function ($row) use ($totalCollected) {
            $m = strtolower($row->method ?: 'cash');
            $labels = [
                'khqr' => 'Bakong KHQR',
                'bakong' => 'Bakong App',
                'cash' => 'Cash (សាច់ប្រាក់)',
                'bank_transfer' => 'Bank Transfer',
                'card' => 'Credit / Debit Card',
            ];
            $amt = (float) $row->total;
            return [
                'method' => $m,
                'label' => $labels[$m] ?? ucfirst(str_replace('_', ' ', $m)),
                'count' => (int) $row->count,
                'amount' => $amt,
                'percentage' => $totalCollected > 0 ? round(($amt / $totalCollected) * 100, 1) : 0,
            ];
        })->values()->all();

        // 2. Monthly Trend (Past 12 Months)
        $monthlyTrend = $this->calculateMonthlyTrend();

        // 3. Dormitory & Physical Occupancy Data
        $dormStats = $this->calculateDormOccupancy();

        // 4. Students & Residents Intelligence
        $studentsSummary = $this->calculateStudentDemographics();

        // 5. Maintenance & Facilities Operations
        $maintenanceSummary = $this->calculateMaintenanceMetrics($startDate, $endDate);

        // 6. Recent Payments & Recent Bills
        $recentPayments = Payment::with(['student.user', 'bill'])
            ->where('status', 'completed')
            ->orderByDesc('paid_at')
            ->take(8)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'payment_number' => $p->payment_number ?: ('PAY-' . $p->id),
                'bill_number' => $p->bill?->bill_number,
                'amount' => (float) $p->amount,
                'amount_khr' => round(((float) $p->amount) * $khrRate),
                'payment_method' => $p->payment_method ?: 'cash',
                'status' => $p->status,
                'paid_at' => $p->paid_at ? $p->paid_at->toIso8601String() : $p->created_at->toIso8601String(),
                'payer' => [
                    'name' => $p->student?->full_name ?? $p->user?->name ?? 'Guest',
                    'photo' => $p->user?->photo,
                    'room' => $p->student?->bed?->room?->room_number,
                ],
            ]);

        $recentBills = Bill::with(['student.user'])
            ->orderByDesc('created_at')
            ->take(8)
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'bill_number' => $b->bill_number ?: ('INV-' . $b->id),
                'student_name' => $b->student?->full_name ?? $b->user?->name ?? 'Student',
                'room' => $b->student?->bed?->room?->room_number,
                'month' => $b->month,
                'year' => $b->year,
                'total_due' => (float) $b->total_due,
                'amount_paid' => (float) $b->amount_paid,
                'remaining_balance' => (float) $b->remaining_balance,
                'status' => $b->status,
                'due_date' => $b->due_date ? $b->due_date->toDateString() : null,
            ]);

        return response()->json([
            'period' => [
                'range' => $request->query('range', 'this_month'),
                'label' => $periodLabel,
                'from' => $startDate->toDateString(),
                'to' => $endDate->toDateString(),
            ],
            'kpis' => [
                'total_collected' => $totalCollected,
                'total_collected_khr' => $totalCollectedKhr,
                'total_invoiced' => $totalInvoiced,
                'total_outstanding' => $totalOutstanding,
                'total_discounts' => $totalDiscounts,
                'collection_rate' => $collectionRate,
                'payments_count' => $paymentsCount,
                'bills_count' => $billsCount,
                'paid_bills_count' => $paidBillsCount,
                'unpaid_bills_count' => $unpaidBillsCount,
                'overdue_bills_count' => $overdueBillsCount,
                'average_payment' => $averagePayment,
                'khr_exchange_rate' => $khrRate,
            ],
            'category_breakdown' => $categoryBreakdown,
            'payment_methods' => $paymentMethods,
            'monthly_trend' => $monthlyTrend,
            'dorm_occupancy' => $dormStats,
            'students_summary' => $studentsSummary,
            'maintenance_summary' => $maintenanceSummary,
            'recent_payments' => $recentPayments,
            'recent_bills' => $recentBills,
        ]);
    }

    /**
     * Filterable & Paginated Payments Ledger Report
     */
    public function payments(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $khrRate = $this->getKhrRate();

        $query = Payment::with(['student.bed.room.floor.building', 'user', 'bill'])
            ->whereBetween('paid_at', [$startDate, $endDate]);

        if ($method = $request->query('method')) {
            $query->where('payment_method', $method);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                  ->orWhereHas('student', fn ($sq) => $sq->where('full_name', 'like', "%{$search}%")->orWhere('student_id', 'like', "%{$search}%"))
                  ->orWhereHas('bill', fn ($bq) => $bq->where('bill_number', 'like', "%{$search}%"));
            });
        }

        // Summary of filtered dataset
        $totalSum = (float) (clone $query)->sum('amount');
        $count = (int) (clone $query)->count();

        $perPage = max(10, min(100, (int) $request->query('per_page', 20)));
        $paginator = $query->orderByDesc('paid_at')->paginate($perPage);

        $paginator->getCollection()->transform(function ($p) use ($khrRate) {
            return [
                'id' => $p->id,
                'payment_number' => $p->payment_number ?: ('PAY-' . $p->id),
                'bill_id' => $p->bill_id,
                'bill_number' => $p->bill?->bill_number,
                'amount' => (float) $p->amount,
                'amount_khr' => round(((float) $p->amount) * $khrRate),
                'payment_method' => $p->payment_method ?: 'cash',
                'status' => $p->status,
                'paid_at' => $p->paid_at ? $p->paid_at->toIso8601String() : $p->created_at->toIso8601String(),
                'reference_number' => $p->reference_number,
                'notes' => $p->notes,
                'payer' => [
                    'id' => $p->student?->id ?? $p->user?->id,
                    'name' => $p->student?->full_name ?? $p->user?->name ?? 'Guest',
                    'student_code' => $p->student?->student_id,
                    'email' => $p->user?->email,
                    'room' => $p->student?->bed?->room?->room_number,
                    'bed' => $p->student?->bed?->bed_number,
                    'building' => $p->student?->bed?->room?->floor?->building?->name,
                ],
            ];
        });

        return response()->json([
            'summary' => [
                'total_amount' => $totalSum,
                'total_amount_khr' => round($totalSum * $khrRate),
                'count' => $count,
            ],
            'payments' => $paginator,
        ]);
    }

    /**
     * Filterable & Paginated Invoices / Debtors Report
     */
    public function bills(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);

        $query = Bill::with(['student.bed.room.floor.building', 'user'])
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('due_date', [$startDate, $endDate])
                  ->orWhereBetween('created_at', [$startDate, $endDate]);
            });

        if ($status = $request->query('status')) {
            if ($status === 'unpaid_all') {
                $query->whereIn('status', ['unpaid', 'partial', 'overdue']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('bill_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('student', fn ($sq) => $sq->where('full_name', 'like', "%{$search}%"));
            });
        }

        $totalDue = (float) (clone $query)->sum('total_due');
        $totalPaid = (float) (clone $query)->sum('amount_paid');
        $totalRemaining = (float) (clone $query)->sum('remaining_balance');

        $perPage = max(10, min(100, (int) $request->query('per_page', 20)));
        $paginator = $query->orderByDesc('created_at')->paginate($perPage);

        $paginator->getCollection()->transform(function ($b) {
            return [
                'id' => $b->id,
                'bill_number' => $b->bill_number ?: ('INV-' . $b->id),
                'title' => $b->title,
                'month' => $b->month,
                'year' => $b->year,
                'total_due' => (float) $b->total_due,
                'discounts' => (float) $b->discounts,
                'amount_paid' => (float) $b->amount_paid,
                'remaining_balance' => (float) $b->remaining_balance,
                'status' => $b->status,
                'due_date' => $b->due_date ? $b->due_date->toDateString() : null,
                'student' => [
                    'id' => $b->student?->id,
                    'name' => $b->student?->full_name ?? $b->user?->name ?? 'N/A',
                    'student_code' => $b->student?->student_id,
                    'room' => $b->student?->bed?->room?->room_number,
                    'building' => $b->student?->bed?->room?->floor?->building?->name,
                ],
            ];
        });

        return response()->json([
            'summary' => [
                'total_due' => $totalDue,
                'total_paid' => $totalPaid,
                'total_remaining' => $totalRemaining,
            ],
            'bills' => $paginator,
        ]);
    }

    /**
     * Room by Room Occupancy Report
     */
    public function occupancy()
    {
        $buildings = Building::with(['dorm', 'floors.rooms.beds.student.user'])
            ->get()
            ->map(function ($b) {
                $roomsList = [];
                $bCapacity = 0;
                $bOccupied = 0;

                foreach ($b->floors as $floor) {
                    foreach ($floor->rooms as $room) {
                        $roomBeds = $room->beds;
                        $cap = $room->capacity ?: $roomBeds->count();
                        $occ = $roomBeds->where('status', 'occupied')->count();
                        $bCapacity += $cap;
                        $bOccupied += $occ;

                        $residents = $roomBeds->filter(fn ($bed) => $bed->student !== null)
                            ->map(fn ($bed) => [
                                'bed_number' => $bed->bed_number,
                                'student_name' => $bed->student?->full_name,
                                'student_id' => $bed->student?->student_id,
                                'university' => $bed->student?->university,
                                'phone' => $bed->student?->user?->phone,
                            ])->values()->all();

                        $roomsList[] = [
                            'id' => $room->id,
                            'room_number' => $room->room_number,
                            'floor' => $floor->name,
                            'capacity' => $cap,
                            'occupied' => $occ,
                            'available' => max(0, $cap - $occ),
                            'monthly_rent' => (float) $room->monthly_rent,
                            'residents' => $residents,
                        ];
                    }
                }

                return [
                    'id' => $b->id,
                    'name' => $b->name,
                    'dorm' => $b->dorm?->name,
                    'total_capacity' => $bCapacity,
                    'occupied_beds' => $bOccupied,
                    'available_beds' => max(0, $bCapacity - $bOccupied),
                    'occupancy_rate' => $bCapacity > 0 ? round(($bOccupied / $bCapacity) * 100, 1) : 0,
                    'rooms' => $roomsList,
                ];
            });

        return response()->json([
            'buildings' => $buildings,
        ]);
    }

    /**
     * Export Report to Excel (.xlsx) or CSV
     */
    public function export(Request $request)
    {
        $type = $request->query('type', 'payments');
        $format = $request->query('format', 'xlsx');
        [$startDate, $endDate, $periodLabel] = $this->resolveDateRange($request);
        $khrRate = $this->getKhrRate();

        if ($type === 'bills') {
            $bills = Bill::with(['student.bed.room', 'user'])
                ->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('due_date', [$startDate, $endDate])
                      ->orWhereBetween('created_at', [$startDate, $endDate]);
                })
                ->orderByDesc('created_at')
                ->get();

            if ($format === 'csv') {
                $headers = ['#', 'Invoice No', 'Resident', 'Room', 'Period', 'Total Due ($)', 'Discounts ($)', 'Paid ($)', 'Remaining ($)', 'Status'];
                $rows = $bills->map(fn ($b, $i) => [
                    $i + 1,
                    $b->bill_number ?: ('INV-' . $b->id),
                    $b->student?->full_name ?? $b->user?->name ?? 'N/A',
                    $b->student?->bed?->room?->room_number ?? 'N/A',
                    $b->month . '/' . $b->year,
                    number_format((float) $b->total_due, 2),
                    number_format((float) $b->discounts, 2),
                    number_format((float) $b->amount_paid, 2),
                    number_format((float) $b->remaining_balance, 2),
                    strtoupper($b->status),
                ])->all();

                $csvContent = ReportExport::csv($headers, $rows);
                return response($csvContent, 200, [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                    'Content-Disposition' => 'attachment; filename="dormpay_invoices_' . date('Ymd_His') . '.csv"',
                ]);
            }

            $path = ReportExport::billsXlsx($bills, $periodLabel);
            return response()->download($path, 'dormpay_invoices_' . date('Ymd_His') . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        // Default: Payments Export
        $payments = Payment::with(['student.bed.room', 'user', 'bill'])
            ->where('status', 'completed')
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->orderByDesc('paid_at')
            ->get();

        if ($format === 'csv') {
            $headers = ['#', 'Payment No', 'Bill No', 'Payer / Student', 'Room', 'Method', 'Status', 'Date', 'Amount (USD)', 'Amount (KHR)'];
            $rows = $payments->map(fn ($p, $i) => [
                $i + 1,
                $p->payment_number ?: ('PAY-' . $p->id),
                $p->bill?->bill_number ?: '-',
                $p->student?->full_name ?? $p->user?->name ?? 'N/A',
                $p->student?->bed?->room?->room_number ?? 'N/A',
                strtoupper($p->payment_method ?: 'CASH'),
                ucfirst($p->status),
                $p->paid_at ? $p->paid_at->format('Y-m-d H:i') : $p->created_at->format('Y-m-d H:i'),
                number_format((float) $p->amount, 2),
                number_format((float) $p->amount * $khrRate),
            ])->all();

            $csvContent = ReportExport::csv($headers, $rows);
            return response($csvContent, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="dormpay_payments_' . date('Ymd_His') . '.csv"',
            ]);
        }

        $path = ReportExport::paymentsXlsx($payments, $periodLabel, $khrRate);
        return response()->download($path, 'dormpay_payments_' . date('Ymd_His') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /* ---------------------------------------------------------------------
     | Private Intelligence Helpers
     |--------------------------------------------------------------------- */

    private function resolveDateRange(Request $request): array
    {
        $range = $request->query('range', 'this_month');
        $from = $request->query('from');
        $to = $request->query('to');

        if ($range === 'custom' && $from && $to) {
            $startDate = Carbon::parse($from)->startOfDay();
            $endDate = Carbon::parse($to)->endOfDay();
            return [$startDate, $endDate, 'Custom (' . $startDate->format('M d') . ' - ' . $endDate->format('M d, Y') . ')'];
        }

        switch ($range) {
            case 'today':
                return [now()->startOfDay(), now()->endOfDay(), 'Today (' . now()->format('M d, Y') . ')'];
            case 'this_week':
                return [now()->startOfWeek(), now()->endOfWeek(), 'This Week (' . now()->startOfWeek()->format('M d') . ' - ' . now()->endOfWeek()->format('M d, Y') . ')'];
            case 'last_month':
                $start = now()->subMonth()->startOfMonth();
                $end = now()->subMonth()->endOfMonth();
                return [$start, $end, 'Last Month (' . $start->format('F Y') . ')'];
            case 'this_quarter':
                return [now()->startOfQuarter(), now()->endOfQuarter(), 'This Quarter (Q' . now()->quarter . ' ' . now()->year . ')'];
            case 'this_year':
                return [now()->startOfYear(), now()->endOfYear(), 'This Year (' . now()->year . ')'];
            case 'all':
                return [Carbon::create(2020, 1, 1), now()->endOfDay(), 'All Time'];
            case 'this_month':
            default:
                return [now()->startOfMonth(), now()->endOfMonth(), 'This Month (' . now()->format('F Y') . ')'];
        }
    }

    private function getKhrRate(): float
    {
        $setting = Setting::where('key', 'khr_exchange_rate')->first();
        return $setting ? (float) $setting->value : 4100.0;
    }

    private function calculateMonthlyTrend(): array
    {
        $trend = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $month = (int) $date->month;
            $year = (int) $date->year;

            $billed = (float) Bill::where('month', $month)->where('year', $year)->sum('total_due');
            $collected = (float) Payment::where('status', 'completed')
                ->whereYear('paid_at', $year)
                ->whereMonth('paid_at', $month)
                ->sum('amount');
            $unpaid = (float) Bill::where('month', $month)->where('year', $year)
                ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                ->sum('remaining_balance');

            $trend[] = [
                'month_key' => $date->format('Y-m'),
                'label' => $date->format('M Y'),
                'billed' => $billed,
                'collected' => $collected,
                'unpaid' => $unpaid,
            ];
        }

        return $trend;
    }

    private function calculateDormOccupancy(): array
    {
        $bedCounts = Bed::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');
        $totalBeds = Bed::count();
        $occupiedBeds = (int) ($bedCounts['occupied'] ?? 0);
        $availableBeds = (int) ($bedCounts['available'] ?? 0);
        $maintenanceBeds = (int) ($bedCounts['maintenance'] ?? 0);
        $occupancyRate = $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100, 1) : 0.0;

        $buildings = Building::with(['rooms.beds'])->get()->map(function ($b) {
            $bBeds = 0;
            $bOccupied = 0;
            foreach ($b->rooms as $r) {
                $bBeds += $r->beds->count();
                $bOccupied += $r->beds->where('status', 'occupied')->count();
            }
            return [
                'id' => $b->id,
                'name' => $b->name,
                'rooms_count' => $b->rooms->count(),
                'total_beds' => $bBeds,
                'occupied_beds' => $bOccupied,
                'available_beds' => max(0, $bBeds - $bOccupied),
                'occupancy_rate' => $bBeds > 0 ? round(($bOccupied / $bBeds) * 100, 1) : 0,
            ];
        });

        return [
            'total_dorms' => Dorm::count(),
            'total_buildings' => Building::count(),
            'total_floors' => Floor::count(),
            'total_rooms' => Room::count(),
            'total_beds' => $totalBeds,
            'occupied_beds' => $occupiedBeds,
            'available_beds' => $availableBeds,
            'maintenance_beds' => $maintenanceBeds,
            'occupancy_rate' => $occupancyRate,
            'buildings' => $buildings,
        ];
    }

    private function calculateStudentDemographics(): array
    {
        $total = Student::count();
        $active = Student::where('status', 'active')->count();

        $genders = Student::selectRaw('gender, count(*) as count')
            ->groupBy('gender')
            ->pluck('count', 'gender')
            ->toArray();

        $topUniversities = Student::whereNotNull('university')
            ->where('university', '!=', '')
            ->selectRaw('university, count(*) as count')
            ->groupBy('university')
            ->orderByDesc('count')
            ->take(5)
            ->get();

        // Top Debtors
        $topDebtors = Student::with(['user', 'bed.room'])
            ->withSum(['bills as total_owed' => fn ($q) => $q->whereIn('status', ['unpaid', 'partial', 'overdue'])], 'remaining_balance')
            ->withCount(['bills as unpaid_count' => fn ($q) => $q->whereIn('status', ['unpaid', 'partial', 'overdue'])])
            ->having('total_owed', '>', 0)
            ->orderByDesc('total_owed')
            ->take(6)
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->full_name,
                'student_code' => $s->student_id,
                'room' => $s->bed?->room?->room_number ?: 'N/A',
                'unpaid_bills_count' => (int) $s->unpaid_count,
                'total_owed' => (float) $s->total_owed,
            ]);

        return [
            'total_students' => $total,
            'active_students' => $active,
            'gender_distribution' => [
                'male' => (int) ($genders['male'] ?? 0),
                'female' => (int) ($genders['female'] ?? 0),
                'other' => (int) ($genders['other'] ?? 0),
            ],
            'top_universities' => $topUniversities,
            'top_debtors' => $topDebtors,
        ];
    }

    private function calculateMaintenanceMetrics(Carbon $start, Carbon $end): array
    {
        $query = MaintenanceRequest::whereBetween('created_at', [$start, $end]);
        $total = (clone $query)->count();
        $resolved = (clone $query)->where('status', 'resolved')->count();
        $inProgress = (clone $query)->where('status', 'in_progress')->count();
        $submitted = (clone $query)->where('status', 'submitted')->count();
        $rate = $total > 0 ? round(($resolved / $total) * 100, 1) : 100.0;

        $priorities = (clone $query)
            ->selectRaw('priority, count(*) as count')
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();

        return [
            'total_requests' => $total,
            'resolved' => $resolved,
            'in_progress' => $inProgress,
            'submitted' => $submitted,
            'resolution_rate' => $rate,
            'by_priority' => [
                'high' => (int) ($priorities['high'] ?? 0),
                'medium' => (int) ($priorities['medium'] ?? 0),
                'low' => (int) ($priorities['low'] ?? 0),
            ],
        ];
    }
}
