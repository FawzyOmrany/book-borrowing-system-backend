<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController ;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\CategoryController ; 
use App\Http\Controllers\BookController ; 

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/register', [AuthController::class , 'register']) ; 
Route::post('/login' , [AuthController::class , 'login']) ; 
Route::middleware('auth:sanctum')->post('/logout' , [AuthController::class, 'logout'] ) ; 
Route::middleware('auth:sanctum')->get('/user' , [AuthController::class , 'userInfo' ] ) ; 
// it shouls be put/patch but we use post for form data (avatar)
Route::middleware('auth:sanctum')->post('/user' , [AuthController::class , 'updateUser']) ;

Route::middleware(['auth:sanctum' , 'librarian'])->post('/category' , [CategoryController::class , 'store']) ;
Route::get('/category' , [CategoryController::class , 'index' ]) ; 

Route::middleware(['auth:sanctum' , 'librarian'])->post('/book' , [BookController::class , 'sotre']) ; 
Route::middleware(['auth:sanctum' , 'librarian'])->post('/book/{id}' , [BookController::class , 'update']) ; 
Route::get('/book' , [BookController::class , 'index']) ; 
Route::get('/book/{id}' , [BookController::class , 'show']) ; 