@php
  $currentRoute = request()->path();
@endphp
<header class="site-header reference-header">
  <div class="container"><div class="header-inner">
    <a href="{{ url('/') }}" class="brand-logo reference-brand" aria-label="Hanzii Trang chủ">
      <svg width="42" height="44" viewBox="0 0 42 44" aria-hidden="true">
        <g fill="#292929"><circle cx="10" cy="10" r="8"/><circle cx="32" cy="10" r="8"/></g>
        <ellipse cx="21" cy="18" rx="17" ry="15" fill="white"/>
        <g fill="#292929"><ellipse cx="13" cy="18" rx="6" ry="8" transform="rotate(25 13 18)"/><ellipse cx="29" cy="18" rx="6" ry="8" transform="rotate(-25 29 18)"/></g>
        <g fill="white"><ellipse cx="14" cy="17" rx="2.4" ry="4"/><ellipse cx="28" cy="17" rx="2.4" ry="4"/></g>
        <g fill="#292929"><circle cx="14" cy="19" r="1.5"/><circle cx="28" cy="19" r="1.5"/><ellipse cx="21" cy="25" rx="3" ry="2"/></g>
        <rect x="1" y="27" width="40" height="16" rx="3" fill="#304574"/><path d="M21 28v14M25 30v10M29 30v10M33 30v10" stroke="white" stroke-width=".7"/><path d="M7 31h9M7 34h9M7 37h9" stroke="#8ca0c2" stroke-width=".8"/>
      </svg><span>Hanzii</span>
    </a>
    <nav aria-label="Điều hướng chính"><ul class="nav-links">
      <li><a href="{{ url('/') }}" class="nav-link {{ $currentRoute === '/' ? 'active' : '' }}"><svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 10 12 2l9 8v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><path d="M8 15h8" stroke="white" stroke-width="2"/></svg>Trang chủ</a></li>
      <li><button type="button" class="nav-link" data-unavailable="Dịch văn bản">Dịch</button></li>
      <li><a href="{{ url('/practice') }}" class="nav-link {{ $currentRoute === 'practice' ? 'active' : '' }}">Thi thử</a></li>
      <li><a href="{{ url('/hsk') }}" class="nav-link {{ str_starts_with($currentRoute, 'hsk') ? 'active' : '' }}">Học tập</a></li>
      <li><button type="button" class="nav-link" data-unavailable="Cộng đồng">Cộng đồng</button></li>
      <li><button type="button" class="nav-link upgrade-link" data-unavailable="Nâng cấp">Nâng cấp<span class="sale-tag">Sale</span></button></li>
    </ul></nav>
    <div class="header-actions">
      <div class="locale-settings"><span class="vietnam-flag" title="Tiếng Việt" aria-label="Ngôn ngữ Tiếng Việt">★</span><span class="settings-divider"></span><button type="button" class="settings-button" data-toggle-theme aria-label="Chuyển chế độ sáng tối" title="Chuyển chế độ sáng tối"><svg width="23" height="23" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m10 1 4 0 1 4 3-1 3 3-2 3 4 1v4l-4 1 2 3-3 3-3-2-1 4h-4l-1-4-3 2-3-3 2-3-4-1v-4l4-1-2-3 3-3 3 1z" transform="translate(1 0) scale(.9)"/><circle cx="12" cy="12" r="3.3" fill="var(--bg-surface-subtle)"/></svg></button></div>
      @auth
        @can('import-dictionary')<a href="{{ route('admin.vocabulary') }}" class="header-login">Quản trị</a>@endcan
        <a href="{{ url('/dashboard') }}" class="header-login" title="{{ auth()->user()->name }}">Tài khoản</a>
        <form method="POST" action="{{ url('/logout') }}">@csrf<button type="submit" class="header-register">Đăng xuất</button></form>
      @else
        <a href="{{ url('/login') }}" class="header-login">Đăng nhập</a>
        <a href="{{ url('/register') }}" class="header-register">Đăng ký</a>
      @endauth
      <button type="button" class="btn btn-ghost btn-icon mobile-menu-btn" id="btn-open-mobile-menu" aria-label="Mở menu">☰</button>
    </div>
  </div></div>
</header>
<!-- Mobile Navigation Drawer -->
<div class="mobile-drawer" id="mobile-drawer" aria-hidden="true">
  <div class="mobile-drawer-content">
    <div style="display: flex; align-items: center; justify-content: space-between;">
      <a href="{{ url('/') }}" class="brand-logo">
        <div class="brand-mark">华</div>
        <span>HoaNgữ</span>
      </a>
      <button type="button" class="btn btn-ghost btn-icon" id="btn-close-mobile-menu" aria-label="Đóng menu">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
      </button>
    </div>

    <nav style="display: flex; flex-direction: column; gap: 0.5rem; margin-top: 1rem;">
      <a href="{{ url('/') }}" class="mobile-nav-link {{ $currentRoute === '/' || $currentRoute === '' ? 'active' : '' }}">
        <span>🏠</span> <span>Trang chủ</span>
      </a>
      <a href="{{ url('/dictionary') }}" class="mobile-nav-link {{ str_starts_with($currentRoute, 'dictionary') ? 'active' : '' }}">
        <span>🔍</span> <span>Từ điển Trung - Việt</span>
      </a>
      <a href="{{ url('/hsk') }}" class="mobile-nav-link {{ str_starts_with($currentRoute, 'hsk') ? 'active' : '' }}">
        <span>📚</span> <span>Học từ vựng HSK (1-6)</span>
      </a>
      <a href="{{ url('/notebooks') }}" class="mobile-nav-link {{ str_starts_with($currentRoute, 'notebooks') ? 'active' : '' }}">
        <span>⭐</span> <span>Sổ tay từ đã lưu</span>
      </a>
      <a href="{{ url('/flashcards') }}" class="mobile-nav-link {{ str_starts_with($currentRoute, 'flashcards') ? 'active' : '' }}">
        <span>🎴</span> <span>Ôn tập Flashcard</span>
      </a>
      <a href="{{ url('/practice') }}" class="mobile-nav-link {{ str_starts_with($currentRoute, 'practice') ? 'active' : '' }}">
        <span>✏️</span> <span>Luyện tập & Trắc nghiệm</span>
      </a>
    </nav>

    <div style="margin-top: auto; padding-top: 1.5rem; border-top: 1px solid var(--border-subtle); display: flex; flex-direction: column; gap: 0.75rem;">
      @auth
        @can('import-dictionary')<a href="{{ route('admin.vocabulary') }}" class="btn btn-secondary">Quản trị từ vựng</a>@endcan
        <a href="{{ url('/dashboard') }}" class="btn btn-primary">Tài khoản & Tiến độ</a>
        <form method="POST" action="{{ url('/logout') }}">@csrf<button type="submit" class="btn btn-secondary">Đăng xuất</button></form>
      @else
        <a href="{{ url('/login') }}" class="btn btn-secondary">Đăng nhập</a>
        <a href="{{ url('/register') }}" class="btn btn-primary">Tạo tài khoản mới</a>
      @endauth
    </div>
  </div>
</div>
