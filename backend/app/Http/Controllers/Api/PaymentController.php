<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Bill;
use App\Models\Notification;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['student.user', 'bill']);

        // Students only see their own payments
        if ($request->user()->role === 'student') {
            $query->where('student_id', $request->user()->student?->id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $payments = $query->orderBy('created_at', 'desc')->get();
        return response()->json($payments);
    }

    public function store(Request $request)
    {
        $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'nullable|in:USD,KHR',
            'exchange_rate' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|in:cash,bank_transfer,aba,wing,piay,credit_card',
            'reference_number' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $bill = Bill::with('student')->find($request->bill_id);

        if (!$bill) {
            return response()->json(['message' => 'Bill not found'], 404);
        }

        // Students can only pay their own bills
        if ($request->user()->role === 'student') {
            $myStudentId = $request->user()->student?->id;
            if (!$myStudentId || $bill->student_id !== $myStudentId) {
                return response()->json(['message' => 'You can only pay your own bills'], 403);
            }
        }

        if ($bill->remaining_balance <= 0) {
            return response()->json(['message' => 'This bill is already fully paid'], 422);
        }

        $amount = $request->amount;
        $currency = $request->currency ?? 'USD';
        $exchangeRate = $request->exchange_rate ?? 1;

        // Convert to USD for storage
        $amountInUSD = $currency === 'KHR' ? $amount / $exchangeRate : $amount;

        if ($amountInUSD > $bill->remaining_balance) {
            return response()->json(['message' => 'Payment amount exceeds remaining balance'], 422);
        }

        $payment = Payment::create([
            'bill_id' => $bill->id,
            'student_id' => $bill->student_id,
            'payment_number' => 'PAY-' . strtoupper(uniqid()),
            'amount' => $amountInUSD,
            'currency' => $currency,
            'exchange_rate' => $exchangeRate,
            'payment_method' => $request->payment_method ?? 'cash',
            'status' => 'completed',
            'paid_at' => now(),
            'reference_number' => $request->reference_number,
            'notes' => $request->notes,
        ]);

        // Update bill
        $newAmountPaid = $bill->amount_paid + $amountInUSD;
        $newRemaining = max(0, $bill->total_due - $newAmountPaid);

        $bill->update([
            'amount_paid' => $newAmountPaid,
            'remaining_balance' => $newRemaining,
            'status' => $newRemaining <= 0 ? 'paid' : 'partial',
        ]);

        // Create notification for student
        Notification::create([
            'user_id' => $bill->student->user_id,
            'title' => 'Payment Successful',
            'message' => 'Your payment of $' . number_format($amountInUSD, 2) . ' for bill ' . $bill->bill_number . ' has been received.',
            'type' => 'payment_success',
        ]);

        // ...and let the admins know money came in.
        Notification::toAdmins(
            'Payment submitted',
            $bill->student->full_name.' paid $'.number_format($amountInUSD, 2).' for bill '.$bill->bill_number.'.',
            'payment_success',
        );

        $payment->load(['student.user', 'bill']);
        return response()->json($payment, 201);
    }

    public function show(Payment $payment, Request $request)
    {
        // Students can only view their own payments
        if ($request->user()->role === 'student'
            && $payment->student_id !== $request->user()->student?->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $payment->load(['student.user', 'bill']);
        return response()->json($payment);
    }

    public function update(Request $request, Payment $payment)
    {
        $request->validate([
            'status' => 'sometimes|in:pending,completed,failed,refunded',
            'payment_method' => 'sometimes|in:cash,bank_transfer,aba,wing,piay,credit_card',
            'reference_number' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $payment->update($request->all());
        return response()->json($payment);
    }

    public function destroy(Payment $payment)
    {
        // Refund logic - restore bill balance
        $bill = $payment->bill;
        if ($bill) {
            $newAmountPaid = max(0, $bill->amount_paid - $payment->amount);
            $newRemaining = $bill->total_due - $newAmountPaid;
            $bill->update([
                'amount_paid' => $newAmountPaid,
                'remaining_balance' => max(0, $newRemaining),
                'status' => $newRemaining <= 0 ? 'paid' : ($newAmountPaid > 0 ? 'partial' : 'unpaid'),
            ]);
        }

        $payment->delete();
        return response()->json(['message' => 'Payment deleted']);
    }
}