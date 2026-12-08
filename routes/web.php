<?php

use App\Http\Controllers\CakeArController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CakeArController::class, 'show'])->defaults('slug', 'signature-cake');

Route::get('/cake/{slug}/ar', [CakeArController::class, 'show'])
    ->name('cake.ar.show');

// الطلب الخاص بتصميم المدير (3D + AR + سعر + صورة بالذكاء الاصطناعي بنفس المواصفات).
// بدون ربط بنظام الطلبات: "إرسال للمراجعة" يعرض الملخص فقط
use App\Http\Controllers\SpecialOrderController;

Route::get('/special-order', [SpecialOrderController::class, 'show'])->name('special-order.show');
Route::post('/special-order/ai', [SpecialOrderController::class, 'generate'])
    ->middleware('throttle:5,1')
    ->name('special-order.ai');
// المحادثة بعد أول صورة: الذكاء يرد ويسأل، والتعديل يكون على آخر صورة طلعت
Route::post('/special-order/ai/chat', [SpecialOrderController::class, 'chat'])
    ->middleware('throttle:20,1')
    ->name('special-order.ai.chat');
Route::post('/special-order/ai/edit', [SpecialOrderController::class, 'edit'])
    ->middleware('throttle:5,1')
    ->name('special-order.ai.edit');
Route::get('/special-order/ai/{job}', [SpecialOrderController::class, 'status'])
    ->middleware('throttle:60,1')
    ->name('special-order.ai.status');
Route::post('/special-order/review', [SpecialOrderController::class, 'review'])
    ->middleware('throttle:10,1')
    ->name('special-order.review');

// عينة طلب منتجات جوماكيك الجاهزة: صفحات مستقلة، "مراجعة الطلب" تعرض الملخص فقط
use App\Http\Controllers\ShopController;

Route::get('/products', [ShopController::class, 'index'])->name('shop.index');
Route::get('/products/{id}', [ShopController::class, 'show'])->whereNumber('id')->name('shop.show');
Route::post('/products/{id}/ai', [\App\Http\Controllers\ShopAiController::class, 'generate'])
    ->whereNumber('id')
    ->middleware('throttle:5,1')
    ->name('shop.ai');
Route::post('/products/{id}/ai/chat', [\App\Http\Controllers\ShopAiController::class, 'chat'])
    ->whereNumber('id')
    ->middleware('throttle:20,1')
    ->name('shop.ai.chat');
Route::post('/products/{id}/ai/edit', [\App\Http\Controllers\ShopAiController::class, 'edit'])
    ->whereNumber('id')
    ->middleware('throttle:5,1')
    ->name('shop.ai.edit');
Route::get('/products/ai/{job}', [\App\Http\Controllers\ShopAiController::class, 'status'])
    ->middleware('throttle:60,1')
    ->name('shop.ai.status');

// موجز طلبات المطبخ: جدول اليوم (المقاسات × الحشوات) من API لوحة تحكم جوماكيك، مع طباعة / PDF
Route::get('/kitchen', [\App\Http\Controllers\KitchenController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('kitchen.show');
