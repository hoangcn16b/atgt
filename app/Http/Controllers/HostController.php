<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\GameState;
use App\Models\Team;
use App\Support\GameFlow;
use App\Support\Network;
use Illuminate\Http\Request;

/**
 * Trang điều khiển của MC.
 */
class HostController extends Controller
{
    public function loginForm()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        if ($request->input('password') !== config('app.host_password')) {
            return back()->with('error', 'Sai mật khẩu');
        }

        $request->session()->put('is_host', true);

        return redirect('/host');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('is_host');

        return redirect('/login');
    }

    public function index()
    {
        return view('host', [
            'playUrl' => Network::playUrl(),
            'lanIps' => Network::lanIps(),
        ]);
    }

    public function state()
    {
        return GameFlow::payload('host');
    }

    /** Sang bước tiếp theo. */
    public function next()
    {
        GameFlow::move(1);

        return GameFlow::payload('host');
    }

    /** Quay lại bước trước. */
    public function prev()
    {
        GameFlow::move(-1);

        return GameFlow::payload('host');
    }

    /** Nhảy tới một bước bất kỳ. */
    public function goto(Request $request)
    {
        GameFlow::goTo((int) $request->input('index'));

        return GameFlow::payload('host');
    }

    /** Đếm giờ lại từ đầu cho câu hiện tại. */
    public function restartTimer()
    {
        $state = GameState::current();
        if ($state->phase === 'question') {
            $state->change(['question_started_at' => now()]);
        }

        return GameFlow::payload('host');
    }

    /** Chấm điểm (hoặc sửa điểm) một câu trả lời. */
    public function grade(Request $request)
    {
        $data = $request->validate([
            'answer_id' => 'required|exists:answers,id',
            'points' => 'required|integer|min:-100|max:100',
        ]);

        Answer::whereKey($data['answer_id'])->update(['points_awarded' => $data['points']]);
        GameState::current()->change([]);

        return GameFlow::payload('host');
    }

    /** Cộng / trừ điểm tay cho một đội. */
    public function adjust(Request $request)
    {
        $data = $request->validate([
            'team_id' => 'required|exists:teams,id',
            'delta' => 'required|integer|min:-100|max:100',
        ]);

        Team::whereKey($data['team_id'])->increment('bonus', $data['delta']);
        GameState::current()->change([]);

        return GameFlow::payload('host');
    }

    /** Chơi lại từ đầu: xóa hết câu trả lời và điểm. */
    public function reset()
    {
        Answer::query()->delete();
        Team::query()->update(['bonus' => 0]);
        GameState::current()->change([
            'phase' => 'lobby',
            'round_id' => null,
            'question_id' => null,
            'question_started_at' => null,
        ]);

        return GameFlow::payload('host');
    }
}
