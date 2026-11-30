@extends('layout')

@section('title', 'Vào chơi - An Toàn Giao Thông')
@section('body_class', 'bg-slate-900 text-white min-h-screen')

@section('content')
@if (! $team)
    {{-- ===== Chọn đội ===== --}}
    <div class="max-w-md mx-auto p-5">
        <div class="text-center my-8">
            <div class="text-6xl mb-3">🚦</div>
            <h1 class="text-3xl font-black">AN TOÀN <span class="text-yellow-400">GIAO THÔNG</span></h1>
            <p class="text-slate-400 mt-2">Chọn đội của bạn</p>
            <p class="text-slate-500 text-sm mt-1">Mỗi đội chỉ dùng <b>1 điện thoại</b></p>
        </div>
        @if (session('error'))
            <div class="bg-red-600/90 rounded-xl p-3 mb-4 text-center">{{ session('error') }}</div>
        @endif
        <div class="space-y-3">
            @forelse ($teams as $t)
                @if ($t->isClaimed())
                    <div class="w-full rounded-2xl py-4 text-center opacity-40 border-2 border-dashed" style="border-color: {{ $t->color }}">
                        <div class="text-2xl font-bold">{{ $t->name }}</div>
                        <div class="text-sm">🔒 Đã có điện thoại tham gia</div>
                    </div>
                @else
                    <form method="POST" action="/play/join" onsubmit="return confirm('Vào đội này?\nSau khi trò chơi bắt đầu sẽ không đổi đội được nữa.')">
                        @csrf
                        <input type="hidden" name="team_id" value="{{ $t->id }}">
                        <button class="w-full rounded-2xl py-5 text-2xl font-bold shadow-lg active:scale-95 transition" style="background: {{ $t->color }}">
                            {{ $t->name }}
                        </button>
                    </form>
                @endif
            @empty
                <p class="text-center text-slate-400">Chưa có đội nào. Nhờ MC tạo đội trong trang quản trị.</p>
            @endforelse
        </div>
        <div class="text-center mt-6">
            <button type="button" onclick="location.reload()" class="bg-slate-700 rounded-lg px-4 py-2 font-semibold">⟳ Tải lại</button>
        </div>
        <p class="text-center text-slate-500 text-xs mt-3">Trang tự cập nhật. Đội của bạn bị khóa nhầm? Nhờ MC bấm "Mở khóa".</p>
    </div>
    <script>
        // Tự tải lại để thấy đội nào vừa có/hết người giữ
        setTimeout(() => location.reload(), 5000);
    </script>
@else
    {{-- ===== Màn hình chơi ===== --}}
    <div class="max-w-md mx-auto min-h-screen flex flex-col">
        <header class="flex items-center justify-between px-4 py-3" style="background: {{ $team->color }}">
            <div class="font-bold text-xl">{{ $team->name }}</div>
            <div class="flex items-center gap-3">
                <span id="score" class="bg-black/25 rounded-lg px-3 py-1 font-bold tabular-nums"></span>
                <button type="button" onclick="reloadPage()" class="bg-black/25 rounded-lg px-3 py-1 font-bold" title="Tải lại trang">⟳</button>
                <form method="POST" action="/play/leave" id="leaveForm" class="{{ $canLeave ? '' : 'hidden' }}" onsubmit="return confirm('Rời đội này để chọn đội khác?')">
                    @csrf
                    <button class="text-sm underline opacity-80">Đổi đội</button>
                </form>
            </div>
        </header>
        @if (session('error'))
            <div class="bg-red-600/90 p-3 text-center text-sm">{{ session('error') }}</div>
        @endif

        <div id="timerWrap" class="hidden px-4 pt-3">
            <div class="flex items-center gap-3">
                <div class="flex-1 h-3 bg-slate-700 rounded-full overflow-hidden">
                    <div id="timerBar" class="h-full bg-yellow-400"></div>
                </div>
                <div id="timer" class="text-3xl font-black tabular-nums w-12 text-right"></div>
            </div>
        </div>

        <main id="main" class="flex-1 p-4"></main>

        {{-- Các đội: đã trả lời chưa / được bao nhiêu điểm (giống thanh dưới màn chiếu) --}}
        <div id="teamsStrip" class="px-4 pb-4"></div>

        {{-- Xem ảnh phóng to: bấm vào ảnh để mở, bấm lần nữa để đóng --}}
        <div id="zoom" onclick="this.classList.add('hidden')" class="hidden fixed inset-0 z-50 bg-black/90 flex items-center justify-center p-3">
            <img id="zoomImg" class="max-w-full max-h-full object-contain bg-white rounded-xl">
            <div class="absolute top-3 right-4 text-3xl">✕</div>
        </div>

        <div id="toast" class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 bg-white text-slate-900 font-semibold px-5 py-3 rounded-xl shadow-xl"></div>
        <div id="offline" class="hidden fixed top-0 inset-x-0 bg-red-600 text-center py-1 text-sm">⚠ Mất kết nối, đang thử lại…</div>
    </div>
