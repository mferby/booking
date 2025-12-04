<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TestBookingController;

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

Route::get('/test-booking', [TestBookingController::class, 'index']);
Route::get('/test-booking/slots', [TestBookingController::class, 'getSlots']);
Route::post('/test-booking/book', [TestBookingController::class, 'createBooking']);
