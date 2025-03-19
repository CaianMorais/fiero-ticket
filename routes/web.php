<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CompetenciasController;
use App\Http\Controllers\GerarController;
use App\Http\Controllers\HomeController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('auth');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function(){
    Route::get('/', [HomeController::class, 'home'])->name('home');

    Route::get('/gerar', [GerarController::class, 'gerar'])->name('gerar');
    Route::post('/gerar_arquivo', [GerarController::class, 'geracao_arquivo'])->name('gerar.arquivo');

    Route::get('/competencias', [CompetenciasController::class, 'getCompetencias'])->name('competencias.get');
});