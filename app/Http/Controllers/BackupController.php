<?php

namespace App\Http\Controllers;

use App\Support\Backup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Trang sao lưu / khôi phục dữ liệu (/admin/backups).
 */
class BackupController extends Controller
{
    public function index()
    {
        return view('admin.backups', ['backups' => Backup::all()]);
    }

    public function store(Request $request)
    {
        $name = Backup::create($request->input('note') ?: 'thu-cong');

        return back()->with('success', "Đã tạo bản sao lưu: $name");
    }

    /** Xuất ra database/atgt.sql (để commit lên git, mang sang máy khác). */
    public function exportSql()
    {
        Artisan::call('db:export');

        return back()->with('success', 'Đã xuất dữ liệu ra file database/atgt.sql');
    }

    public function download(string $name)
    {
        return response()->download(Backup::path($name));
    }

    public function restore(string $name)
    {
        Backup::restore($name);

        return back()->with('success', "Đã khôi phục dữ liệu từ $name (dữ liệu trước đó đã được tự động sao lưu)");
    }

    public function destroy(string $name)
    {
        Backup::delete($name);

        return back()->with('success', "Đã xóa bản sao lưu $name");
    }
}
