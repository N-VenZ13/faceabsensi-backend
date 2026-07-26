<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/login', [AuthController::class, 'login']);

// Pastikan di dalam middleware 'auth:sanctum' jika ingin membatasi akses ke user login saja
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/attendance/upload', [AttendanceController::class, 'upload']);
    Route::get('/attendance/history', [AttendanceController::class, 'history']);
    Route::get('/attendance/today', [AttendanceController::class, 'todayStatus']);
    Route::post('/report', [ReportController::class, 'store']);
});