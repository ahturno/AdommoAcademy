<?php
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\StudentPanelController;
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => view('welcome'));
// Health check must prove the database answers too: a container whose
// DB/session tables are broken otherwise looks "live" while /admin 500s.
Route::get('/health', function () {
    try {
        \Illuminate\Support\Facades\DB::select('select 1');
        $db = 'ok';
    } catch (\Throwable) {
        return response()->json(['status'=>'error','app'=>'ADOMMO ERP','db'=>'down'], 503);
    }
    return response()->json(['status'=>'ok','app'=>'ADOMMO ERP','db'=>$db]);
});
Route::prefix('student')->name('student.')->group(function () {
    Route::get('/login',[StudentPanelController::class,'showLogin'])->name('login');
    Route::post('/login',[StudentPanelController::class,'login'])->name('login.submit');
    Route::post('/logout',[StudentPanelController::class,'logout'])->name('logout');
    Route::get('/',[StudentPanelController::class,'dashboard'])->middleware('auth')->name('dashboard');
});

// Downloadable PDFs (signed-in institute staff only; tenant-scoped in controller).
Route::middleware('auth')->prefix('documents')->name('documents.')->group(function () {
    Route::get('/admission-form', [DocumentController::class, 'admissionForm'])->name('admission-form');
    Route::get('/student-admission/{student}', [DocumentController::class, 'studentAdmission'])->name('student-admission');
    Route::get('/fee-receipt/{payment}', [DocumentController::class, 'feeReceipt'])->name('fee-receipt');
    Route::get('/due-list', [DocumentController::class, 'dueList'])->name('due-list');
    Route::get('/accountant-report', [DocumentController::class, 'accountantReport'])->name('accountant-report');
    Route::get('/payment-report/pdf', [DocumentController::class, 'paymentReportPdf'])->name('payment-report-pdf');
    Route::get('/payment-report/excel', [DocumentController::class, 'paymentReportExcel'])->name('payment-report-excel');
});
