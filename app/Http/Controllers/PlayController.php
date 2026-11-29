<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\GameState;
use App\Models\Team;
use App\Support\GameFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Trang dành cho điện thoại của các đội.
 *
 * Mỗi điện thoại có 1 mã riêng (lưu trong cookie "atgt_device").
 * Mỗi đội chỉ được 1 điện thoại giữ: máy đầu tiên chọn đội sẽ khóa đội đó.
 * Chỉ đổi đội được khi game đang ở phòng chờ. Nếu điện thoại hỏng,
 * MC bấm "Mở khóa" trên trang MC để đội dùng máy khác vào lại.
 */
class PlayController extends Controller
{
    private const COOKIE = 'atgt_device';

    public function index(Request $request)
    {
        $token = $this->deviceToken($request);
        $team = Team::where('device_token', $token)->first();

        return view('play', [
            'team' => $team,
            'teams' => Team::orderBy('id')->get(),
            'canLeave' => $this->canChangeTeam(),
        ]);
    }

    /** Chọn đội. */
    public function join(Request $request)
    {
        $data = $request->validate(['team_id' => 'required|exists:teams,id']);
        $token = $this->deviceToken($request);

        $current = Team::where('device_token', $token)->first();
        if ($current && $current->id != $data['team_id'] && ! $this->canChangeTeam()) {
            return redirect('/play')->with('error', 'Trò chơi đã bắt đầu, không đổi đội được nữa.');
        }

        // Khóa đội cho máy này (chỉ thành công nếu đội chưa có máy nào khác giữ)
        $claimed = DB::transaction(function () use ($data, $token) {
            $ok = Team::whereKey($data['team_id'])
                ->where(fn ($q) => $q->whereNull('device_token')->orWhere('device_token', $token))
                ->update(['device_token' => $token, 'device_seen_at' => now()]);

            if ($ok) {
                // Nhả đội cũ (nếu có) của máy này
                Team::where('device_token', $token)->whereKeyNot($data['team_id'])
                    ->update(['device_token' => null, 'device_seen_at' => null]);
            }

            return $ok;
        });

        if (! $claimed) {
            return redirect('/play')->with('error', 'Đội này đã có điện thoại khác tham gia. Nếu máy kia bị hỏng, nhờ MC bấm "Mở khóa" cho đội.');
        }

        GameState::current()->change([]);

        return redirect('/play');
    }

    /** Rời đội để chọn đội khác (chỉ khi đang ở phòng chờ). */
    public function leave(Request $request)
    {
        if (! $this->canChangeTeam()) {
            return redirect('/play')->with('error', 'Trò chơi đã bắt đầu, không đổi đội được nữa. Cần hỗ trợ hãy gọi MC.');
        }

        Team::where('device_token', $this->deviceToken($request))
            ->update(['device_token' => null, 'device_seen_at' => null]);
        GameState::current()->change([]);

        return redirect('/play');
    }

    /** Điện thoại hỏi trạng thái game mỗi giây. */
    public function state(Request $request)
    {
        $team = Team::where('device_token', $this->deviceToken($request))->first();

        // Ghi nhận máy còn kết nối (để MC thấy trạng thái online)
        if ($team && (! $team->device_seen_at || $team->device_seen_at->diffInSeconds(now()) >= 3)) {
            $team->forceFill(['device_seen_at' => now()])->saveQuietly();
        }

        return array_merge(GameFlow::payload('play', $team?->id), [
            'my_team_id' => $team?->id,
            'can_leave' => $this->canChangeTeam(),
        ]);
    }

    /** Gửi câu trả lời. Gửi lại sẽ ghi đè câu trả lời cũ (khi còn thời gian). */
    public function answer(Request $request)
    {
        $data = $request->validate(['content' => 'required|string|max:2000']);

        $team = Team::where('device_token', $this->deviceToken($request))->first();
        if (! $team) {
            return response()->json(['message' => 'Máy này chưa thuộc đội nào (có thể MC vừa mở khóa). Hãy tải lại trang.'], 422);
        }

        $state = GameState::current();
        $question = $state->question;

        if ($state->phase !== 'question' || ! $question) {
            return response()->json(['message' => 'Hiện không có câu hỏi nào đang mở'], 422);
        }

        // Cho phép trễ 2 giây vì độ trễ mạng
        if ($state->question_started_at->diffInSeconds(now()) > $question->time_limit + 2) {
            return response()->json(['message' => 'Đã hết giờ!'], 422);
        }

        Answer::updateOrCreate(
            ['question_id' => $question->id, 'team_id' => $team->id],
            [
                'content' => trim($data['content']),
                'rubric_checked' => null,
                'extra_points' => 0,
                'points_awarded' => $question->autoGrade($data['content']),
            ],
        );

        return ['ok' => true];
    }

    /** Chỉ được đổi đội khi đang ở phòng chờ hoặc game đã kết thúc. */
    private function canChangeTeam(): bool
    {
        return in_array(GameState::current()->phase, ['lobby', 'end']);
    }

    /** Mã riêng của điện thoại này (tạo mới nếu chưa có, lưu cookie 1 năm). */
    private function deviceToken(Request $request): string
    {
        $token = $request->cookie(self::COOKIE);

        if (! $token || strlen($token) < 20) {
            $token = $request->attributes->get(self::COOKIE) ?? Str::random(40);
            $request->attributes->set(self::COOKIE, $token);
            Cookie::queue(self::COOKIE, $token, 60 * 24 * 365);
        }

        return $token;
    }
}
