@extends('layouts.app')

@section('title', 'Đăng Nhập Tài Khoản ')
@section('meta_description', 'Đăng nhập vào  để truy cập sổ tay từ vựng, lưu tiến độ học HSK và kết quả bài tập.')

@section('content')
<div class="container auth-layout" style="padding: 4rem 1.25rem; display: flex; align-items: center; justify-content: center; min-height: 70vh;">
  <div class="card" style="width: 100%; max-width: 440px; padding: clamp(1.25rem, 3vw, 2.5rem); box-shadow: var(--shadow-xl);">
    <div style="text-align: center; margin-bottom: 2rem;">
      <div class="brand-mark" style="margin: 0 auto 0.75rem;"></div>
      <h1 style="font-size: 1.6rem; margin-bottom: 0.35rem;">Chào mừng trở lại!</h1>
      <p class="text-secondary" style="font-size: 0.9rem;">Đăng nhập để tiếp tục hành trình học tiếng Trung</p>
    </div>

    <form action="{{ url('/login') }}" method="POST" id="login-form">
      @csrf
      @if ($errors->any())
        <div role="alert" style="color:var(--color-danger); margin-bottom:20px;">
          @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
      @endif

      <div style="margin-bottom: 1.25rem;">
        <label for="login-email" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.4rem; color: var(--text-primary);">
          Địa chỉ Email
        </label>
        <input
          type="email"
          id="login-email"
          name="email" value="{{ old('email') }}" autocomplete="email" maxlength="255"
          required
          placeholder="ban@example.com"
          style="width: 100%; padding: 0.7rem 0.9rem; border: 1px solid var(--border-default); border-radius: var(--radius-md); background: var(--bg-surface); font-size: 0.95rem;"
        >
      </div>

      <div style="margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
          <label for="login-password" style="font-size: 0.875rem; font-weight: 600; color: var(--text-primary);">
            Mật khẩu
          </label>
          <a href="#" style="font-size: 0.8rem;" onclick="window.HoaNguDialog.notify('Tính năng khôi phục mật khẩu sẽ được hỗ trợ khi kết nối máy chủ gửi email.'); return false;">Quên mật khẩu?</a>
        </div>
        <div style="position: relative;">
          <input
            type="password"
            id="login-password"
            name="password" maxlength="255" autocomplete="current-password"
            required
            placeholder="••••••••"
            style="width: 100%; padding: 0.7rem 2.5rem 0.7rem 0.9rem; border: 1px solid var(--border-default); border-radius: var(--radius-md); background: var(--bg-surface); font-size: 0.95rem;"
          >
          <button
            type="button"
            id="btn-toggle-pwd"
            style="position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.85rem;"
          >
            👁️
          </button>
        </div>
      </div>

      <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
        <input type="checkbox" id="remember-me" name="remember" value="1" style="cursor: pointer;">
        <label for="remember-me" style="font-size: 0.85rem; color: var(--text-secondary); cursor: pointer;">Ghi nhớ đăng nhập</label>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-bottom: 1.5rem;">
        Đăng nhập
      </button>

      <div style="text-align: center; font-size: 0.9rem; color: var(--text-secondary);">
        Chưa có tài khoản?
        <a href="{{ url('/register') }}" style="font-weight: 700;">Đăng ký ngay</a>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const pwdInput = document.getElementById('login-password');
  const toggleBtn = document.getElementById('btn-toggle-pwd');
  if (toggleBtn && pwdInput) {
    toggleBtn.addEventListener('click', () => {
      const isPwd = pwdInput.type === 'password';
      pwdInput.type = isPwd ? 'text' : 'password';
    });
  }

  const form = document.getElementById('login-form');
  if (form) {
    form.addEventListener('submit', (e) => {
      // Frontend validation check
      const email = document.getElementById('login-email').value;
      const pwd = document.getElementById('login-password').value;
      if (!email || !pwd) {
        e.preventDefault();
        window.HoaNguUI.showToast('Vui lòng điền đầy đủ email và mật khẩu', 'error');
      }
    });
  }
});
</script>
@endpush
