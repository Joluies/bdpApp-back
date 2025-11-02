<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/create-storage-link', function () {
    app('files')->link(
        storage_path('app/public'),
        public_path('storage')
    );
    return 'Storage linked successfully!';
});