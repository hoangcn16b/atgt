@extends('layout')

@section('title', 'MC điều khiển')

@section('content')
<div class="max-w-6xl mx-auto p-4">
    {{-- Thanh trên --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h1 class="text-2xl font-black">🎤 MC điều khiển</h1>
        <div class="flex flex-wrap gap-2 text-sm">
            <a href="/screen" target="_blank" class="bg-slate-800 text-white rounded-lg px-3 py-2">🖥 Mở màn chiếu</a>
            <a href="/admin" class="bg-white border rounded-lg px-3 py-2">⚙ Quản lý câu hỏi / đội</a>
            <button onclick="resetGame()" class="bg-white border border-red-300 text-red-600 rounded-lg px-3 py-2">↺ Chơi lại từ đầu</button>
            <form method="POST" action="/logout">@csrf<button class="bg-white border rounded-lg px-3 py-2">Đăng xuất</button></form>
        </div>
    </div>

    {{-- Link vào chơi --}}
    <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-3 mb-4 text-sm">
        📱 Link vào chơi: <b class="font-mono">{{ $playUrl }}</b>
        @if (count($lanIps) > 1)
            <span class="text-slate-500">(IP khác của máy: {{ implode(', ', array_slice($lanIps, 1)) }}. Nếu điện thoại không vào được, thử IP khác hoặc đặt GAME_URL trong file .env)</span>
        @endif
    </div>

    {{-- Điều khiển --}}
    <div class="bg-white rounded-2xl shadow p-4 mb-4">
        <div class="flex flex-wrap items-center gap-3">
            <button onclick="act('/host/prev')" class="bg-slate-200 hover:bg-slate-300 rounded-xl px-5 py-4 text-lg font-bold">◀ Lùi</button>
            <button onclick="act('/host/next')" class="bg-blue-600 hover:bg-blue-700 text-white rounded-xl px-8 py-4 text-xl font-bold flex-1 sm:flex-none">
                <span id="nextLabel">Tiếp ▶</span>
            </button>
            <div id="timerBox" class="hidden flex items-center gap-2">
                <div id="timer" class="text-4xl font-black tabular-nums w-16 text-center"></div>
                <button onclick="act('/host/restart-timer')" class="bg-slate-200 rounded-lg px-3 py-2 text-sm">⟳ Đếm lại</button>
            </div>
            <select id="stepSelect" onchange="act('/host/goto', { index: this.value })"
                class="ml-auto border rounded-lg px-3 py-2 max-w-full sm:max-w-xs font-mono text-sm"></select>
        </div>
        <p class="text-xs text-slate-400 mt-2">Phím tắt: <b>→</b> hoặc <b>Space</b> = Tiếp, <b>←</b> = Lùi</p>
    </div>

    <div class="grid lg:grid-cols-3 gap-4">
        {{-- Câu hỏi hiện tại + câu trả lời các đội --}}
        <div class="lg:col-span-2 space-y-4">
            <div id="current" class="bg-white rounded-2xl shadow p-4"></div>
            <div id="answers" class="bg-white rounded-2xl shadow p-4 hidden"></div>
        </div>

        {{-- Điểm các đội --}}
        <div class="bg-white rounded-2xl shadow p-4 h-fit">
            <h2 class="font-bold text-lg mb-3">🏆 Điểm các đội</h2>
            <div id="teams" class="space-y-2"></div>
            <p class="text-xs text-slate-400 mt-3">+/− để cộng trừ điểm tay (thưởng, phạt…)</p>
        </div>
    </div>

    <div id="offline" class="hidden fixed bottom-4 right-4 bg-red-600 text-white px-4 py-2 rounded-lg">⚠ Mất kết nối server</div>
</div>
@endsection

@push('scripts')
<script>
    let current = null;
    const PHASE_LABEL = {
        lobby: 'Phòng chờ', round_intro: 'Giới thiệu vòng', question: 'Đang hỏi',
        reveal: 'Công bố đáp án', scoreboard: 'Bảng điểm', end: 'Kết thúc',
    };

    const poller = startPolling('/host/state', (state, changed) => {
        current = state;
        if (state.phase === 'question') Timer.set(state.remaining, state.question.time_limit);
        if (changed) render(state);
        renderTeams(state);
        renderAnswers(state);  // câu trả lời đến liên tục nên luôn vẽ lại
    });

    setInterval(() => {
        const box = document.getElementById('timerBox');
        box.classList.toggle('hidden', current?.phase !== 'question');
        if (current?.phase === 'question') {
            const left = Timer.left();
            const t = document.getElementById('timer');
            t.textContent = left;
            t.classList.toggle('pulse-red', left <= 5);
        }
    }, 200);

    async function act(url, body = {}) {
        try {
            const state = await api(url, body);
            current = state;
            if (state.phase === 'question') Timer.set(state.remaining, state.question.time_limit);
            render(state); renderTeams(state); renderAnswers(state);
            poller.refresh();
        } catch (e) { alert(e.message); }
    }

    function resetGame() {
        if (confirm('Xóa hết câu trả lời và điểm, quay về phòng chờ?')) act('/host/reset');
    }

    // Phím tắt
    document.addEventListener('keydown', (e) => {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
        if (e.key === 'ArrowRight' || e.key === ' ') { e.preventDefault(); act('/host/next'); }
        if (e.key === 'ArrowLeft') { e.preventDefault(); act('/host/prev'); }
    });

    function render(s) {
        // Menu nhảy tới bước bất kỳ
        const sel = document.getElementById('stepSelect');
        sel.innerHTML = s.steps.map((label, i) =>
            `<option value="${i}" ${i === s.step_index ? 'selected' : ''}>${esc(label)}</option>`).join('');

        // Nút "Tiếp" ghi rõ bước tiếp theo là gì
        const next = s.steps[s.step_index + 1];
        document.getElementById('nextLabel').textContent = next ? 'Tiếp: ' + next.trim() + ' ▶' : 'Hết';

        const el = document.getElementById('current');
        let html = `<div class="text-sm text-slate-500 mb-1">Bước ${s.step_index + 1}/${s.step_count} · <b>${PHASE_LABEL[s.phase]}</b></div>`;

        if (s.round) html += `<div class="font-bold text-blue-700">${esc(s.round.title)}</div>`;

        if (s.question) {
            const q = s.question;
            html += `
                <div class="text-xs text-slate-500 mt-2">Câu ${q.number}/${q.total} · ${esc(q.type_label)} · ${q.points} điểm · ${q.time_limit}s</div>
                <div class="text-xl font-semibold my-2">${nl2br(q.content)}</div>
                ${q.image ? `<img src="${q.image}" class="max-h-40 rounded-lg border my-2">` : ''}
                ${q.type === 'choice' ? `<ol class="list-[upper-alpha] list-inside text-slate-600">${q.options.map(o => `<li>${esc(o)}</li>`).join('')}</ol>` : ''}
                <div class="mt-3 bg-green-50 border border-green-200 rounded-lg p-3">
                    <div class="text-xs text-green-700 font-semibold">ĐÁP ÁN (chỉ MC thấy)</div>
                    <div class="font-bold text-green-900">${nl2br(s.host.answer)}</div>
                    ${s.host.explanation ? `<div class="text-sm text-slate-600 mt-1">${nl2br(s.host.explanation)}</div>` : ''}
                </div>`;
        } else if (s.phase === 'round_intro' && s.round?.description) {
            html += `<div class="text-slate-600 mt-2">${nl2br(s.round.description)}</div>`;
        } else if (s.phase === 'lobby') {
            html += `<div class="text-slate-600 mt-2">Mời các đội quét mã QR trên màn chiếu và chọn đội. Bấm <b>Tiếp</b> để bắt đầu.</div>`;
        }

        el.innerHTML = html;
    }

    function renderAnswers(s) {
        const el = document.getElementById('answers');
        if (!s.question || !s.host) { el.classList.add('hidden'); return; }
        el.classList.remove('hidden');

        // Chỉ vẽ lại khi có thay đổi, và không vẽ khi MC đang gõ điểm
        const key = JSON.stringify([s.question.id, s.host.answers]);
        if (key === el.dataset.key) return;
        if (el.contains(document.activeElement) && document.activeElement.tagName === 'INPUT') return;
        el.dataset.key = key;

        const q = s.question;
        const isEssay = q.type === 'essay';
        const answered = s.host.answers.filter(a => a.content !== null).length;

        el.innerHTML = `
            <div class="flex justify-between items-center mb-3">
                <h2 class="font-bold text-lg">📝 Câu trả lời của các đội</h2>
                <span class="text-sm text-slate-500">${answered}/${s.host.answers.length} đội đã trả lời</span>
            </div>
            ${isEssay ? '<p class="text-sm text-amber-700 bg-amber-50 rounded-lg p-2 mb-3">Câu tự luận: bấm số điểm để chấm cho từng đội.</p>' : ''}
            <div class="divide-y">
            ${s.host.answers.map(a => {
                let grade = '';
                if (a.answer_id) {
                    // Nút chấm nhanh 0..điểm tối đa
                    const btns = [];
                    for (let p = 0; p <= Math.min(q.points, 10); p++) {
                        const active = a.points === p;
                        btns.push(`<button onclick="act('/host/grade', {answer_id:${a.answer_id}, points:${p}})"
                            class="w-9 h-9 rounded-lg font-bold ${active ? 'bg-blue-600 text-white' : 'bg-slate-100 hover:bg-slate-200'}">${p}</button>`);
                    }
                    grade = `<div class="flex flex-wrap gap-1 items-center">${btns.join('')}
                        <input type="number" placeholder="khác" class="w-16 border rounded-lg px-2 h-9 text-sm"
                            onkeydown="if(event.key==='Enter'){act('/host/grade',{answer_id:${a.answer_id}, points:parseInt(this.value)||0}); this.blur();}">
                    </div>`;
                }
                const status = a.content === null ? '<span class="text-slate-400 italic">Chưa trả lời</span>'
                    : `<span class="${a.points === null ? '' : a.points > 0 ? 'text-green-700' : 'text-red-600'}">${nl2br(a.content)}</span>`;
                const pointText = a.points === null
                    ? (a.answer_id ? '<span class="text-amber-600 text-sm font-semibold">Chưa chấm</span>' : '')
                    : `<span class="font-bold ${a.points > 0 ? 'text-green-700' : 'text-red-600'}">${a.points} điểm</span>`;

                return `<div class="py-3">
                    <div class="flex justify-between items-start gap-3">
                        <div class="flex-1">
                            <div class="font-bold" style="color:${esc(a.color)}">${esc(a.team_name)}</div>
                            <div class="mt-1">${status}</div>
                        </div>
                        <div class="text-right">${pointText}</div>
                    </div>
                    ${grade ? `<div class="mt-2">${grade}</div>` : ''}
                </div>`;
            }).join('')}
            </div>`;
    }

    function renderTeams(s) {
        const el = document.getElementById('teams');
        if (!s.teams.length) {
            el.innerHTML = '<p class="text-slate-500 text-sm">Chưa có đội. <a class="text-blue-600 underline" href="/admin">Tạo đội</a></p>';
            return;
        }
        el.innerHTML = [...s.teams].sort((a, b) => b.score - a.score).map(t => `
            <div class="flex items-center gap-2 border-l-4 pl-3 py-1" style="border-color:${esc(t.color)}">
                <div class="flex-1 font-semibold">${esc(t.name)}</div>
                <div class="text-2xl font-black tabular-nums w-12 text-right">${t.score}</div>
                <button onclick="act('/host/adjust', {team_id:${t.id}, delta:-1})" class="w-8 h-8 rounded-lg bg-red-100 text-red-700 font-bold">−</button>
                <button onclick="act('/host/adjust', {team_id:${t.id}, delta:1})" class="w-8 h-8 rounded-lg bg-green-100 text-green-700 font-bold">+</button>
            </div>`).join('');
    }
</script>
@endpush
