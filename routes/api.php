<?php

use App\Http\Controllers\ProductController;
use App\Http\Controllers\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImageController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/public', function (Request $request) {
    return response()->json(['message' => 'Hola.']);
})->middleware('api.key');

Route::middleware('api.key')->group(function(){
    //Agregar prefijo a las rutas
    Route::prefix('v1/user')->group(function(){
        //Registro de usuario
        Route::post('/signin', [User::class, 'register']);
        //Login de usuario
        Route::post('/login', [User::class, 'login']);
        //obtener usuarios por id
        Route::get('/{id}', [User::class, 'getUserById'])->middleware('jwt.auth');
        //Refresh token
        Route::post('/refresh', [User::class, 'refreshToken']);
        //Validar access token
        Route::post('/validate-access-token', [User::class, 'validateAccessToken']);
    });
    Route::prefix('v1/products')->group(function(){
        Route::post('/', [ProductController::class, 'store']);
        Route::get('/', [ProductController::class, 'index']);
        Route::post('/upload-image', [ImageController::class, 'upload']);
    });

});
 