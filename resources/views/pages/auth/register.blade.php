@extends('layouts.app')

@section('title', 'Đăng Ký Tài Khoản Mới — HoaNgữ')
@section('meta_description', 'Tạo tài khoản học tiếng Trung miễn phí trên HoaNgữ để lưu từ vựng, theo dõi tiến độ HSK và bài tập.')

@section('content')
<div class="container auth-layout" style="padding: 4rem 1.25rem; display: flex; align-items: center; justify-content: center; min-height: 70vh;">
  <div class="card" style="width: 100%; max-width: 480px; padding: clamp(1.25rem, 3vw, 2.5rem); box-shadow: var(--shadow-xl);">
    <div style="text-align: center; margin-bottom: 2rem;">
      <div class="brand-mark" style="margin: 0 auto 0.75rem;">华</div>
      <h1 style="font-size: 1.6rem; margin-bottom: 0.35rem;">Tạo tài khoản HoaNgữ</h1>
      <p class="text-secondary" style="font-size: 0.9rem;">Bắt đầu học tiếng Trung bài bản và lưu trữ từ vựng của riêng bạn</p>
    </div>

    <form action="{{ url('/register') }}" method="POST" id="register-form">
      @csrf
      @if ($errors->any())
        <div role="alert" style="color:var(--color-danger); margin-bottom:20px;">
          @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
      @endif

      <div style="margin-bottom: 1.25rem;">
        <label for="reg-name" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.4rem; color: var(--text-primary);">
          Họ và tên
        </label>
        <input
          type="text"
          id="reg-name"
          name="name" value="{{ old('name') }}" autocomplete="name" maxlength="100"
          required
          placeholder="Nguyễn Văn A"
          style="width: 100%; padding: 0.7rem 0.9rem; border: 1px solid var(--border-default); border-radius: var(--radius-md); background: var(--bg-surface); font-size: 0.95rem;"
        >
      </div>

      <div style="margin-bottom: 1.25rem;">
        <label for="reg-email" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.4rem; color: var(--text-primary);">
          Địa chỉ Email
        </label>
        <input
          type="email"
          id="reg-email"
          name="email" value="{{ old('email') }}" autocomplete="email" maxlength="255"
          required
          placeholder="ban@example.com"
          style="width: 100%; padding: 0.7rem 0.9rem; border: 1px solid var(--border-default); border-radius: var(--radius-md); background: var(--bg-surface); font-size: 0.95rem;"
        >
      </div>

      <div style="margin-bottom: 1.25rem;">
        <label for="reg-password" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.4rem; color: var(--text-primary);">
          Mật khẩu
        </label>
        <input
          type="password"
          id="reg-password"
          name="password" maxlength="255" autocomplete="new-password"
          required
          placeholder="Tối thiểu 8 ký tự"
          style="width: 100%; padding: 0.7rem 0.9rem; border: 1px solid var(--border-default); border-radius: var(--radius-md); background: var(--bg-surface); font-size: 0.95rem;"
        >
      </div>

      <div style="margin-bottom: 1.5rem;">
        <label for="reg-password-confirm" style="display: block; font-size: 0.875rem; font-weight: 600; margin-bottom: 0.4rem; color: var(--text-primary);">
          Xác nhận mật khẩu
        </label>
        <input
          type="password"
          id="reg-password-confirm"
          name="password_confirmation"
          required
          placeholder="Nhập lại mật khẩu"
          style="width: 100%; padding: 0.7rem 0.9rem; border: 1px solid var(--border-default); border-radius: var(--radius-md); background: var(--bg-surface); font-size: 0.95rem;"
        >
      </div>

      <div style="display: flex; align-items: flex-start; gap: 0.5rem; margin-bottom: 1.5rem;">
        <input type="checkbox" id="terms-agree" name="terms" value="1" required style="margin-top: 0.25rem; cursor: pointer;">
        <label for="terms-agree" style="font-size: 0.85rem; color: var(--text-secondary); cursor: pointer;">
          Tôi đồng ý với <a href="#">Điều khoản sử dụng</a> và <a href="#">Chính sách bảo mật</a> của HoaNgữ.
        </label>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-bottom: 1.5rem;">
        Đăng ký tài khoản
      </button>

      <div style="text-align: center; font-size: 0.9rem; color: var(--text-secondary);">
        Đã có tài khoản?
        <a href="{{ url('/login') }}" style="font-weight: 700;">Đăng nhập ngay</a>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('register-form');
  if (form) {
    form.addEventListener('submit', (e) => {
      const pwd = document.getElementById('reg-password').value;
      const pwdConf = document.getElementById('reg-password-confirm').value;
      if (pwd !== pwdConf) {
        e.preventDefault();
        window.HoaNguUI.showToast('Mật khẩu xác nhận không khớp', 'error');
      } else if (pwd.length < 8) {
        e.preventDefault();
        window.HoaNguUI.showToast('Mật khẩu phải có tối thiểu 8 ký tự', 'error');
      }
    });
  }
});
</script>
@endpush
