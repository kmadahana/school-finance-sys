<?php

namespace App\Http\Controllers;

use App\Enums\IncomeSource;
use App\Enums\IncomeStatus;
use App\Models\AuditLog;
use App\Models\Income;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Safaricom Daraja C2B webhooks. These are PUBLIC, unauthenticated endpoints (called
 * by Safaricom), so they live in routes/api.php (no CSRF / session).
 */
class MpesaC2BController extends Controller
{
    /**
     * Validation URL — called before confirmation when registered. We never reject
     * money, so we always accept.
     */
    public function validation(): JsonResponse
    {
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    /**
     * Confirmation URL — the actual money-received notification. We record EVERY
     * payment into the ledger: matched to a student by the typed account number,
     * or marked 'unmatched' for a bursar to resolve. Idempotent on TransID.
     */
    public function confirmation(Request $request): JsonResponse
    {
        $transId = (string) $request->input('TransID');

        // Idempotency: ignore a replayed callback but still acknowledge success.
        if ($transId !== '' && Income::where('source', IncomeSource::Mpesa->value)->where('reference', $transId)->exists()) {
            return $this->ack();
        }

        $typedAccount = trim((string) $request->input('BillRefNumber'));
        $student = $typedAccount !== ''
            ? Student::where('admission_number', $typedAccount)->first()
            : null;

        $payerName = trim(implode(' ', array_filter([
            $request->input('FirstName'),
            $request->input('MiddleName'),
            $request->input('LastName'),
        ])));

        $income = Income::create([
            'student_id' => $student?->id,
            'term_id' => $student ? Term::current()->value('id') : null,
            'source' => IncomeSource::Mpesa,
            'amount' => $request->input('TransAmount', 0),
            'status' => $student ? IncomeStatus::Matched : IncomeStatus::Unmatched,
            'reference' => $transId !== '' ? $transId : null,
            'payer_name' => $payerName ?: null,
            'typed_admission_number' => $typedAccount ?: null,
            'phone' => $request->input('MSISDN'),
            'paid_at' => $this->parseTransTime($request->input('TransTime')),
        ]);

        // No authenticated user here — recorded against the system (user_id null).
        AuditLog::record('income.mpesa_received', $income,
            'M-PESA payment '.($student ? "matched to {$student->name}" : 'recorded as unmatched')." (ref {$transId})",
            ['amount' => $income->amount, 'matched' => (bool) $student, 'typed_account' => $typedAccount]);

        return $this->ack();
    }

    private function parseTransTime(?string $value): Carbon
    {
        try {
            return $value ? Carbon::createFromFormat('YmdHis', $value) : now();
        } catch (\Throwable) {
            return now();
        }
    }

    private function ack(): JsonResponse
    {
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Success']);
    }
}
