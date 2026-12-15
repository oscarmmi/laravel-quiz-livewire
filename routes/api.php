<?php

use App\Http\Controllers\Api\CategoryApiController;
use App\Http\Controllers\Api\QuestionApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('quiz.api')->group(function () {
    Route::get('/categories', [CategoryApiController::class, 'index'])->name('api.categories.index');
    Route::post('/categories', [CategoryApiController::class, 'store'])->name('api.categories.store');

    Route::get('/questions', [QuestionApiController::class, 'index'])->name('api.questions.index');
    Route::post('/questions', [QuestionApiController::class, 'store'])->name('api.questions.store');
    Route::post('/questions/bulk', [QuestionApiController::class, 'bulkStore'])->name('api.questions.bulk');
    Route::patch('/questions/{question}', [QuestionApiController::class, 'update'])->name('api.questions.update');
    Route::put('/questions/{question}', [QuestionApiController::class, 'update']);
});
