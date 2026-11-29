<?php

namespace App\Http\Controllers;

use App\Models\Round;
use App\Models\Team;
use Illuminate\Http\Request;

/**
 * Trang quản trị: danh sách vòng chơi, câu hỏi và các đội.
 */
class AdminController extends Controller
{
    public function index()
    {
        return view('admin.index', [
            'rounds' => Round::with('questions')->orderBy('position')->orderBy('id')->get(),
            'teams' => Team::orderBy('id')->get(),
        ]);
    }

    // ===== Vòng chơi =====

    public function storeRound(Request $request)
    {
        Round::create($this->validateRound($request));

        return back()->with('success', 'Đã thêm vòng mới');
    }

    public function updateRound(Request $request, Round $round)
    {
        $round->update($this->validateRound($request));

        return back()->with('success', 'Đã lưu vòng');
    }

    public function destroyRound(Round $round)
    {
        $round->delete();

        return back()->with('success', 'Đã xóa vòng và các câu hỏi trong vòng');
    }

    private function validateRound(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'position' => 'required|integer|min:1',
        ]);
    }

    // ===== Đội chơi =====

    public function storeTeam(Request $request)
    {
        Team::create($this->validateTeam($request));

        return back()->with('success', 'Đã thêm đội');
    }

    public function updateTeam(Request $request, Team $team)
    {
        $team->update($this->validateTeam($request));

        return back()->with('success', 'Đã lưu đội');
    }

    public function destroyTeam(Team $team)
    {
        $team->delete();

        return back()->with('success', 'Đã xóa đội');
    }

    private function validateTeam(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'color' => 'required|string|max:20',
        ]);
    }
}
