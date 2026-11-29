@extends('layout')

@section('title', 'Màn hình trình chiếu')
@section('body_class', 'bg-slate-900 text-white overflow-x-hidden')

@push('head')
<style>
    .road-bg {
        background:
            radial-gradient(ellipse at top, rgba(250, 204, 21, .12), transparent 60%),
            linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
    }
    .stripe {
        background: repeating-linear-gradient(90deg, #facc15 0 40px, transparent 40px 80px);
        height: 6px;
    }
    .confetti { position: fixed; top: -40px; font-size: 32px; animation: fall linear forwards; pointer-events: none; }
    @keyframes fall { to { transform: translateY(110vh) rotate(720deg); } }
</style>
@endpush

@section('content')
<div class="road-bg h-screen flex flex-col">
    <div class="stripe"></div>

    {{-- Thanh trên: tên vòng + câu số mấy + đồng hồ --}}
    <header id="topbar" class="flex items-center justify-between px-10 py-4 hidden">
        <div>
            <div id="roundTitle" class="text-2xl font-bold text-yellow-400"></div>
            <div id="questionMeta" class="text-slate-400 text-lg"></div>
        </div>
        <div id="timerBox" class="flex items-center gap-4">
            <div class="w-64 h-4 bg-slate-700 rounded-full overflow-hidden">
                <div id="timerBar" class="h-full bg-yellow-400 transition-[width] duration-200"></div>
            </div>
            <div id="timer" class="text-6xl font-black tabular-nums w-28 text-right"></div>
        </div>
    </header>

    {{-- Nội dung chính --}}
    <main id="main" class="flex-1 min-h-0 overflow-y-auto flex flex-col px-10 pb-4"></main>

    {{-- Thanh dưới: các đội --}}
    <footer id="teamsBar" class="flex justify-center gap-4 px-10 pb-6"></footer>

    <div id="offline" class="hidden fixed bottom-4 right-4 bg-red-600 px-4 py-2 rounded-lg">⚠ Mất kết nối server</div>

    {{-- Nút tải lại: mờ ở góc, rê chuột vào mới rõ (để không vướng khi trình chiếu) --}}
    <button onclick="location.reload()" title="Tải lại màn chiếu"
        class="fixed top-3 right-3 opacity-20 hover:opacity-100 bg-slate-700 rounded-lg px-3 py-1 text-sm transition">⟳ Tải lại</button>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/qrcode.min.js') }}"></script>
<script>
    const PLAY_URL = @json($playUrl);
    const main = document.getElementById('main');
    let current = null;

    startPolling('/screen/state', (state, changed) => {
        current = state;
        if (state.phase === 'question') Timer.set(state.remaining, state.question.time_limit);
        if (changed) render(state);
        renderTeams(state);
    });

    // Cập nhật đồng hồ + độ mờ ảnh 10 lần/giây
    setInterval(() => {
        if (!current || current.phase !== 'question') return;
        const left = Timer.left();
        const t = document.getElementById('timer');
        t.textContent = left;
        t.classList.toggle('pulse-red', left <= 5);
        document.getElementById('timerBar').style.width = (Timer.fraction() * 100) + '%';

        const img = document.getElementById('qImage');
        if (img && current.question.blur_reveal) {
            img.style.filter = `blur(${Math.round(Timer.fraction() * 40)}px)`;
        }
    }, 100);

    /**
     * Tự thu nhỏ chữ cho vừa màn hình (nội dung dài: ảnh + 4 đáp án + giải thích).
     * Mọi cỡ chữ/khoảng cách tính theo "rem", nên giảm cỡ chữ gốc là cả trang nhỏ lại.
     * Nếu nhỏ hết mức vẫn chưa vừa thì vùng giữa có thanh cuộn.
     */
    function fitToScreen() {
        const root = document.documentElement;
        let size = 16;
        root.style.fontSize = size + 'px';
        const shrink = () => {
            while (main.scrollHeight > main.clientHeight + 2 && size > 10) {
                size -= 0.5;
                root.style.fontSize = size + 'px';
            }
        };
        // Chờ trình duyệt vẽ xong rồi mới đo (đo thêm lần nữa sau 0.3s cho chắc)
        requestAnimationFrame(shrink);
        setTimeout(shrink, 300);
        // Ảnh tải xong mới biết kích thước thật -> đo lại
        main.querySelectorAll('img').forEach(img => {
            if (!img.complete) img.addEventListener('load', fitToScreen, { once: true });
        });
    }
    window.addEventListener('resize', () => fitToScreen());

    // ===== Vẽ màn hình theo từng giai đoạn =====
    function render(s) {
        const topbar = document.getElementById('topbar');
        topbar.classList.toggle('hidden', !['question', 'reveal'].includes(s.phase));
        document.getElementById('timerBox').classList.toggle('invisible', s.phase !== 'question');

        if (s.question) {
            document.getElementById('roundTitle').textContent = s.round?.title ?? '';
            document.getElementById('questionMeta').textContent =
                `Câu ${s.question.number}/${s.question.total} · ${s.question.points} điểm · ${s.question.type_label}`;
        }

        const views = { lobby, round_intro: roundIntro, question, reveal: question, scoreboard, end };
        main.innerHTML = '';
        (views[s.phase] || lobby)(s);
        fitToScreen();
    }

    function lobby(s) {
        main.innerHTML = `
            <div class="flex-1 flex items-center justify-center gap-20 fade-in">
                <div class="max-w-2xl">
                    <div class="text-8xl mb-6">🚦🚗🛵</div>
                    <h1 class="text-7xl font-black leading-tight">AN TOÀN<br><span class="text-yellow-400">GIAO THÔNG</span></h1>
                    <p class="text-2xl text-slate-300 mt-6">Quét mã QR để vào chơi, sau đó chọn đội của bạn.</p>
                </div>
                <div class="bg-white p-6 rounded-3xl text-center">
                    <div id="qr"></div>
                    <div class="text-slate-800 font-mono text-xl mt-4">${esc(PLAY_URL)}</div>
                </div>
            </div>`;
        new QRCode(document.getElementById('qr'), { text: PLAY_URL, width: 320, height: 320 });
    }

    function roundIntro(s) {
        main.innerHTML = `
            <div class="flex-1 flex flex-col items-center justify-center text-center pop-in">
                <div class="text-3xl text-slate-400 mb-4 tracking-widest">CHUẨN BỊ</div>
                <h1 class="text-8xl font-black text-yellow-400 mb-8">${esc(s.round.title)}</h1>
                <p class="text-3xl text-slate-200 max-w-5xl leading-relaxed">${nl2br(s.round.description)}</p>
            </div>`;
    }

    function question(s) {
        const q = s.question;
        const isReveal = s.phase === 'reveal';
        const r = s.reveal;

        let body = '';

        if (q.type === 'choice') {
            body = `<div class="grid grid-cols-2 gap-5">` + q.options.map((opt, i) => {
                const correct = isReveal && LETTERS[i] === (r.answer_raw || '').toUpperCase();
                const dim = isReveal && !correct ? 'opacity-30' : '';
                const ring = correct ? 'ring-8 ring-white scale-105' : '';
                return `<div class="${OPTION_COLORS[i]} ${dim} ${ring} transition rounded-2xl px-6 py-5 text-3xl font-semibold flex items-center gap-4">
                            <span class="bg-white/25 rounded-xl w-14 h-14 flex items-center justify-center font-black shrink-0">${LETTERS[i]}</span>
                            <span>${esc(opt)}</span>
                            ${correct ? '<span class="ml-auto text-5xl">✔</span>' : ''}
                        </div>`;
            }).join('') + `</div>`;
        }

        if (q.type === 'truefalse') {
            const ans = r?.answer_raw;
            const card = (val, label, color) => {
                const dim = isReveal && ans !== val ? 'opacity-25' : '';
                const ring = isReveal && ans === val ? 'ring-8 ring-white scale-105' : '';
                return `<div class="${color} ${dim} ${ring} transition rounded-3xl py-10 text-6xl font-black text-center">${label}</div>`;
            };
            body = `<div class="grid grid-cols-2 gap-8 max-w-4xl mx-auto w-full">
                        ${card('true', '✅ ĐÚNG', 'bg-green-600')}${card('false', '❌ SAI', 'bg-red-600')}
                    </div>`;
        }

        if (q.type === 'order') {
            if (isReveal) {
                // Hiện thứ tự đúng, từng mục xuất hiện lần lượt
                const parts = r.answer.split('  →  ');
                body = `<div class="flex flex-wrap items-center justify-center gap-4">` + parts.map((p, i) => `
                    <div class="pop-in flex items-center gap-4" style="animation-delay:${i * 0.6}s">
                        <div class="bg-green-600 rounded-2xl px-6 py-4 text-3xl font-bold flex items-center gap-3">
                            <span class="bg-white text-green-700 rounded-full w-12 h-12 flex items-center justify-center font-black">${i + 1}</span>${esc(p)}
                        </div>
                        ${i < parts.length - 1 ? '<span class="text-5xl text-yellow-400">➜</span>' : ''}
                    </div>`).join('') + `</div>`;
            } else {
                body = `<div class="flex flex-wrap justify-center gap-4">` + q.options.map((opt, i) => `
                    <div class="bg-slate-700 rounded-2xl px-6 py-4 text-3xl font-semibold">
                        <span class="text-yellow-400 font-black mr-2">${LETTERS[i]}.</span>${esc(opt)}
                    </div>`).join('') + `</div>
                    <p class="text-center text-2xl text-slate-400 mt-6">Sắp xếp theo đúng thứ tự trên điện thoại</p>`;
            }
        }

        if (q.type === 'essay' && !isReveal) {
            body = `<div class="text-center text-3xl text-slate-300">✍️ Các đội nhập câu trả lời trên điện thoại</div>`;
        }

        // Đáp án + giải thích khi công bố
        let revealBox = '';
        if (isReveal) {
            revealBox = `
                <div class="fade-in mt-6 bg-white/10 border-l-8 border-yellow-400 rounded-2xl p-6" style="animation-delay:.3s">
                    ${q.type === 'essay' && r.answer ? `<div class="text-3xl font-bold text-yellow-300 mb-2">💡 ${nl2br(r.answer)}</div>` : ''}
                    ${q.type === 'choice' || q.type === 'truefalse' ? `<div class="text-3xl font-bold text-yellow-300 mb-2">Đáp án: ${esc(r.answer)}</div>` : ''}
                    ${r.explanation ? `<div class="text-2xl text-slate-200 leading-relaxed">${nl2br(r.explanation)}</div>` : ''}
                </div>`;
        }

        const image = q.image ? `
            <div class="flex justify-center mb-6">
                <img id="qImage" src="${q.image}" class="${isReveal ? "max-h-[24vh]" : "max-h-[42vh]"} rounded-2xl shadow-2xl bg-white object-contain"
                     style="${q.blur_reveal && !isReveal ? 'filter:blur(40px)' : ''}; transition: filter .15s linear">
            </div>` : '';

        main.innerHTML = `
            <div class="my-auto py-2 flex flex-col fade-in max-w-7xl w-full mx-auto">
                <h2 class="text-5xl font-bold text-center leading-snug mb-8">${nl2br(q.content)}</h2>
                ${image}
                ${body}
                ${revealBox}
            </div>`;
    }

    function scoreboard(s) {
        const teams = [...s.teams].sort((a, b) => b.score - a.score);
        const max = Math.max(1, ...teams.map(t => t.score));
        main.innerHTML = `
            <div class="flex-1 flex flex-col justify-center max-w-5xl w-full mx-auto">
                <h1 class="text-6xl font-black text-center text-yellow-400 mb-12 pop-in">🏆 BẢNG ĐIỂM</h1>
                <div class="space-y-6">
                ${teams.map((t, i) => `
                    <div class="flex items-center gap-6 fade-in" style="animation-delay:${i * 0.15}s">
                        <div class="text-4xl font-black w-14 text-right">${['🥇', '🥈', '🥉'][i] ?? (i + 1)}</div>
                        <div class="text-3xl font-bold w-56 truncate">${esc(t.name)}</div>
                        <div class="flex-1 bg-slate-700/60 rounded-full h-14 overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-1000" style="width:0%; background:${esc(t.color)}" data-w="${Math.max(4, t.score / max * 100)}"></div>
                        </div>
                        <div class="text-5xl font-black w-24 text-right tabular-nums">${t.score}</div>
                    </div>`).join('')}
                </div>
            </div>`;
        // Thanh điểm chạy dần lên
        setTimeout(() => main.querySelectorAll('[data-w]').forEach(el => el.style.width = el.dataset.w + '%'), 100);
    }

    function end(s) {
        const teams = [...s.teams].sort((a, b) => b.score - a.score);
        const winner = teams[0];
        main.innerHTML = `
            <div class="flex-1 flex flex-col items-center justify-center text-center">
                <div class="text-9xl mb-6 pop-in">🏆</div>
                <div class="text-3xl text-slate-300 mb-2">ĐỘI CHIẾN THẮNG</div>
                <h1 class="text-8xl font-black mb-4 pop-in" style="color:${esc(winner?.color)}">${esc(winner?.name ?? '')}</h1>
                <div class="text-5xl font-bold text-yellow-400 mb-12">${winner?.score ?? 0} điểm</div>
                <div class="flex gap-10 text-2xl text-slate-300">
                    ${teams.slice(1).map((t, i) => `<div>${i + 2}. ${esc(t.name)} — <b>${t.score}</b></div>`).join('')}
                </div>
                <p class="mt-16 text-3xl">Cảm ơn mọi người! Hãy luôn tham gia giao thông an toàn 🚦</p>
            </div>`;
        // Pháo giấy
        for (let i = 0; i < 60; i++) {
            const c = document.createElement('div');
            c.className = 'confetti';
            c.textContent = ['🎉', '🎊', '⭐', '🚗', '🛵', '🚦'][i % 6];
            c.style.left = Math.random() * 100 + 'vw';
            c.style.animationDuration = (3 + Math.random() * 4) + 's';
            c.style.animationDelay = Math.random() * 3 + 's';
            document.body.appendChild(c);
            setTimeout(() => c.remove(), 11000);
        }
    }

    // Thanh dưới: tên đội, điểm, và đã trả lời hay chưa
    function renderTeams(s) {
        const bar = document.getElementById('teamsBar');
        if (['scoreboard', 'end'].includes(s.phase) || s.teams.length === 0) { bar.innerHTML = ''; return; }

        bar.innerHTML = s.teams.map(t => {
            let badge = '';
            if (s.phase === 'question') {
                badge = t.answered ? '<span class="text-green-400">✔ Đã trả lời</span>' : '<span class="text-slate-400">…</span>';
            }
            if (s.phase === 'reveal') {
                const res = s.reveal.results.find(r => r.team_id === t.id);
                if (!res.answered) badge = '<span class="text-slate-400">Không trả lời</span>';
                else if (res.points === null) badge = '<span class="text-yellow-300">⏳ Chờ chấm</span>';
                else if (res.points > 0) badge = `<span class="text-green-400 font-bold">+${res.points}</span>`;
                else badge = '<span class="text-red-400">✘ 0</span>';
            }
            return `<div class="bg-slate-800/80 rounded-xl px-5 py-3 min-w-44 border-t-4" style="border-color:${esc(t.color)}">
                        <div class="flex justify-between gap-4 text-xl font-bold"><span>${esc(t.name)}</span><span class="tabular-nums">${t.score}</span></div>
                        <div class="text-base h-6">${badge}</div>
                    </div>`;
        }).join('');
    }
</script>
@endpush
