<?php

use App\Http\Controllers\clienteController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\productController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [productController::class, 'index']);

Route::post('/products', [productController::class, 'store']);

Route::get('/products/{id}', [productController::class, 'show']);

Route::put('/products/{id}', [productController::class, 'update']);

Route::delete('/products/{id}', [productController::class, 'destroy']);


Route::get('/client', [clienteController::class, 'index']);

Route::post('/client', [clienteController::class, 'store']);

Route::get('/client/{id}', [clienteController::class, 'show']);

Route::put('/client/{id}', [clienteController::class, 'update']);

Route::delete('/client/{id}', [clienteController::class, 'destroy']);

// Nueva ruta para crear clientes con validación JSON completa
Route::post('/customers/create', [CustomerController::class, 'createCustomer']);

// Endpoints RESTful solicitados
Route::get('/customers', [CustomerController::class, 'index']);
Route::get('/customers/{id}', [CustomerController::class, 'show']);
Route::match(['put','patch'], '/customers/{id}', [CustomerController::class, 'updateCustomer']);
Route::delete('/customers/{id}', [CustomerController::class, 'destroyCustomer']);