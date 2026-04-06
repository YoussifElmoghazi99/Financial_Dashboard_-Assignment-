<?php

use Illuminate\Support\Facades\Route;


Route::view('/', 'auth.login');

Route::view('/login', 'auth.login')->name('login');

Route::view('/register', 'auth.register');

Route::view('/dashboard', 'dashboard');
