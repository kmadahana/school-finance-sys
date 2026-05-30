<?php

namespace App\Http\Controllers;

use App\Models\Income;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    /**
     * A print-friendly receipt for a fee payment. Only payments attached to a student
     * (fee payments) can be receipted. The running balance is the student's balance
     * immediately AFTER this payment.
     */
    public function show(Income $income): View
    {
        // Backend permission check (route also has role middleware).
        abort_unless(auth()->user()?->hasAnyRole(['bursar', 'principal', 'deputy_principal']), 403);

        // Receipts are for fee payments (must belong to a student).
        abort_if($income->student_id === null, 404);

        $income->load(['student', 'term']);
        $student = $income->student;

        // Running balance = all charges − payments up to and including this one.
        $charges = (float) $student->feeCharges()->sum('amount');
        $paidUpToHere = (float) $student->payments()->where('id', '<=', $income->id)->sum('amount');

        return view('receipts.fee-payment', [
            'income' => $income,
            'student' => $student,
            'runningBalance' => $charges - $paidUpToHere,
        ]);
    }
}
