<?php
use App\Http\Controllers\StudentPanelController;
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => view('welcome'));
Route::get('/health', fn () => response()->json(['status'=>'ok','app'=>'ADOMMO ERP']));
Route::prefix('student')->name('student.')->group(function () {
    Route::get('/login',[StudentPanelController::class,'showLogin'])->name('login');
    Route::post('/login',[StudentPanelController::class,'login'])->name('login.submit');
    Route::post('/logout',[StudentPanelController::class,'logout'])->name('logout');
    Route::get('/',[StudentPanelController::class,'dashboard'])->middleware('auth')->name('dashboard');
});
