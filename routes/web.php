<?php

use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AppearanceController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OrderAdminController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\VideoDemoController;
use App\Http\Middleware\RequireAdminSession;
use Illuminate\Support\Facades\Route;

Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('/tentang-kami', 'about');
    Route::get('/company-profile', 'about');
    Route::get('/company-profile/download', 'downloadCompanyProfile');
    Route::get('/produk', 'products');
    Route::get('/produk/{slug}', 'product')->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*');
    Route::get('/keunggulan', 'benefits');
    Route::get('/demo', 'demo');
    Route::get('/harga', 'pricing');
    Route::get('/paket-promo', 'pricing');
    Route::get('/paket-promo/promo-terbaru', 'promo');
    Route::get('/kontak', 'contactForm');
    Route::post('/kontak', 'contact')->middleware('throttle:dwn-public-posts');
});

Route::get('/checkout', [CheckoutController::class, 'index']);
Route::post('/checkout/create', [CheckoutController::class, 'store'])->middleware('throttle:dwn-checkout')->block();
Route::prefix('invoice/{token}')->where(['token' => '[a-f0-9]{64}'])->controller(InvoiceController::class)->group(function () {
    Route::get('/', 'show');
    Route::get('/kuitansi', 'receipt');
    Route::get('/confirm-payment', 'paymentForm');
    Route::post('/payment-submit', 'paymentSubmit')->middleware('throttle:dwn-proof');
});

Route::prefix('admin/faq')->middleware(RequireAdminSession::class)->controller(FaqController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'store');
    Route::put('/{id}', 'update')->whereNumber('id');
    Route::patch('/{id}/status', 'status')->whereNumber('id');
    Route::patch('/{id}/urutan', 'move')->whereNumber('id');
    Route::delete('/{id}/hapus', 'destroy')->whereNumber('id');
});

Route::prefix('admin/pesan')->middleware(RequireAdminSession::class)->controller(InquiryController::class)->group(function () {
    Route::get('/', 'index');
    Route::patch('/{id}', 'read')->whereNumber('id');
});

Route::prefix('admin')->middleware(RequireAdminSession::class)->controller(AdminUserController::class)->group(function () {
    Route::get('/pengguna', 'index');
    Route::post('/pengguna', 'store');
    Route::put('/profil', 'profile');
    Route::put('/password', 'password');
});

Route::prefix('admin')->middleware(RequireAdminSession::class)->group(function () {
    Route::get('/media', [MediaController::class, 'index']);
    Route::post('/media', [MediaController::class, 'store']);
    Route::get('/tampilan', [AppearanceController::class, 'edit']);
    Route::put('/tampilan', [AppearanceController::class, 'update']);
    Route::post('/tampilan/reset', [AppearanceController::class, 'reset']);
});

Route::prefix('admin')->middleware(RequireAdminSession::class)->controller(ContentController::class)->group(function () {
    Route::get('/konten', 'index');
    Route::get('/konten/baru', 'create');
    Route::post('/konten', 'store');
    Route::get('/konten/{id}/edit', 'edit')->whereNumber('id');
    Route::put('/konten/{id}', 'update')->whereNumber('id');
    Route::patch('/konten/{id}/status-promo', 'status')->whereNumber('id');
    Route::delete('/konten/{id}/hapus', 'destroy')->whereNumber('id');
    Route::get('/company-profile', 'companyProfile');
    Route::post('/company-profile/pdf', 'uploadPdf');
    Route::get('/pengaturan', 'settings');
    Route::put('/pengaturan', 'saveSettings');
});

Route::prefix('admin/video-demo')->middleware(RequireAdminSession::class)->controller(VideoDemoController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'store');
    Route::get('/baru', 'create');
    Route::put('/pengaturan', 'settings');
    Route::get('/{id}/edit', 'edit')->whereNumber('id');
    Route::put('/{id}', 'update')->whereNumber('id');
    Route::patch('/{id}/status', 'status')->whereNumber('id');
    Route::patch('/{id}/urutan', 'move')->whereNumber('id');
    Route::delete('/{id}/hapus', 'destroy')->whereNumber('id');
});

Route::prefix('admin')->middleware(RequireAdminSession::class)->controller(OrderAdminController::class)->group(function () {
    Route::get('/orders', 'index');
    Route::get('/orders/{id}', 'show')->whereNumber('id');
    Route::post('/orders/{id}/mark-paid', 'markPaid')->whereNumber('id');
    Route::post('/orders/{id}/share-receipt', 'shareReceipt')->whereNumber('id');
    Route::post('/orders/{id}/reminder', 'reminder')->whereNumber('id');
    Route::post('/orders/{id}/proof', 'uploadProof')->whereNumber('id');
    Route::get('/payment-submissions/{id}/proof', 'proof')->whereNumber('id');
    Route::post('/payment-submissions/{id}/approve', 'approve')->whereNumber('id');
    Route::post('/payment-submissions/{id}/reject', 'reject')->whereNumber('id');
    Route::get('/payment-settings', 'settings');
    Route::post('/payment-settings', 'saveSettings');
    Route::post('/payment-settings/packages', 'savePackages');
});

Route::prefix('admin')->controller(AdminSessionController::class)->group(function () {
    Route::get('/login', 'create')->name('login');
    Route::post('/login', 'store')->middleware('throttle:dwn-public-posts');
    Route::middleware(RequireAdminSession::class)->group(function () {
        Route::get('/', 'dashboard');
        Route::post('/logout', 'destroy');
    });
});
