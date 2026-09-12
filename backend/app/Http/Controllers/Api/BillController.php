<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Student;
use Illuminate\Http\Request;

class BillController extends Controller
{
    public function index(Request $request)
    {
        $query = Bill::with(['student.user', 'student.bed.room.floor.building.dorm']);

        // Students only see their own bills
        if ($request->user()->role === 'student') {
            $query->where('student_id', $request->user()->student?->id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('month')) {
            $query->where('month', $request->month);
        }

        if ($request->has('year')) {
            $query->where('year', $request->year);
        }

        $bills = $query->orderBy('created_at', 'desc')->get();
        return response()->json($bills);
    }

    public function store(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'month' => 'required|string',
            'year' => 'required|integer',
            'monthly_rent' => 'nullable|numeric|min:0',
            'electricity' => 'nullable|numeric|min:0',
            'water' => 'nullable|numeric|min:0',
            'internet' => 'nullable|numeric|min:0',
            'cleaning_fee' => 'nullable|numeric|min:0',
            'other_charges' => 'nullable|numeric|min:0',
            'discounts' => 'nullable|numeric|min:0',
            'late_fees' => 'nullable|numeric|min:0',
            'due_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $student = Student::find($request->student_id);

        // Get previous unpaid balance
        $previousBill = Bill::where('student_id', $student->id)
            ->where('remaining_balance', '>', 0)
            ->orderBy('created_at', 'desc')
            ->first();

        $previousBalance = $previousBill ? $previousBill->remaining_balance : 0;

        $monthlyRent = $request->monthly_rent ?? ($student->bed && $student->bed->room ? $student->bed->room->monthly_rent : 0);

        $totalDue = $monthlyRent
            + ($request->electricity ?? 0)
            + ($request->water ?? 0)
            + ($request->internet ?? 0)
            + ($request->cleaning_fee ?? 0)
            + ($request->other_charges ?? 0)
            + ($request->late_fees ?? 0)
            + $previousBalance
            - ($request->discounts ?? 0);

        $bill = Bill::create([
            'student_id' => $student->id,
            'bill_number' => 'BILL-' . strtoupper(uniqid()),
            'month' => $request->month,
            'year' => $request->year,
            'monthly_rent' => $monthlyRent,
            'electricity' => $request->electricity ?? 0,
            'water' => $request->water ?? 0,
            'internet' => $request->internet ?? 0,
            'cleaning_fee' => $request->cleaning_fee ?? 0,
            'other_charges' => $request->other_charges ?? 0,
            'discounts' => $request->discounts ?? 0,
            'late_fees' => $request->late_fees ?? 0,
            'previous_balance' => $previousBalance,
            'amount_paid' => 0,
            'total_due' => $totalDue,
            'remaining_balance' => $totalDue,
            'status' => $totalDue > 0 ? 'unpaid' : 'paid',
            'due_date' => $request->due_date,
            'notes' => $request->notes,
        ]);

        $bill->load(['student.user', 'student.bed.room.floor.building.dorm']);
        return response()->json($bill, 201);
    }

    public function show(Bill $bill, Request $request)
    {
        // Students can only view their own bills
        if ($request->user()->role === 'student'
            && $bill->student_id !== $request->user()->student?->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $bill->load(['student.user', 'student.bed.room.floor.building.dorm', 'payments']);
        return response()->json($bill);
    }

    public function update(Request $request, Bill $bill)
    {
        $request->validate([
            'monthly_rent' => 'nullable|numeric|min:0',
            'electricity' => 'nullable|numeric|min:0',
            'water' => 'nullable|numeric|min:0',
            'internet' => 'nullable|numeric|min:0',
            'cleaning_fee' => 'nullable|numeric|min:0',
            'other_charges' => 'nullable|numeric|min:0',
            'discounts' => 'nullable|numeric|min:0',
            'late_fees' => 'nullable|numeric|min:0',
            'due_date' => 'sometimes|date',
            'notes' => 'nullable|string',
        ]);

        $bill->update($request->all());

        // Recalculate total
        $totalDue = $bill->monthly_rent
            + $bill->electricity
            + $bill->water
            + $bill->internet
            + $bill->cleaning_fee
            + $bill->other_charges
            + $bill->late_fees
            + $bill->previous_balance
            - $bill->discounts;

        $remaining = $totalDue - $bill->amount_paid;
        $bill->update([
            'total_due' => $totalDue,
            'remaining_balance' => max(0, $remaining),
            'status' => $remaining <= 0 ? 'paid' : ($bill->amount_paid > 0 ? 'partial' : 'unpaid'),
        ]);

        return response()->json($bill);
    }

    public function destroy(Bill $bill)
    {
        $bill->delete();
        return response()->json(['message' => 'Bill deleted']);
    }
}