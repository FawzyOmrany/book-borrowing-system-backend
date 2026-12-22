<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController ;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\OrderController;

use App\Http\Controllers\CategoryController ; 
use App\Http\Controllers\BookController ; 
use App\Http\Controllers\FavoriteController ; 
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

//--------- not protected , so guest can use these endpoints -----------// 
Route::post('/register', [AuthController::class , 'register']) ; 
Route::post('/login' , [AuthController::class , 'login']) ; 
Route::middleware('auth:sanctum')->post('/logout' , [AuthController::class, 'logout'] ) ; 
Route::middleware('auth:sanctum')->get('/user' , [AuthController::class , 'userInfo' ] ) ; 

// it should be put/patch but we use post for form data (avatar)
Route::middleware('auth:sanctum')->post('/user' , [AuthController::class , 'updateUser']) ;
Route::middleware('auth:sanctum')->post('/orders', [OrderController::class , 'store']);
Route::middleware('auth:sanctum')->get('/orders',[OrderController::class , 'index']);
Route::middleware('auth:sanctum')->get('/orders/{id}',[OrderController::class ,'show']);
Route::middleware('auth:sanctum')->patch('/orders/{id}/status', [OrderController::class, 'updateStatus']);




Route::get('/category' , [CategoryController::class , 'index' ]) ; 



Route::get('/book' , [BookController::class , 'index']) ; 
Route::get('/book/{id}' , [BookController::class , 'show']) ; 

//--------- only Authroithed users can use it -------//
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout' , [AuthController::class, 'logout'] ) ;

    Route::get('/user' , [AuthController::class , 'userInfo' ] ) ; 
    Route::post('/user' , [AuthController::class , 'updateUser']) ; // it should be put or patch but we use post for form data (avatar)

    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites', [FavoriteController::class, 'store']);
    Route::delete('/favorites/{bookId}', [FavoriteController::class, 'destroy']);
});

//----- only librarian --------- //
Route::middleware(['auth:sanctum' , 'librarian'])->group(function () {
    Route::post('/book' , [BookController::class , 'sotre']) ; 
    Route::post('/book/{id}' , [BookController::class , 'update']) ;
    Route::post('/category' , [CategoryController::class , 'store']) ; 
}) ; 