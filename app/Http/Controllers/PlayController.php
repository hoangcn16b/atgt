<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\GameState;
use App\Models\Team;
use App\Support\GameFlow;
use Illuminate\Http\Request;

/**
 * Trang dành cho điện thoại của các đội.
 */
class PlayController extends Controller
{
    public function index(Request $request)
    {
        $team = Team::find($request->session()->get('team_id'));

        return view('play', [
            'team' => $team,
            'teams' => Team::orderBy('id')->get(),
        ]);
    }

    /** Chọn đội. */
    public function join(Request $request)
    {
        $data = $request->validate(['team_id' => 'required|exists:teams,id']);
        $request->session()->put('team_id', (int) $data['team_id']);

        return redirect('/play');
    }

    /** Đổi đội. */
    public function leave(Request $request)
    {
        $request->session()->forget('team_id');

        return redirect('/play');
    }

    /** Điện thoại hỏi trạng thái game mỗi giây. */
    public function state(Request $request)
    {
        return GameFlow::payload('play', $request->session()->get('team_id'));
    }

    /** Gửi câu trả lời. Gửi lại sẽ ghi đè câu trả lời cũ (khi còn thời gian). */
    public function answer(Request $request)
    {
        $data = $request->validate(['content' => 'required|string|max:2000']);

        $team = Team::find($request->session()->get('team_id'));
        if (! $team) {
            return response()->json(['message' => 'Bạn chưa chọn đội'], 422);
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
            ['content' => trim($data['content']), 'points_awarded' => $question->autoGrade($data['content'])],
        );

        return ['ok' => true];
    }
}
