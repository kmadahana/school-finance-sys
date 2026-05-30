<?php

use App\Http\Controllers\MpesaC2BController;
use Illuminate\Support\Facades\Route;

// Public M-PESA Daraja C2B webhooks (called by Safaricom; no auth/CSRF).
// NOTE: the path must NOT contain the word "mpesa" — Safaricom rejects callback
// URLs that do ("Invalid ValidationURL - URL has the word MPESA"). Hence /payments/*.
Route::post('/payments/validation', [MpesaC2BController::class, 'validation'])->name('payments.validation');
Route::post('/payments/confirmation', [MpesaC2BController::class, 'confirmation'])->name('payments.confirmation');
