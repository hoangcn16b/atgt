<?php

namespace App\Http\Controllers;

use App\Models\Round;
use App\Models\Team;
use App\Support\Backup;
use Illuminate\Http\Request;

/**
 * Trang quản trị: danh sách vòng chơi, câu hỏi và các đội.
 */
class AdminController extends Controller
{
    // Ước tính thời gian (giây) cho các phần ngoài thời gian trả lời câu hỏi
    public const SECONDS_REVEAL = 20;      // công bố đáp án + giải thích, mỗi câu
    public const SECONDS_ROUND_INTRO = 20; // giới thiệu luật mỗi vòng
    public const SECONDS_SCOREBOARD = 30;  // bảng điểm cuối mỗi vòng
    public const SECONDS_OPENING = 120;    // mở màn (quét QR, chọn đội) + kết thúc trao giải

    public function index()
    {
        $rounds = Round::with('questions')->orderBy('position')->orderBy('id')->get();

        // Ước tính thời lượng từng vòng (chỉ tính câu đang bật)
        $estimates = [];
        foreach ($rounds as $round) {
            $active = $round->questions->where('enabled', true);
            $estimates[$round->id] = [
                'count' => $active->count(),
                'answer' => $active->sum('time_limit'),
                'total' => self::SECONDS_ROUND_INTRO + self::SECONDS_SCOREBOARD
                    + $active->sum('time_limit') + $active->count() * self::SECONDS_REVEAL,
            ];
        }

        return view('admin.index', [
            'rounds' => $rounds,
            'teams' => Team::orderBy('id')->get(),
            'estimates' => $estimates,
            'totalSeconds' => self::SECONDS_OPENING + array_sum(array_column($estimates, 'total')),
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
        Backup::create('truoc-khi-xoa-vong', true);
        $round->delete();

        return back()->with('success', 'Đã xóa vòng (đã tự sao lưu trước khi xóa, có thể khôi phục ở trang Sao lưu)');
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
        Backup::create('truoc-khi-xoa-doi', true);
        $team->delete();

        return back()->with('success', 'Đã xóa đội (đã tự sao lưu trước khi xóa)');
    }

    private function validateTeam(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'color' => 'required|string|max:20',
        ]);
    }
}
