@extends('layout')

@section('title', 'Đăng nhập MC')

@section('content')
<div class="min-h-screen flex items-center justify-center p-4">
    <form method="POST" action="/login" class="bg-white rounded-2xl shadow p-8 w-full max-w-sm">
        @csrf
        <div class="text-5xl text-center mb-3">🎤</div>
        <h1 class="text-2xl font-bold text-center mb-6">Đăng nhập MC</h1>
        @if (session('error'))
            <div class="bg-red-50 text-red-700 rounded-lg p-2 mb-4 text-center">{{ session('error') }}</div>
        @endif
        <input type="password" name="password" autofocus placeholder="Mật khẩu"
            class="w-full border rounded-lg px-4 py-3 mb-4">
        <button class="w-full bg-blue-600 text-white rounded-lg py-3 font-bold">Vào trang điều khiển</button>
        <p class="text-xs text-slate-400 mt-4 text-center">Mật khẩu đặt trong file <code>.env</code> (HOST_PASSWORD)</p>
    </form>
</div>
@endsection
