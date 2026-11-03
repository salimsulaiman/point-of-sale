<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\POSController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AttributeController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SettingController;
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect('/pos');
    }
    return redirect('/login');
});

Route::get('/login', function () {
    if (Auth::check()) {
        return redirect('/pos');
    }
    return Inertia::render('Auth/Login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    $key = Str::lower($request->email) . '|' . $request->ip();

    if (RateLimiter::tooManyAttempts($key, 5)) {
        $seconds = RateLimiter::availableIn($key);
        return back()->withErrors([
            'email' => "Too many login attempts. Try again in {$seconds} seconds.",
        ]);
    }

    if (Auth::attempt($credentials)) {
        RateLimiter::clear($key);
        $request->session()->regenerate();
        return redirect()->intended('/pos');
    }

    RateLimiter::hit($key, 60);

    return back()->withErrors([
        'email' => 'The email or password you entered is incorrect.',
    ]);
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/login');
});

Route::middleware('auth')->group(function () {
    Route::get('/pos', [POSController::class, 'index']);
    Route::post('/pos/orders', [OrderController::class, 'store']);
    Route::get('/orders/status/{order_reference}', [OrderController::class, 'checkStatus']);
});

Route::middleware(['auth', 'role:admin,cashier'])->group(function () {
    Route::get('/admin/orders', [OrderController::class, 'index']);
    Route::post('/admin/orders/{order}/pay', [OrderController::class, 'markAsPaid']);
    Route::put('/admin/orders/{order}/items', [OrderController::class, 'updateItems']);
    Route::put('/admin/tables/{table}/status', [TableController::class, 'updateStatus']);
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', [DashboardController::class, 'index']);

    Route::get('/admin/products', [ProductController::class, 'index']);
    Route::get('/admin/products/create', [ProductController::class, 'create']);
    Route::post('/admin/products', [ProductController::class, 'store']);
    Route::get('/admin/products/{id}/edit', [ProductController::class, 'edit']);
    Route::put('/admin/products/{product}', [ProductController::class, 'update']);
    Route::delete('/admin/products/{product}', [ProductController::class, 'destroy']);

    Route::get('/admin/categories', [CategoryController::class, 'index']);
    Route::post('/admin/categories', [CategoryController::class, 'store']);
    Route::put('/admin/categories/{category}', [CategoryController::class, 'update']);
    Route::delete('/admin/categories/{category}', [CategoryController::class, 'destroy']);

    Route::get('/admin/attributes', [AttributeController::class, 'index']);
    Route::post('/admin/attributes', [AttributeController::class, 'store']);
    Route::put('/admin/attributes/{attribute}', [AttributeController::class, 'update']);
    Route::delete('/admin/attributes/{attribute}', [AttributeController::class, 'destroy']);

    Route::post('/admin/attributes/{attribute}/options', [AttributeController::class, 'addOptions']);
    Route::put('/admin/attribute-options/{option}', [AttributeController::class, 'updateOption']);
    Route::delete('/admin/attribute-options/{option}', [AttributeController::class, 'destroyOption']);

    Route::get('/admin/tables', [TableController::class, 'index']);
    Route::post('/admin/tables', [TableController::class, 'store']);
    Route::put('/admin/tables/{table}', [TableController::class, 'update']);
    Route::delete('/admin/tables/{table}', [TableController::class, 'destroy']);
    Route::post('/admin/tables/{table}/regenerate-qr', [TableController::class, 'regenerateToken']);

    Route::get('/admin/cashiers', [CashierController::class, 'index']);
    Route::post('/admin/cashiers', [CashierController::class, 'store']);
    Route::put('/admin/cashiers/{user}', [CashierController::class, 'update']);
    Route::delete('/admin/cashiers/{user}', [CashierController::class, 'destroy']);

    Route::put('/admin/settings/tax-rate', [SettingController::class, 'updateTaxRate']);
});