<?php

namespace App\Enums;

enum IncomeSource: string
{
    case Mpesa = 'mpesa';
    case Bank = 'bank';
    case Government = 'government';
    case Donation = 'donation';
    case Cash = 'cash';
}
