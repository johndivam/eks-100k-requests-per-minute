<?php

use App\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;

 
Route::get('/', [SubmissionController::class, 'welcome']);
Route::post('/store', [SubmissionController::class, 'store'])->name('submission.store');
Route::get('/submissions', [SubmissionController::class, 'submissions'])->name('submission.all');
