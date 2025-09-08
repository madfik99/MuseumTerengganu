<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BlockController;


Route::get('/', function () {
    return view('index');
});

Route::get('/landing', function () {
    return view('landingpage');
});

Route::get('/home', function () {
    return view('home');
});




Route::get('/block/{block}', [BlockController::class, 'gallery'])->name('block.gallery');
Route::get('/block/{block}/gallery/{slug}', [BlockController::class, 'galleryShow'])->name('block.gallery.show');

