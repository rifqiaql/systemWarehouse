<?php

use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/pdf/delivery-order-out/{do}', [PdfController::class, 'deliveryOrderOut'])->name('pdf.delivery-order-out');
    Route::get('/pdf/delivery-order-return/{ret}', [PdfController::class, 'deliveryOrderReturn'])->name('pdf.delivery-order-return');
});
