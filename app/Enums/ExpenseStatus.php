<?php

namespace App\Enums;

enum ExpenseStatus: string
{
    case Pending = 'pending';   // requested by a bursar, awaiting approval
    case Approved = 'approved'; // approved by a principal/deputy (different user)
    case Paid = 'paid';         // disbursed (simulated M-PESA B2C in sandbox)
    case Rejected = 'rejected'; // declined by an approver
}
