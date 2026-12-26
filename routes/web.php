<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

Route::get('/admin', function () {
    return redirect()->away('http://127.0.0.1:5173/react-admin.html');
})->name('admin');

// Temporary local API tester; removable without changing the landing page.
Route::get('/backend-test', function () {
    abort_unless(app()->environment('local', 'testing'), 404);
    return view('backend-test');
});

Route::view('/doctor', 'doctor')->name('doctor');
Route::view('/nurse', 'nurse')->name('nurse');
