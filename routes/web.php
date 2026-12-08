<?php

use App\Http\Controllers\AyController;
use App\Http\Controllers\FaturaController;
use App\Http\Controllers\FaturaYukleController;
use App\Http\Controllers\PusulaController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\YilController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('ay.show', ['yil' => now()->year, 'ay' => now()->month]));

Route::get('/ay/{yil}/{ay}', [AyController::class, 'show'])
    ->whereNumber('yil')->whereNumber('ay')->name('ay.show');
Route::get('/ay/{yil}/{ay}/excel', [AyController::class, 'excel'])
    ->whereNumber('yil')->whereNumber('ay')->name('ay.excel');

Route::get('/yil/{yil}', [YilController::class, 'show'])
    ->whereNumber('yil')->name('yil.show');

// Stok
Route::get('/stok', [StokController::class, 'show'])->name('stok.show');
Route::post('/stok', [StokController::class, 'kaydet'])->name('stok.kaydet');
Route::post('/stok/duzeltme/{yil}/{ay}', [StokController::class, 'duzeltme'])
    ->whereNumber('yil')->whereNumber('ay')->name('stok.duzeltme');

// PDF yükleme
Route::get('/fatura/yukle', [FaturaYukleController::class, 'form'])->name('fatura.yukle');
Route::post('/fatura/yukle', [FaturaYukleController::class, 'upload'])->name('fatura.yukle.post');
// Çok dosya: tarayıcı 20'şerli parçalar halinde gönderir (sunucu limiti max_file_uploads=20)
Route::post('/fatura/yukle/parca', [FaturaYukleController::class, 'parca'])->name('fatura.yukle.parca');
Route::get('/fatura/yukle/onizleme/{id}', [FaturaYukleController::class, 'onizleme'])
    ->where('id', '[A-Za-z0-9-]{8,64}')->name('fatura.yukle.onizleme');
Route::post('/fatura/yukle/kaydet', [FaturaYukleController::class, 'kaydet'])->name('fatura.yukle.kaydet');
Route::post('/pusula/yukle/kaydet', [FaturaYukleController::class, 'kaydetPusula'])->name('pusula.yukle.kaydet');

// Manuel fatura
Route::get('/fatura/ekle', [FaturaController::class, 'create'])->name('fatura.create');
Route::post('/fatura', [FaturaController::class, 'store'])->name('fatura.store');
Route::get('/fatura/{invoice}/duzenle', [FaturaController::class, 'edit'])->name('fatura.edit');
Route::put('/fatura/{invoice}', [FaturaController::class, 'update'])->name('fatura.update');
Route::delete('/fatura/{invoice}', [FaturaController::class, 'destroy'])->name('fatura.destroy');
Route::get('/fatura/{invoice}/pdf', [FaturaController::class, 'pdf'])->name('fatura.pdf');
Route::get('/api/fatura-bilgi', [FaturaController::class, 'bilgi'])->name('fatura.bilgi');

// Gider pusulası
Route::get('/pusula/ekle', [PusulaController::class, 'create'])->name('pusula.create');
Route::post('/pusula', [PusulaController::class, 'store'])->name('pusula.store');
Route::get('/pusula/{pusula}/duzenle', [PusulaController::class, 'edit'])->name('pusula.edit');
Route::put('/pusula/{pusula}', [PusulaController::class, 'update'])->name('pusula.update');
Route::delete('/pusula/{pusula}', [PusulaController::class, 'destroy'])->name('pusula.destroy');
Route::get('/pusula/{pusula}/pdf', [PusulaController::class, 'pdf'])->name('pusula.pdf');
