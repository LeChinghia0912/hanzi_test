<footer class="site-footer">
  <div class="footer-grid">
    <div class="footer-brand-column">
      <a href="{{ url('/') }}" class="footer-brand">Hanzii</a>
      <p class="footer-tagline">Từ điển Trung Việt</p>
      <div class="footer-data-badges" aria-label="Thông tin dữ liệu">
        <span class="footer-data-badge">✓ Từ điển Trung Việt</span>
        <span class="footer-source-badge">WIKTIONARY</span>
      </div>
    </div>

    <div>
      <h2 class="footer-heading">Thông tin</h2>
      <ul class="footer-links">
        @foreach (['Giới thiệu', 'Chính sách', 'Điều khoản', 'Trợ giúp'] as $label)
          <li><button type="button" data-unavailable="{{ $label }}">{{ $label }}</button></li>
        @endforeach
      </ul>
    </div>

    <div>
      <h2 class="footer-heading">Chính sách giao dịch</h2>
      <ul class="footer-links">
        @foreach (['Hướng dẫn mua hàng trực tuyến', 'Chính sách thanh toán', 'Chính sách kiểm hàng', 'Chính sách bảo mật thông tin cá nhân', 'Chính sách vận chuyển, giao nhận', 'Quy trình tiếp nhận và khiếu nại', 'Chính sách đổi trả, hoàn tiền'] as $label)
          <li><button type="button" data-unavailable="{{ $label }}">{{ $label }}</button></li>
        @endforeach
      </ul>
    </div>

    <div>
      <h2 class="footer-heading">Liên hệ</h2>
      <ul class="footer-links">
        <li><a href="mailto:support@hoangu.local">support@hoangu.local</a></li>
        <li><button type="button" data-unavailable="Liên hệ hỗ trợ">Liên hệ hỗ trợ</button></li>
      </ul>
      <div class="footer-socials" aria-label="Mạng xã hội">
        <button type="button" class="footer-social footer-facebook" aria-label="Facebook" data-unavailable="Facebook">f</button>
        <button type="button" class="footer-social footer-instagram" aria-label="Instagram" data-unavailable="Instagram"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="18" cy="6" r="1" fill="currentColor" stroke="none"/></svg></button>
        <button type="button" class="footer-social footer-tiktok" aria-label="TikTok" data-unavailable="TikTok">♪</button>
        <button type="button" class="footer-social footer-zalo" aria-label="Zalo" data-unavailable="Zalo">Zalo</button>
      </div>
      <h2 class="footer-heading footer-apps-heading">Công cụ học tập</h2>
      <div class="footer-apps">
        <a href="{{ url('/dictionary') }}" class="footer-app footer-app-blue" aria-label="Từ điển" title="Từ điển">字</a>
        <a href="{{ url('/hsk') }}" class="footer-app footer-app-slate" aria-label="Học HSK" title="Học HSK">HSK</a>
        <a href="{{ url('/flashcards') }}" class="footer-app footer-app-yellow" aria-label="Flashcards" title="Flashcards">卡</a>
        <a href="{{ url('/notebooks') }}" class="footer-app footer-app-orange" aria-label="Sổ tay" title="Sổ tay">书</a>
        @foreach ([1, 2, 3, 4] as $level)
          <a href="{{ url('/hsk/'.$level) }}" class="footer-app footer-app-level" aria-label="HSK {{ $level }}" title="HSK {{ $level }}"><small>HSK</small><strong>{{ $level }}</strong></a>
        @endforeach
      </div>
    </div>

    <div class="footer-downloads">
      <h2 class="footer-heading">Tải ngay</h2>
      <button type="button" class="footer-store" data-unavailable="Ứng dụng Google Play" aria-label="Tải ứng dụng trên Google Play — đang phát triển">
        <svg viewBox="0 0 32 36" aria-hidden="true"><path fill="#00d5ff" d="M2 2v32l16-16Z"/><path fill="#00ef79" d="m2 2 20 11-4 5Z"/><path fill="#ffce00" d="m22 13 8 5-8 5-4-5Z"/><path fill="#ff4567" d="m2 34 20-11-4-5Z"/></svg>
        <span><small>GET IT ON</small><strong>Google Play</strong></span>
      </button>
      <button type="button" class="footer-store" data-unavailable="Ứng dụng App Store" aria-label="Tải ứng dụng trên App Store — đang phát triển">
        <svg viewBox="0 0 32 36" fill="currentColor" aria-hidden="true"><path d="M21 1c0 4-3 7-6 7-1-3 2-7 6-7ZM26 25c-1 4-4 9-7 9-2 0-3-2-5-2s-3 2-5 2C5 34 1 25 1 18 1 11 7 7 12 10c2 1 3 1 5 0 4-2 8-1 11 2-7 4-6 10-2 13Z"/></svg>
        <span><small>Download on the</small><strong>App Store</strong></span>
      </button>
      <button type="button" class="footer-store" data-unavailable="Tiện ích Chrome" aria-label="Tiện ích Chrome — đang phát triển">
        <svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M12 5V3a4 4 0 0 1 8 0v2h7v8h2a4 4 0 0 1 0 8h-2v8h-8v-3a4 4 0 0 0-8 0v3H3v-8h3a4 4 0 0 0 0-8H3V5Z"/></svg>
        <span><small>Using extension</small><strong>Chrome</strong></span>
      </button>
    </div>
  </div>
  <div class="footer-bottom">© {{ date('Y') }} Hanzii Dict · All Rights Reserved · v1.0.0</div>
</footer>
