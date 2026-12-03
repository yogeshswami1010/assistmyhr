<?php

use App\Http\Controllers\Front\PublicWebsiteController;
use App\Http\Controllers\Front\WebsiteEnquiryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicWebsiteController::class, 'index'])->name('home');
Route::get('/why-choose-us', [PublicWebsiteController::class, 'whyChooseUs'])->name('website.why-choose-us');
Route::get('/request-demo', [PublicWebsiteController::class, 'requestDemo'])->name('website.request-demo');
Route::get('/privacy-policy', [PublicWebsiteController::class, 'privacyPolicy'])->name('privacy-policy');
Route::get('/sitemap.xml', [PublicWebsiteController::class, 'sitemap'])->name('website.sitemap');
Route::view('/solutions/employers', 'marketing.employers')->name('website.employers');
Route::view('/features/ai-candidate-search', 'marketing.ai-candidate-search')->name('website.ai-candidate-search');
Route::view('/guides/organize-hiring-without-spreadsheets', 'marketing.hiring-workflow-guide')->name('website.hiring-workflow-guide');
Route::view('/guides/choosing-hiring-software', 'marketing.choosing-hiring-software')->name('website.choosing-hiring-software');
Route::post('/website/enquiries', [WebsiteEnquiryController::class, 'store'])
    ->middleware('throttle:website-enquiries')->name('website.enquiries.store');
