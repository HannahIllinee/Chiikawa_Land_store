<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\Inventaris\InventarisController;
use App\Http\Controllers\MarginPenjualanController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SatuanController;
use App\Http\Controllers\Transaksi\PengadaanController;
use App\Http\Controllers\Transaksi\PenerimaanController;
use App\Http\Controllers\Transaksi\PenjualanController;
use App\Http\Controllers\Transaksi\ReturController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
Route::get('/setup-admin', [AuthController::class, 'setupForm'])->name('setup.form');
Route::post('/setup-admin', [AuthController::class, 'setup'])->name('setup.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('store.auth')->name('logout');
Route::redirect('/', '/dashboard');

Route::middleware('store.auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('store.role:1')->group(function () {
        Route::controller(SatuanController::class)->prefix('data-master/satuan')->name('master.satuan.')->group(function () {
            Route::get('/', 'index')->name('index'); Route::post('/', 'store')->name('store');
            Route::get('/{id}/edit', 'edit')->name('edit'); Route::put('/{id}', 'update')->name('update'); Route::patch('/{id}/status', 'setStatus')->name('status');
        });
        Route::controller(RoleController::class)->prefix('data-master/role')->name('master.role.')->group(function () {
            Route::get('/', 'index')->name('index'); Route::post('/', 'store')->name('store');
            Route::get('/{id}/edit', 'edit')->name('edit'); Route::put('/{id}', 'update')->name('update');
        });
        Route::controller(VendorController::class)->prefix('data-master/vendor')->name('master.vendor.')->group(function () {
            Route::get('/', 'index')->name('index'); Route::post('/', 'store')->name('store');
            Route::get('/{id}/edit', 'edit')->name('edit'); Route::put('/{id}', 'update')->name('update'); Route::patch('/{id}/status', 'setStatus')->name('status');
        });
        Route::controller(BarangController::class)->prefix('data-master/barang')->name('master.barang.')->group(function () {
            Route::get('/', 'index')->name('index'); Route::post('/', 'store')->name('store');
            Route::get('/{id}/edit', 'edit')->name('edit'); Route::put('/{id}', 'update')->name('update'); Route::patch('/{id}/status', 'setStatus')->name('status');
        });
        Route::controller(UserController::class)->prefix('data-master/user')->name('master.user.')->group(function () {
            Route::get('/', 'index')->name('index'); Route::post('/', 'store')->name('store');
            Route::get('/{id}/edit', 'edit')->name('edit'); Route::put('/{id}', 'update')->name('update');
        });
        Route::controller(MarginPenjualanController::class)->prefix('data-master/margin')->name('master.margin.')->group(function () {
            Route::get('/', 'index')->name('index'); Route::post('/', 'store')->name('store');
        });
    });

});

// Setiap controller transaksi memeriksa session dan role.
Route::get('/inventaris', [InventarisController::class, 'index'])->name('inventaris.index');

Route::controller(PengadaanController::class)->group(function () {
    Route::get('/transaksi/pengadaan', 'index')->name('transaksi.pengadaan');
    Route::get('/transaksi/pengadaan/create', 'create')->name('transaksi.pengadaan.create');
    Route::post('/transaksi/pengadaan', 'store')->name('transaksi.pengadaan.store');
    Route::get('/pengadaan/{id}/edit', 'edit')->name('pengadaan.edit');
    Route::put('/pengadaan/{id}', 'update')->name('pengadaan.update');
    Route::post('/pengadaan/{id}/batal', 'cancel')->name('pengadaan.cancel');
});

Route::controller(PenerimaanController::class)->group(function () {
    Route::get('/transaksi/penerimaan', 'index')->name('transaksi.penerimaan');
    Route::get('/transaksi/penerimaan/create', 'create')->name('transaksi.penerimaan.create');
    Route::post('/transaksi/penerimaan', 'store')->name('transaksi.penerimaan.store');
});

Route::controller(PenjualanController::class)->group(function () {
    Route::get('/transaksi/penjualan', 'index')->name('transaksi.penjualan');
    Route::get('/transaksi/penjualan/create', 'create')->name('transaksi.penjualan.create');
    Route::post('/transaksi/penjualan', 'store')->name('transaksi.penjualan.store');
    Route::get('/struk/penjualan/{id}', 'receipt')->name('struk.penjualan');
});

Route::controller(ReturController::class)->group(function () {
    Route::get('/transaksi/retur', 'index')->name('transaksi.retur');
    Route::get('/transaksi/retur/create', 'create')->name('transaksi.retur.create');
    Route::post('/transaksi/retur', 'store')->name('transaksi.retur.store');
    Route::post('/retur/{id}/selesai', 'finish')->name('retur.finish');
});
