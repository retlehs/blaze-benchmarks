<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/bench');
});

Route::get('/bench', function () {
    return view('bench-page', ['rows' => range(1, 120)]);
});
