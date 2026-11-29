<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'An Toàn Giao Thông')</title>
    {{-- Tailwind chạy offline (đã tải về public/vendor) --}}
    <script src="{{ asset('vendor/tailwind.js') }}"></script>
    <style>
        body { font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
        [x-cloak] { display: none !important; }
        .fade-in { animation: fadeIn .4s ease-out both; }
        .pop-in { animation: popIn .45s cubic-bezier(.2, 1.4, .4, 1) both; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }
        @keyframes popIn { from { opacity: 0; transform: scale(.6); } to { opacity: 1; transform: scale(1); } }
        .pulse-red { animation: pulseRed 1s infinite; }
        @keyframes pulseRed { 0%, 100% { color: #ef4444; } 50% { color: #fca5a5; } }
    </style>
    @stack('head')
</head>
<body class="@yield('body_class', 'bg-slate-100 text-slate-800')">
    @yield('content')

    <script>
        // ===== Hàm dùng chung =====

        // Gọi server (POST/GET) và nhận JSON
        async function api(url, body = null) {
            const res = await fetch(url, {
                method: body ? 'POST' : 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: body ? JSON.stringify(body) : null,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || 'Lỗi kết nối');
            return data;
        }

        // Chống chèn mã HTML khi hiển thị chữ người dùng nhập
        function esc(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        }

        // Xuống dòng -> <br>
        function nl2br(text) {
            return esc(text).replace(/\n/g, '<br>');
        }

        const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F'];
        const OPTION_COLORS = ['bg-red-500', 'bg-blue-500', 'bg-amber-500', 'bg-green-600', 'bg-purple-500', 'bg-pink-500'];

        /**
         * Hỏi server trạng thái game mỗi giây.
         * onState(state, changed): changed = true nếu trạng thái thay đổi (cần vẽ lại).
         */
        function startPolling(url, onState, interval = 1000) {
            let lastKey = null;
            let reloadToken = null;
            async function tick() {
                try {
                    const state = await api(url);

                    // MC bấm "Tải lại mọi màn hình" -> mã đổi -> tải lại trang
                    if (state.reload !== null && state.reload !== undefined) {
                        if (reloadToken === null) reloadToken = state.reload;
                        else if (reloadToken !== state.reload) { location.reload(); return; }
                    }

                    const key = state.version + '|' + state.phase + '|' + (state.question?.id ?? '');
                    onState(state, key !== lastKey);
                    lastKey = key;
                    document.getElementById('offline')?.classList.add('hidden');
                } catch (e) {
                    document.getElementById('offline')?.classList.remove('hidden');
                }
                setTimeout(tick, interval);
            }
            tick();
            return { refresh: () => { lastKey = null; } };
        }

        /** Đồng hồ đếm ngược chạy mượt phía trình duyệt. */
        const Timer = {
            deadline: 0,
            total: 0,
            set(remaining, total) {
                // Chỉ chỉnh lại nếu lệch hơn 1 giây để số không bị nhảy
                const newDeadline = Date.now() + remaining * 1000;
                if (Math.abs(newDeadline - this.deadline) > 1200) this.deadline = newDeadline;
                this.total = total;
            },
            left() { return Math.max(0, Math.ceil((this.deadline - Date.now()) / 1000)); },
            // Tỉ lệ thời gian còn lại 0..1 (có thể >1 khi MC cộng thêm giờ -> giới hạn ở 1)
            fraction() { return this.total ? Math.min(1, Math.max(0, (this.deadline - Date.now()) / 1000 / this.total)) : 0; },
        };
    </script>
    @stack('scripts')
</body>
</html>
