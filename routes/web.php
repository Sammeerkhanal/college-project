<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserOrderController;
use Illuminate\Support\Facades\Route;

// ── ADMIN AUTH (public) ──────────────────────────────────────
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
});

// ── PUBLIC ──────────────────────────────────────────────────
Route::get('/', [EventController::class, 'home'])->name('home');
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/events/{event:slug}/availability', [EventController::class, 'availability'])->name('events.availability');

// ── AUTH USER ────────────────────────────────────────────────
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Booking
    Route::post('/orders', [EventController::class, 'book'])->name('orders.store');
    Route::get('/orders', [UserOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order:order_code}', [UserOrderController::class, 'show'])->name('orders.show');

    // Payment (simulated), cancellation and refunds
    Route::get('/orders/{order:order_code}/pay', [PaymentController::class, 'show'])->name('payment.show');
    Route::post('/orders/{order:order_code}/pay', [PaymentController::class, 'pay'])->name('payment.pay');
    Route::post('/orders/{order:order_code}/cancel', [UserOrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order:order_code}/refund', [UserOrderController::class, 'requestRefund'])->name('orders.refund');

    // E-tickets
    Route::get('/orders/{order:order_code}/tickets', [TicketController::class, 'order'])->name('orders.tickets');
    Route::get('/tickets/{ticket:ticket_code}', [TicketController::class, 'show'])->name('tickets.show');
});

Route::get('/admin', function () {
    return auth('admin')->check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('admin.login');
});

// ── ADMIN ────────────────────────────────────────────────────
Route::middleware(['auth:admin', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::resource('events', AdminEventController::class)
            ->except('show')
            ->parameters(['events' => 'event:slug']);

        Route::resource('orders', OrderController::class)
            ->only(['index', 'show'])
            ->parameters(['orders' => 'order:order_code']);
        Route::patch('orders/{order:order_code}/status', [OrderController::class, 'updateStatus'])->name('orders.status');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::patch('users/{user}/active', [UserController::class, 'toggleActive'])->name('users.active');
        Route::patch('users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    });

require __DIR__.'/auth.php';
