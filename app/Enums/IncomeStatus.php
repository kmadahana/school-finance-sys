<?php

namespace App\Enums;

enum IncomeStatus: string
{
    // A normal payment matched to a student (or non-student income like a grant).
    case Matched = 'matched';

    // An M-PESA payment whose typed admission number matched no student.
    // We NEVER reject money — it's recorded for a bursar to resolve later.
    case Unmatched = 'unmatched';
}
