<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\GameState;
use App\Models\Snapshot;
use App\Models\Team;
use App\Support\Backup;
use App\Support\GameFlow;
use App\Support\Network;
use Illuminate\Http\Request;

/**
 * Trang điều khiển của MC.
 *
 * Trước mỗi thao tác làm thay đổi game, hệ thống tự chụp lại trạng thái (Snapshot)
 * để MC có thể Hoàn tác hoặc quay về bất kỳ thời điểm nào trong Lịch sử.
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
        Snapshot::take('Bấm Tiếp (lúc đang ở: '.GameFlow::currentLabel().')');
        GameFlow::move(1);

        return GameFlow::payload('host');
    }

    /** Quay lại bước trước. */
    public function prev()
    {
        Snapshot::take('Bấm Lùi (lúc đang ở: '.GameFlow::currentLabel().')');
        GameFlow::move(-1);

        return GameFlow::payload('host');
    }

    /** Nhảy tới một bước bất kỳ. */
    public function goto(Request $request)
    {
        Snapshot::take('Nhảy bước (lúc đang ở: '.GameFlow::currentLabel().')');
        GameFlow::goTo((int) $request->input('index'));

        return GameFlow::payload('host');
    }

    /** Đếm giờ lại từ đầu cho câu hiện tại. */
    public function restartTimer()
    {
        $state = GameState::current();
        if ($state->phase === 'question') {
            Snapshot::take('Bấm Đếm lại (lúc đang ở: '.GameFlow::currentLabel().')');
            $state->change(['question_started_at' => now()]);
        }

        return GameFlow::payload('host');
    }

    /** Cộng thêm giờ cho câu đang hỏi (kể cả khi đã hết giờ: cho thêm từ bây giờ). */
    public function addTime(Request $request)
    {
        $seconds = max(1, min(300, (int) $request->input('seconds', 10)));
        $state = GameState::current();

        if ($state->phase === 'question' && $state->question) {
            Snapshot::take("Bấm +{$seconds}s (lúc đang ở: ".GameFlow::currentLabel().')');

            $limit = $state->question->time_limit;
            $elapsed = $state->question_started_at->diffInMilliseconds(now()) / 1000;
            $newRemaining = max(0, $limit - $elapsed) + $seconds;

            // Lùi mốc bắt đầu sao cho thời gian còn lại = $newRemaining
            $state->change([
                'question_started_at' => now()->subMilliseconds((int) (($limit - $newRemaining) * 1000)),
            ]);
        }

        return GameFlow::payload('host');
    }

    /** Kết thúc giờ ngay (khi các đội đã trả lời xong, đỡ phải chờ). */
    public function endTime()
    {
        $state = GameState::current();

        if ($state->phase === 'question' && $state->question) {
            Snapshot::take('Bấm Hết giờ (lúc đang ở: '.GameFlow::currentLabel().')');
            // Đặt mốc bắt đầu về quá khứ: hết giờ + qua luôn 2 giây "trễ mạng" -> khóa nhận đáp án ngay
            $state->change([
                'question_started_at' => now()->subSeconds($state->question->time_limit + 3),
            ]);
        }

        return GameFlow::payload('host');
    }

    /**
     * Chấm điểm (hoặc sửa điểm) một câu trả lời. Gửi lên một trong hai kiểu:
     *  - { answer_id, points }                 : cho thẳng số điểm
     *  - { answer_id, rubric: [0,2], extra: 1 } : tích tiêu chí (câu tự luận) + cộng/trừ thêm
     */
    public function grade(Request $request)
    {
        $data = $request->validate([
            'answer_id' => 'required|exists:answers,id',
            'points' => 'nullable|integer|min:-100|max:100',
            'rubric' => 'nullable|array',
            'rubric.*' => 'integer|min:0',
            'extra' => 'nullable|integer|min:-100|max:100',
        ]);

        $answer = Answer::with('question', 'team')->findOrFail($data['answer_id']);
        Snapshot::take('Chấm điểm '.$answer->team->name.' (lúc đang ở: '.GameFlow::currentLabel().')');

        if (array_key_exists('rubric', $data) || array_key_exists('extra', $data)) {
            $checked = array_map('intval', $data['rubric'] ?? []);
            $extra = (int) ($data['extra'] ?? 0);
            $answer->update([
                'rubric_checked' => $checked,
                'extra_points' => $extra,
                'points_awarded' => $answer->question->rubricScore($checked, $extra),
            ]);
        } else {
            $answer->update([
                'rubric_checked' => null,
                'extra_points' => 0,
                'points_awarded' => (int) $data['points'],
            ]);
        }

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

        $team = Team::findOrFail($data['team_id']);
        Snapshot::take(($data['delta'] > 0 ? 'Cộng ' : 'Trừ ').abs($data['delta']).' điểm '.$team->name);

        $team->increment('bonus', $data['delta']);
        GameState::current()->change([]);

        return GameFlow::payload('host');
    }

    /**
     * Mở khóa đội: nhả điện thoại đang giữ đội, để đội dùng máy khác vào lại
     * (khi điện thoại hết pin, bị hỏng...). Câu trả lời và điểm của đội vẫn giữ nguyên.
     */
    public function release(Request $request)
    {
        $data = $request->validate(['team_id' => 'required|exists:teams,id']);

        Team::whereKey($data['team_id'])->update(['device_token' => null, 'device_seen_at' => null]);
        GameState::current()->change([]);

        return GameFlow::payload('host');
    }

    /** Yêu cầu tất cả điện thoại và màn chiếu tải lại trang. */
    public function reloadAll()
    {
        GameState::requestReload();

        return GameFlow::payload('host');
    }

    /** Chơi lại từ đầu: xóa hết câu trả lời và điểm (có sao lưu trước). */
    public function reset()
    {
        Snapshot::take('Bấm Chơi lại từ đầu');
        Backup::create('truoc-khi-choi-lai', true);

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

    /** Hoàn tác thao tác gần nhất. */
    public function undo()
    {
        $last = Snapshot::latest('id')->first();
        if (! $last) {
            return response()->json(['message' => 'Không còn gì để hoàn tác'], 422);
        }

        $last->restore();
        $last->delete();

        return GameFlow::payload('host');
    }

    /** Quay về một thời điểm trong lịch sử. */
    public function restore(Snapshot $snapshot)
    {
        // Chụp lại trước khi khôi phục, để có thể Hoàn tác nếu chọn nhầm
        Snapshot::take('Khôi phục về lúc '.$snapshot->created_at->format('H:i:s'));
        $snapshot->restore();

        return GameFlow::payload('host');
    }
}
