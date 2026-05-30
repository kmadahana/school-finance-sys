<?php

use App\Http\Controllers\ReceiptController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public landing page.
Route::view('/', 'welcome')->name('home');

/*
 * Guest-only auth pages. These are Livewire page components routed via the
 * `Route::livewire()` macro; the string is the component name (folder.file).
 */
Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'auth.login')->name('login');
    // Public self-registration is retired — accounts are issued by an admin.
    // Old /register links land on login gracefully.
    Route::redirect('/register', '/login');
    Route::livewire('/forgot-password', 'auth.forgot-password')->name('password.request');
    // Laravel's reset-link email builds a URL to the route named `password.reset`.
    Route::livewire('/reset-password/{token}', 'auth.reset-password')->name('password.reset');

    // New custom 3-step OTP reset (primary "Forgot password?" entry point).
    // The token-link routes above are kept available alongside it.
    Route::livewire('/password/otp', 'auth.password-reset-otp')->name('password.otp');
});

// Authenticated area.
Route::middleware('auth')->group(function () {
    Route::livewire('/dashboard', 'dashboard')->name('dashboard');

    /*
     * Email verification. Registration sends a signed link to this `verification.verify`
     * route (caught by Mailpit). We don't yet gate the dashboard behind `verified`, so a
     * user can log in immediately; clicking the link simply marks their email confirmed.
     */
    Route::view('/email/verify', 'verify-email')->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('dashboard')->with('status', __('Your email address has been verified.'));
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', __('A fresh verification link has been emailed to you.'));
    })->middleware('throttle:6,1')->name('verification.send');

    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('home');
    })->name('logout');

    // Profile/Settings (any authenticated user).
    Route::livewire('/profile', 'account.profile')->name('profile');
    Route::livewire('/settings', 'account.settings')->name('settings');
});

// Admin-only area. Route middleware enforces role:admin; the components ALSO
// re-check the role on mount and on every mutating action (defence in depth).
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::livewire('/users', 'admin.users')->name('admin.users');
    Route::livewire('/terms', 'admin.terms')->name('admin.terms');
});

// Bursar income screens (manual entry + unmatched-payment resolution).
// Route guard + per-component backend checks (defence in depth).
Route::middleware(['auth', 'role:bursar'])->prefix('income')->group(function () {
    Route::livewire('/record', 'income.record-income')->name('income.record');
    Route::livewire('/unmatched', 'income.unmatched-payments')->name('income.unmatched');
});

// Budgets & expenses are visible to bursar + principal + deputy; mutating actions
// are further gated inside each component (bursar allocates/requests/pays;
// principal/deputy approve/reject).
Route::middleware(['auth', 'role:bursar|principal|deputy_principal'])->group(function () {
    Route::livewire('/income', 'income.ledger')->name('income.index');
    // Print-friendly fee-payment receipt (opens in a new tab).
    Route::get('/income/{income}/receipt', [ReceiptController::class, 'show'])->name('income.receipt');
    Route::livewire('/budgets', 'budget.manage-budgets')->name('budgets');
    Route::livewire('/expenses', 'expense.expense-workflow')->name('expenses');
    Route::livewire('/reports', 'reports.reports')->name('reports');
});

// Role-gated feature pages. The sidebar only HIDES nav items; these middleware are
// what actually secure each route.
Route::livewire('/students', 'students.index')->middleware(['auth', 'role:bursar|admin'])->name('students');
Route::livewire('/staff', 'staff.index')->middleware(['auth', 'role:admin|bursar'])->name('staff');
Route::livewire('/fee-structure', 'fee-structure.index')->middleware(['auth', 'role:bursar'])->name('fee-structure');
Route::livewire('/payroll', 'payroll.index')->middleware(['auth', 'role:bursar'])->name('payroll');
Route::livewire('/approvals', 'approvals.index')->middleware(['auth', 'role:principal|deputy_principal'])->name('approvals');
Route::livewire('/audit-log', 'audit.audit-log-screen')->middleware(['auth', 'role:admin|principal'])->name('audit-log');
