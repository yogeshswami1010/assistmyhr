<?php

use App\Http\Controllers\Api\JobController;
use App\Http\Controllers\Api\DrJobApplicationsController;
use App\Http\Middleware\AuthenticateJobApi;
use Illuminate\Support\Facades\Route;

// Company-scoped jobs and application intake.
Route::get('/jobs', [JobController::class, 'index'])
    ->middleware(AuthenticateJobApi::class)
    ->name('api.jobs.index');

Route::get('/jobs/{id}', [JobController::class, 'show'])
    ->whereNumber('id')
    ->middleware(AuthenticateJobApi::class)
    ->name('api.jobs.show');

Route::post('/job-boards/drjob/{id}', DrJobApplicationsController::class)
    ->whereNumber('id')->name('api.drjob.apply');
Route::get('/jobs/{id}/application-form', [JobController::class, 'applicationForm'])
    ->whereNumber('id')->middleware(AuthenticateJobApi::class)->name('api.jobs.application-form');

Route::post('/jobs/{id}/applications', [JobController::class, 'apply'])
    ->whereNumber('id')->middleware(AuthenticateJobApi::class)->name('api.jobs.apply');
