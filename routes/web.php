<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\HostController;
use App\Http\Controllers\PlayController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ScreenController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Người chơi (điện thoại) - không cần đăng nhập
|--------------------------------------------------------------------------
*/
Route::get('/', fn () => redirect('/play'));
Route::get('/play', [PlayController::class, 'index']);
Route::post('/play/join', [PlayController::class, 'join']);
Route::post('/play/leave', [PlayController::class, 'leave']);
Route::post('/play/answer', [PlayController::class, 'answer']);
Route::get('/play/state', [PlayController::class, 'state']);

/*
|--------------------------------------------------------------------------
| Màn hình trình chiếu (máy chiếu)
|--------------------------------------------------------------------------
*/
Route::get('/screen', [ScreenController::class, 'index']);
Route::get('/screen/state', [ScreenController::class, 'state']);

/*
|--------------------------------------------------------------------------
| MC đăng nhập
|--------------------------------------------------------------------------
*/
Route::get('/login', [HostController::class, 'loginForm']);
Route::post('/login', [HostController::class, 'login']);
Route::post('/logout', [HostController::class, 'logout']);

/*
|--------------------------------------------------------------------------
| Trang MC điều khiển + trang quản trị (cần mật khẩu)
|--------------------------------------------------------------------------
*/
Route::middleware('host')->group(function () {
    // Điều khiển game
    Route::get('/host', [HostController::class, 'index']);
    Route::get('/host/state', [HostController::class, 'state']);
    Route::post('/host/next', [HostController::class, 'next']);
    Route::post('/host/prev', [HostController::class, 'prev']);
    Route::post('/host/goto', [HostController::class, 'goto']);
    Route::post('/host/restart-timer', [HostController::class, 'restartTimer']);
    Route::post('/host/add-time', [HostController::class, 'addTime']);
    Route::post('/host/end-time', [HostController::class, 'endTime']);
    Route::post('/host/grade', [HostController::class, 'grade']);
    Route::post('/host/adjust', [HostController::class, 'adjust']);
    Route::post('/host/reset', [HostController::class, 'reset']);
    Route::post('/host/undo', [HostController::class, 'undo']);
    Route::post('/host/release', [HostController::class, 'release']);
    Route::post('/host/reload-all', [HostController::class, 'reloadAll']);
    Route::post('/host/restore/{snapshot}', [HostController::class, 'restore']);

    // Sao lưu / khôi phục dữ liệu
    Route::get('/admin/backups', [BackupController::class, 'index']);
    Route::post('/admin/backups', [BackupController::class, 'store']);
    Route::post('/admin/backups/export-sql', [BackupController::class, 'exportSql']);
    Route::get('/admin/backups/{name}/download', [BackupController::class, 'download']);
    Route::post('/admin/backups/{name}/restore', [BackupController::class, 'restore']);
    Route::delete('/admin/backups/{name}', [BackupController::class, 'destroy']);

    // Quản trị: vòng chơi + đội
    Route::get('/admin', [AdminController::class, 'index']);
    Route::post('/admin/rounds', [AdminController::class, 'storeRound']);
    Route::put('/admin/rounds/{round}', [AdminController::class, 'updateRound']);
    Route::delete('/admin/rounds/{round}', [AdminController::class, 'destroyRound']);
    Route::post('/admin/teams', [AdminController::class, 'storeTeam']);
    Route::put('/admin/teams/{team}', [AdminController::class, 'updateTeam']);
    Route::delete('/admin/teams/{team}', [AdminController::class, 'destroyTeam']);

    // Quản trị: câu hỏi
    Route::get('/admin/questions/create', [QuestionController::class, 'create']);
    Route::post('/admin/questions', [QuestionController::class, 'store']);
    Route::get('/admin/questions/{question}/edit', [QuestionController::class, 'edit']);
    Route::put('/admin/questions/{question}', [QuestionController::class, 'update']);
    Route::delete('/admin/questions/{question}', [QuestionController::class, 'destroy']);
    Route::post('/admin/questions/{question}/toggle', [QuestionController::class, 'toggle']);
    Route::post('/admin/questions/{question}/move', [QuestionController::class, 'move']);
    Route::post('/admin/questions/{question}/duplicate', [QuestionController::class, 'duplicate']);
});
