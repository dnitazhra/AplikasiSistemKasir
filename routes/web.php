<?php

use App\Http\Controllers\ActiveBillsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CafeTableController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SettlementController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Root & Admin Redirects (Redirect default based on role)
Route::get('/', function () {
    if (auth()->check()) {
        return match (auth()->user()->role) {
            'cashier' => redirect()->route('pos.index'),
            'barista' => redirect()->route('kitchen.index'),
            default => redirect()->route('dashboard'),
        };
    }

    return redirect()->route('login');
});
Route::get('/admin', function () {
    return redirect()->route('dashboard');
});

// Protected Application Routes
Route::middleware('auth')->group(function () {

    // ─── ADMIN ONLY Routes (Dashboard & Manajemen Produk Khusus Admin) ────
    Route::middleware('role:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Manajemen CRUD Produk (Tambah, Ubah, Hapus khusus Admin)
        Route::get('/menus/create', [MenuController::class, 'create'])->name('menus.create');
        Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
        Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
        Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');

        // Manajemen CRUD Data Meja (Tambah, Ubah Detail, Hapus khusus Admin)
        Route::post('/tables', [CafeTableController::class, 'store'])->name('tables.store');
        Route::put('/tables/{table}', [CafeTableController::class, 'update'])->name('tables.update');
        Route::delete('/tables/{table}', [CafeTableController::class, 'destroy'])->name('tables.destroy');

        // Laporan Penjualan (khusus Admin)
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'exportExcel'])->name('reports.export');
    });

    // ─── KASIR (Cashier) & ADMIN Routes (Operasional & Manajemen) ────────
    Route::middleware('role:admin,cashier')->group(function () {
        // 1. Terminal POS & Transaksi Kasir
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos/order', [PosController::class, 'storeOrder'])->name('pos.order');

        // 3. Bill Aktif & Pelunasan
        Route::get('/bills', [ActiveBillsController::class, 'index'])->name('bills.index');
        Route::post('/bills/{order}/pay', [ActiveBillsController::class, 'payBill'])->name('bills.pay');

        // 4. Daftar Produk (Kasir hanya dapat melihat informasi stok & ketersediaan)
        Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');

        // 5. Kategori Menu
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // 6. Meja & Status Meja (Kasir hanya melihat & mengubah status meja)
        Route::get('/tables', [CafeTableController::class, 'index'])->name('tables.index');
        Route::post('/tables/{table}/status', [CafeTableController::class, 'updateStatus'])->name('tables.update-status');

        // 7. Kelola Karyawan & Role
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // 8. Voucher & Promo Diskon
        Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
        Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
        Route::put('/vouchers/{voucher}', [VoucherController::class, 'update'])->name('vouchers.update');
        Route::post('/vouchers/{voucher}/toggle', [VoucherController::class, 'toggle'])->name('vouchers.toggle');
        Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');

        // 9. History & Settlement
        Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
        Route::get('/settlement', [SettlementController::class, 'index'])->name('settlement.index');
        Route::get('/settlement/export', [SettlementController::class, 'exportExcel'])->name('settlement.export');

        // 10. Pengaturan Kafe & Profil
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings/store', [SettingController::class, 'updateStore'])->name('settings.store');
        Route::post('/settings/profile', [SettingController::class, 'updateProfile'])->name('settings.profile');
    });

    // ─── BAR / DAPUR (Barista, Admin, Cashier) Routes ────────────────────
    Route::middleware('role:admin,barista')->group(function () {
        Route::patch('/menus/{menu}/stock', [MenuController::class, 'updateStock'])->name('menus.stock');
        Route::post('/menus/{menu}/toggle', [MenuController::class, 'toggleAvailability'])->name('menus.toggle');
        Route::post('/kitchen/products/{menu}/toggle', [KitchenController::class, 'toggleProduct'])->name('kitchen.products.toggle');
    });

    Route::middleware('role:barista,admin,cashier')->group(function () {
        Route::get('/kitchen', [KitchenController::class, 'index'])->name('kitchen.index');
        Route::get('/kitchen/orders-json', [KitchenController::class, 'ordersJson'])->name('kitchen.orders-json');
        Route::patch('/kitchen/{order}/status', [KitchenController::class, 'updateStatus'])->name('kitchen.update-status');
        Route::patch('/kitchen/{order}/cancel', [KitchenController::class, 'cancelOrder'])->name('kitchen.cancel');
        Route::get('/kitchen/products', [KitchenController::class, 'products'])->name('kitchen.products');
    });
});
