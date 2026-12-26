<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

Route::get('/admin', function () {
    return redirect()->away('http://127.0.0.1:5173/react-admin.html');
})->name('admin');
