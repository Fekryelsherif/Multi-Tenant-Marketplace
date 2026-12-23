<?php

use App\Http\Controllers\Api\Tenant\WebhookController;
use App\Http\Controllers\DemoPaymentController;
use Illuminate\Support\Facades\Route;



/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/demo/payment', DemoPaymentController::class)->name('demo.payment');

Route::post('/webhooks/stripe', [WebhookController::class, 'handleStripe'])
    ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
