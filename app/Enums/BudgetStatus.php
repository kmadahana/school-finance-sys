<?php

namespace App\Enums;

enum BudgetStatus: string
{
    case Pending = 'pending';   // allocated by a bursar, awaiting approval
    case Approved = 'approved'; // approved by a principal/deputy — now active/spendable
    case Rejected = 'rejected'; // declined by an approver
}