@endif
@endsection

@if ($team)
@push('scripts')
<script>
    const TEAM_ID = {{ $team->id }};
    const main = document.getElementById('main');
    let current = null;
    let orderList = [];   // thứ tự đang xếp (câu xếp thứ tự)

    startPolling('/play/state', (state, changed) => {
        // MC vừa mở khóa đội -> máy này không còn thuộc đội, quay về trang chọn đội
        if (state.my_team_id !== TEAM_ID) { location.reload(); return; }

        // Chỉ hiện nút "Đổi đội" khi đang ở phòng chờ
        document.getElementById('leaveForm').classList.toggle('hidden', !state.can_leave);

        const myTeam = state.teams.find(t => t.id === TEAM_ID);
        document.getElementById('score').textContent = (myTeam?.score ?? 0) + ' điểm';

        const questionChanged = current?.question?.id !== state.question?.id;
        const answerChanged = JSON.stringify(current?.my_answer) !== JSON.stringify(state.my_answer);
        current = state;
        renderTeams(state);

        if (state.phase === 'question') Timer.set(state.remaining, state.question.time_limit);
        if (questionChanged) orderList = state.question ? state.question.options.map((_, i) => i + 1) : [];

        // Không vẽ lại khi đang gõ tự luận (tránh mất chữ)
        const typing = document.activeElement?.id === 'essay';
        if ((changed || answerChanged) && !(typing && !questionChanged && state.phase === 'question')) render(state);
    });

    setInterval(() => {
        const wrap = document.getElementById('timerWrap');
        const active = current?.phase === 'question';
        wrap.classList.toggle('hidden', !active);
        if (!active) return;
        const left = Timer.left();
        document.getElementById('timer').textContent = left;
        document.getElementById('timer').classList.toggle('pulse-red', left <= 5);
        document.getElementById('timerBar').style.width = (Timer.fraction() * 100) + '%';
        // Hết giờ: khóa các nút
        main.querySelectorAll('[data-answer]').forEach(b => b.disabled = left <= 0);
        document.getElementById('timeUp')?.classList.toggle('hidden', left > 0);
        // Ảnh mờ rõ dần theo đồng hồ (giống màn chiếu)
        const img = document.getElementById('qImage');
        if (img) img.style.filter = `blur(${blurPx()}px)`;
    }, 200);

    // Độ mờ ảnh: hết giờ thì rõ hẳn. Ảnh trên điện thoại nhỏ hơn màn chiếu nên mờ ít hơn (24px so với 40px)
    function blurPx() {
        return Math.round(Timer.fraction() * 24);
    }

    function zoomImage(src) {
        document.getElementById('zoomImg').src = src;
        document.getElementById('zoom').classList.remove('hidden');
    }

    // Ảnh câu hỏi
    function imageHtml(q, isReveal) {
        if (!q.image) return '';
        if (q.blur_reveal && !isReveal) {
            // Ảnh mờ rõ dần: vẽ bằng ảnh nền để người chơi không bấm giữ "mở ảnh" xem trước bản rõ
            return `<div class="rounded-xl overflow-hidden bg-white mb-4">
                <div id="qImage" class="w-full h-60 bg-center bg-no-repeat bg-contain select-none pointer-events-none"
                     style="background-image:url('${q.image}'); filter:blur(${blurPx()}px); transition:filter .2s linear"></div>
            </div>`;
        }
        return `<img src="${q.image}" onclick="zoomImage(this.src)"
            class="w-full ${isReveal ? 'max-h-44' : 'max-h-64'} object-contain bg-white rounded-xl mb-4">
            <p class="text-center text-slate-500 text-xs -mt-3 mb-3">Bấm vào ảnh để phóng to</p>`;
    }

    // Danh sách đội dưới cùng: đang hỏi thì hiện đội nào đã trả lời, công bố thì hiện điểm từng đội
    function renderTeams(s) {
        const strip = document.getElementById('teamsStrip');
        if (!['question', 'reveal'].includes(s.phase)) { strip.innerHTML = ''; return; }

        strip.innerHTML = `<div class="grid grid-cols-2 gap-2 mt-2">` + s.teams.map(t => {
            let badge = '';
            if (s.phase === 'question') {
                badge = t.answered ? '<span class="text-green-400">✔ Đã trả lời</span>' : '<span class="text-slate-500">…</span>';
            } else {
                const res = s.reveal.results.find(r => r.team_id === t.id);
                if (!res?.answered) badge = '<span class="text-slate-500">Không trả lời</span>';
                else if (res.points === null) badge = '<span class="text-yellow-300">⏳ Chờ chấm</span>';
                else if (res.points > 0) badge = `<span class="text-green-400 font-bold">+${res.points}</span>`;
                else badge = '<span class="text-red-400">✘ 0</span>';
            }
            const me = t.id === TEAM_ID ? 'ring-2 ring-white/70' : '';
            return `<div class="bg-slate-800 rounded-lg px-3 py-2 border-l-4 ${me}" style="border-color:${esc(t.color)}">
                <div class="flex justify-between gap-2 text-sm font-bold"><span class="truncate">${esc(t.name)}</span><span class="tabular-nums">${t.score}</span></div>
                <div class="text-xs">${badge}</div>
            </div>`;
        }).join('') + `</div>`;
    }

    // Tải lại trang (đáp án đã gửi vẫn còn; chỉ hỏi lại nếu đang gõ tự luận dở mà chưa gửi)
    function reloadPage() {
        const essay = document.getElementById('essay');
        const unsent = essay && essay.value.trim() && essay.value.trim() !== (current?.my_answer?.content ?? '');
        if (!unsent || confirm('Câu trả lời đang gõ chưa gửi sẽ bị mất. Vẫn tải lại?')) location.reload();
    }

    function toast(msg) {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.classList.remove('hidden');
        clearTimeout(t._h);
        t._h = setTimeout(() => t.classList.add('hidden'), 1800);
    }

    async function send(content) {
        try {
            await api('/play/answer', { content: String(content) });
            current.my_answer = { content: String(content) };
            toast('✔ Đã gửi câu trả lời');
            render(current);
        } catch (e) {
            toast('⚠ ' + e.message);
        }
    }

    // ===== Vẽ màn hình =====
    function render(s) {
        const waiting = (icon, title, sub = '') => `
            <div class="h-full flex flex-col items-center justify-center text-center py-20 fade-in">
                <div class="text-6xl mb-4">${icon}</div>
                <div class="text-2xl font-bold">${title}</div>
                <div class="text-slate-400 mt-2">${sub}</div>
            </div>`;

        if (s.phase === 'lobby') return main.innerHTML = waiting('⏳', 'Đã vào đội!', 'Chờ MC bắt đầu trò chơi…');
        if (s.phase === 'round_intro') return renderRoundIntro(s);
        if (s.phase === 'scoreboard') return renderScoreboard(s);
        if (s.phase === 'end') return renderEnd(s);
        if (s.phase === 'question') return renderQuestion(s);
        if (s.phase === 'reveal') return renderReveal(s);
    }

    function renderRoundIntro(s) {
        main.innerHTML = `
            <div class="text-center py-12 pop-in">
                <div class="text-sm text-slate-400 tracking-widest mb-3">CHUẨN BỊ</div>
                <h1 class="text-3xl font-black text-yellow-400 mb-6">${esc(s.round.title)}</h1>
                ${s.round.description ? `<p class="text-lg text-slate-200 leading-relaxed bg-white/5 rounded-xl p-4 text-left">${nl2br(s.round.description)}</p>` : ''}
            </div>`;
    }

    // Bảng xếp hạng các đội, đội mình được tô nổi
    function rankingHtml(teams) {
        return `<div class="space-y-2">` + teams.map((t, i) => `
            <div class="flex items-center gap-3 rounded-xl px-3 py-3 fade-in ${t.id === TEAM_ID ? 'bg-white/15 ring-2 ring-white/70' : 'bg-slate-800'}"
                 style="animation-delay:${i * 0.1}s; border-left: 6px solid ${esc(t.color)}">
                <div class="text-2xl font-black w-9 text-center">${['🥇', '🥈', '🥉'][i] ?? (i + 1)}</div>
                <div class="flex-1 text-lg font-bold truncate">${esc(t.name)}${t.id === TEAM_ID ? ' <span class="text-xs font-normal text-slate-300">(đội bạn)</span>' : ''}</div>
                <div class="text-2xl font-black tabular-nums">${t.score}</div>
            </div>`).join('') + `</div>`;
    }

    function renderScoreboard(s) {
        const teams = [...s.teams].sort((a, b) => b.score - a.score);
        main.innerHTML = `
            <div class="py-6">
                <h1 class="text-3xl font-black text-center text-yellow-400 mb-6 pop-in">🏆 BẢNG ĐIỂM</h1>
                ${rankingHtml(teams)}
            </div>`;
    }

    function renderEnd(s) {
        const teams = [...s.teams].sort((a, b) => b.score - a.score);
        const winner = teams[0];
        const myRank = teams.findIndex(t => t.id === TEAM_ID) + 1;
        const won = winner && winner.score === teams.find(t => t.id === TEAM_ID)?.score;
        main.innerHTML = `
            <div class="py-6 text-center">
                <div class="text-7xl mb-3 pop-in">${won ? '🏆' : '🎉'}</div>
                <div class="text-sm text-slate-400">ĐỘI CHIẾN THẮNG</div>
                <h1 class="text-4xl font-black my-2 pop-in" style="color:${esc(winner?.color)}">${esc(winner?.name ?? '')}</h1>
                <div class="text-2xl font-bold text-yellow-400 mb-2">${winner?.score ?? 0} điểm</div>
                <div class="text-lg mb-6">${won ? '🎊 Chúc mừng đội bạn!' : `Đội bạn xếp hạng <b>${myRank}</b>`}</div>
                <div class="text-left">${rankingHtml(teams)}</div>
                <p class="mt-6 text-slate-300">Cảm ơn đội bạn đã tham gia! Hãy luôn tham gia giao thông an toàn 🚦</p>
            </div>`;
    }

    function renderQuestion(s) {
        const q = s.question;
        const mine = s.my_answer?.content ?? null;
        let input = '';

        if (q.type === 'choice') {
            input = q.options.map((opt, i) => {
                const picked = mine === LETTERS[i];
                return `<button data-answer onclick="send('${LETTERS[i]}')"
                    class="${OPTION_COLORS[i]} ${picked ? 'ring-4 ring-white' : mine ? 'opacity-50' : ''} w-full rounded-2xl p-4 text-left text-lg font-semibold flex items-center gap-3 active:scale-95 transition disabled:opacity-30">
                    <span class="bg-white/25 rounded-lg w-10 h-10 flex items-center justify-center font-black shrink-0">${LETTERS[i]}</span>
                    <span class="flex-1">${esc(opt)}</span>${picked ? '✔' : ''}
                </button>`;
            }).join('<div class="h-3"></div>');
        }

        if (q.type === 'truefalse') {
            const btn = (val, label, color) => `
                <button data-answer onclick="send('${val}')"
                    class="${color} ${mine === val ? 'ring-4 ring-white' : mine ? 'opacity-50' : ''} rounded-2xl py-10 text-3xl font-black active:scale-95 transition disabled:opacity-30">${label}</button>`;
            input = `<div class="grid grid-cols-2 gap-4">${btn('true', '✅<br>ĐÚNG', 'bg-green-600')}${btn('false', '❌<br>SAI', 'bg-red-600')}</div>`;
        }

        if (q.type === 'essay') {
            input = `
                <textarea id="essay" rows="5" placeholder="Nhập câu trả lời của đội…"
                    class="w-full rounded-xl p-3 text-lg bg-white text-slate-900 placeholder:text-slate-400">${esc(mine ?? '')}</textarea>
                <button data-answer onclick="send(document.getElementById('essay').value)"
                    class="mt-3 w-full bg-yellow-400 text-slate-900 rounded-xl py-4 text-xl font-bold active:scale-95 disabled:opacity-30">
                    ${mine ? 'Gửi lại' : 'Gửi câu trả lời'}
                </button>`;
        }

        if (q.type === 'order') {
            input = `<div class="space-y-2">` + orderList.map((optIndex, pos) => `
                <div class="bg-slate-700 rounded-xl p-3 flex items-center gap-3">
                    <span class="bg-yellow-400 text-slate-900 rounded-full w-8 h-8 flex items-center justify-center font-black shrink-0">${pos + 1}</span>
                    <span class="flex-1 text-lg">${esc(q.options[optIndex - 1])}</span>
                    <button onclick="moveItem(${pos}, -1)" class="bg-slate-600 rounded-lg w-10 h-10 text-xl ${pos === 0 ? 'invisible' : ''}">▲</button>
                    <button onclick="moveItem(${pos}, 1)" class="bg-slate-600 rounded-lg w-10 h-10 text-xl ${pos === orderList.length - 1 ? 'invisible' : ''}">▼</button>
                </div>`).join('') + `</div>
                <button data-answer onclick="send(orderList.join(','))"
                    class="mt-4 w-full bg-yellow-400 text-slate-900 rounded-xl py-4 text-xl font-bold active:scale-95 disabled:opacity-30">
                    ${mine ? 'Gửi lại thứ tự' : 'Gửi thứ tự'}
                </button>`;
        }

        main.innerHTML = `
            <div class="fade-in">
                <div class="text-sm text-yellow-400 font-semibold">${esc(s.round?.title ?? '')} · Câu ${q.number}/${q.total} · ${q.points} điểm</div>
                <h2 class="text-xl font-bold my-3 leading-snug">${nl2br(q.content)}</h2>
                ${imageHtml(q, false)}
                ${input}
                ${mine && q.type !== 'essay' ? `<p class="text-center text-slate-400 text-sm mt-4">Có thể đổi đáp án cho đến khi hết giờ</p>` : ''}
                <div id="timeUp" class="hidden text-center text-2xl font-bold text-red-400 mt-6">⏰ Hết giờ!</div>
            </div>`;
    }

    function moveItem(pos, dir) {
        const target = pos + dir;
        [orderList[pos], orderList[target]] = [orderList[target], orderList[pos]];
        renderQuestion(current);
    }

    function renderReveal(s) {
        const mine = s.my_answer;
        let result;
        if (!mine) result = `<div class="text-6xl mb-3">😶</div><div class="text-2xl font-bold">Đội bạn chưa trả lời</div>`;
        else if (mine.points === null || mine.points === undefined) result = `<div class="text-6xl mb-3">⏳</div><div class="text-2xl font-bold">Đang chờ MC chấm điểm…</div>`;
        else if (mine.points > 0) result = `<div class="text-7xl mb-3 pop-in">🎉</div><div class="text-3xl font-black text-green-400">Chính xác! +${mine.points}</div>`;
        else result = `<div class="text-7xl mb-3 pop-in">😅</div><div class="text-3xl font-black text-red-400">Chưa đúng rồi!</div>`;

        const q = s.question;
        const r = s.reveal;
        const myContent = mine?.content ?? null;
        let body = '';

        // Trắc nghiệm: đáp án đúng được tô nổi, đáp án đội mình chọn có dấu
        if (q.type === 'choice') {
            const correctLetter = (r.answer_raw || '').toUpperCase();
            body = `<div class="space-y-2">` + q.options.map((opt, i) => {
                const correct = LETTERS[i] === correctLetter;
                const picked = (myContent || '').toUpperCase() === LETTERS[i];
                return `<div class="${OPTION_COLORS[i]} ${correct ? 'ring-4 ring-white' : 'opacity-30'} rounded-xl p-3 text-left font-semibold flex items-center gap-3">
                    <span class="bg-white/25 rounded-lg w-8 h-8 flex items-center justify-center font-black shrink-0">${LETTERS[i]}</span>
                    <span class="flex-1">${esc(opt)}</span>
                    ${picked ? '<span class="text-xs bg-black/30 rounded px-2 py-1 shrink-0">Đội bạn</span>' : ''}
                    ${correct ? '<span class="text-2xl shrink-0">✔</span>' : ''}
                </div>`;
            }).join('') + `</div>`;
        }

        if (q.type === 'truefalse') {
            const card = (val, label, color) => `
                <div class="${color} ${r.answer_raw === val ? 'ring-4 ring-white' : 'opacity-25'} rounded-xl py-4 text-2xl font-black text-center">
                    ${label}${myContent === val ? '<div class="text-xs font-semibold mt-1">Đội bạn chọn</div>' : ''}
                </div>`;
            body = `<div class="grid grid-cols-2 gap-3">${card('true', '✅ ĐÚNG', 'bg-green-600')}${card('false', '❌ SAI', 'bg-red-600')}</div>`;
        }

        // Xếp thứ tự: thứ tự đúng, kèm thứ tự đội mình đã xếp
        if (q.type === 'order') {
            const parts = r.answer.split('  →  ');
            const myOrder = myContent ? myContent.split(',').map(i => q.options[parseInt(i, 10) - 1] ?? '?') : null;
            body = `<div class="space-y-2">` + parts.map((p, i) => `
                <div class="pop-in bg-green-600 rounded-xl p-3 flex items-center gap-3 text-left" style="animation-delay:${i * 0.3}s">
                    <span class="bg-white text-green-700 rounded-full w-8 h-8 flex items-center justify-center font-black shrink-0">${i + 1}</span>
                    <span class="font-semibold">${esc(p)}</span>
                </div>`).join('') + `</div>
                ${myOrder ? `<div class="text-left text-sm text-slate-300 mt-3">Đội bạn xếp: ${myOrder.map(esc).join(' → ')}</div>` : ''}`;
        }

        if (q.type === 'essay' && myContent) {
            body = `<div class="bg-slate-800 rounded-xl p-3 text-left">
                <div class="text-xs text-slate-400">Đội bạn trả lời</div>
                <div>${nl2br(myContent)}</div>
            </div>`;
        }

        // Đáp án + giải thích (trắc nghiệm/đúng sai/xếp thứ tự đã thấy đáp án ở trên)
        const showAnswerText = q.type === 'essay' ? !!r.answer : q.type !== 'order';
        const answerBox = (showAnswerText || r.explanation) ? `
            <div class="mt-4 bg-white/10 border-l-4 border-yellow-400 rounded-xl p-4 text-left">
                ${showAnswerText ? `<div class="text-sm text-slate-400">${q.type === 'essay' ? 'Đáp án mẫu' : 'Đáp án'}</div>
                    <div class="text-lg font-bold text-yellow-300">${nl2br(r.answer)}</div>` : ''}
                ${r.explanation ? `<div class="mt-2 text-slate-200 leading-relaxed">${nl2br(r.explanation)}</div>` : ''}
            </div>` : '';

        main.innerHTML = `
            <div class="fade-in">
                <div class="text-center py-4">${result}</div>
                <div class="text-sm text-yellow-400 font-semibold">${esc(s.round?.title ?? '')} · Câu ${q.number}/${q.total}</div>
                <h2 class="text-lg font-bold my-2 leading-snug">${nl2br(q.content)}</h2>
                ${imageHtml(q, true)}
                ${body}
                ${answerBox}
            </div>`;
    }
</script>
@endpush
@endif
