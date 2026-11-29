<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <!-- Col 1: Brand & About -->
      <div>
        <a href="{{ url('/') }}" class="brand-logo" style="margin-bottom: 1rem;">
          <div class="brand-mark">华</div>
          <div>
            <span style="letter-spacing: -0.02em;">Hoa<span style="color: var(--color-primary);">Ngữ</span></span>
            <span style="font-size: 0.65rem; display: block; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">HuaYu Learning</span>
          </div>
        </a>
        <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.25rem; line-height: 1.6;">
          Nền tảng tra cứu từ điển và học tiếng Trung trực tuyến hiện đại dành cho người Việt Nam. Cung cấp phiên âm, giải nghĩa chuẩn xác, ví dụ thực tế và công cụ ôn tập thông minh.
        </p>
        <div style="display: flex; gap: 0.5rem; color: var(--text-muted); font-size: 0.85rem;">
          <span class="badge badge-pos">v1.0.0</span>
          <span class="badge badge-pos">Wiktionary Data Source</span>
        </div>
      </div>

      <!-- Col 2: Học tập -->
      <div>
        <h4 class="footer-heading">Học tập & Luyện tập</h4>
        <ul class="footer-links">
          <li><a href="{{ url('/dictionary') }}">Từ điển Trung - Việt</a></li>
          <li><a href="{{ url('/hsk') }}">Lộ trình HSK 1 - HSK 6</a></li>
          <li><a href="{{ url('/flashcards') }}">Học từ vựng Flashcard</a></li>
          <li><a href="{{ url('/notebooks') }}">Sổ tay từ vựng của tôi</a></li>
          <li><a href="{{ url('/practice') }}">Bài tập trắc nghiệm</a></li>
        </ul>
      </div>

      <!-- Col 3: HSK Cấp độ -->
      <div>
        <h4 class="footer-heading">Các cấp độ HSK</h4>
        <ul class="footer-links">
          <li><a href="{{ url('/hsk/1') }}">HSK 1 — Cơ bản nhập môn (150 từ)</a></li>
          <li><a href="{{ url('/hsk/2') }}">HSK 2 — Giao tiếp sơ cấp (300 từ)</a></li>
          <li><a href="{{ url('/hsk/3') }}">HSK 3 — Giao tiếp thường nhật (600 từ)</a></li>
          <li><a href="{{ url('/hsk/4') }}">HSK 4 — Trung cấp thực hành (1200 từ)</a></li>
          <li><a href="{{ url('/hsk/5') }}">HSK 5 — Cao cấp tự tin (2500 từ)</a></li>
          <li><a href="{{ url('/hsk/6') }}">HSK 6 — Thành thạo chuyên sâu (5000 từ)</a></li>
        </ul>
      </div>

      <!-- Col 4: Hỗ trợ & Điều khoản -->
      <div>
        <h4 class="footer-heading">Thông tin & Trợ giúp</h4>
        <ul class="footer-links">
          <li><a href="#about">Về dự án HoaNgữ</a></li>
          <li><a href="#faq">Câu hỏi thường gặp</a></li>
          <li><a href="#privacy">Chính sách bảo mật</a></li>
          <li><a href="#terms">Điều khoản sử dụng</a></li>
          <li><a href="mailto:support@hoangu.local">Liên hệ góp ý</a></li>
        </ul>
      </div>
    </div>

    <!-- Bottom disclaimer & copyright -->
    <div class="footer-bottom">
      <div>
        © {{ date('Y') }} <strong>HoaNgữ</strong>. Nền tảng EdTech học tiếng Trung dành cho người Việt.
      </div>
      <div style="font-size: 0.8rem; color: var(--text-muted); max-width: 600px; text-align: right;">
        Dữ liệu từ điển được tra cứu qua REST API mở (dựa trên Wiktionary & các bộ từ điển cộng đồng). Không sao chép tài sản thương hiệu độc quyền của bên thứ ba.
      </div>
    </div>
  </div>
</footer>
