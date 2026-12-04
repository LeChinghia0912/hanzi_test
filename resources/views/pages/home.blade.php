@extends('layouts.app')

@section('title', 'HoaNgữ — Tra Cứu Từ Điển & Học Tiếng Trung Cho Người Việt')

@section('content')
<section class="reference-search" aria-label="Tra cứu tiếng Trung">
  <h1 class="visually-hidden">Từ điển tiếng Trung</h1>
  <x-search-box placeholder="Nhập tiếng Trung" :reference="true" />
  <nav class="search-categories" aria-label="Loại tra cứu">
    <button type="button" class="active" aria-pressed="true">Từ vựng</button>
    @foreach(['Hán tự', 'Ví dụ', 'Ngữ pháp', 'Kết hợp từ'] as $category)
      <button type="button" aria-pressed="false" data-unavailable="Tra cứu {{ $category }}">{{ $category }}</button>
    @endforeach
  </nav>
</section>

<!-- 2. CORE STUDY MODULES (STUDY HUB) -->
<section style="padding: 4rem 0; background: var(--bg-surface-subtle);">
  <div class="container">
    <div style="text-align: center; max-width: 650px; margin: 0 auto 3rem;">
      <span class="badge badge-primary" style="margin-bottom: 0.75rem;">Hệ sinh thái học tập</span>
      <h2>Các tính năng cốt lõi cho người học</h2>
      <p class="text-secondary" style="margin-top: 0.5rem;">
        Được thiết kế tỉ mỉ nhằm tối ưu hóa khả năng ghi nhớ chữ Hán và ứng dụng giao tiếp thực tế.
      </p>
    </div>

    <div class="hub-grid">
      <!-- Feature 1: Dictionary -->
      <a href="{{ url('/dictionary') }}" class="hub-card">
        <div>
          <div class="hub-card-icon" style="background: var(--color-primary-light); color: var(--color-primary);">
            🔍
          </div>
          <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem;">Từ điển Trung - Việt</h3>
          <p class="text-secondary" style="font-size: 0.925rem; line-height: 1.6;">
            Tra cứu chữ Hán, phát âm Mandarin, phiên âm IPA quốc tế, từ loại, phân tích nghĩa chi tiết và các ví dụ câu thực tiễn.
          </p>
        </div>
        <div style="margin-top: 1.5rem; display: flex; align-items: center; gap: 0.5rem; font-weight: 700; color: var(--color-primary); font-size: 0.9rem;">
          <span>Tra từ ngay</span>
          <span>→</span>
        </div>
      </a>

      <!-- Feature 2: HSK Roadmap -->
      <a href="{{ url('/hsk') }}" class="hub-card">
        <div>
          <div class="hub-card-icon" style="background: #fef3c7; color: #b45309;">
            📚
          </div>
          <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem;">Lộ trình từ vựng HSK</h3>
          <p class="text-secondary" style="font-size: 0.925rem; line-height: 1.6;">
            Trọn bộ danh mục từ vựng chuẩn hóa từ HSK 1 đến HSK 6, phân loại khoa học theo từng cấp bậc độ khó và chủ đề.
          </p>
        </div>
        <div style="margin-top: 1.5rem; display: flex; align-items: center; gap: 0.5rem; font-weight: 700; color: #b45309; font-size: 0.9rem;">
          <span>Xem các cấp độ</span>
          <span>→</span>
        </div>
      </a>

      <!-- Feature 3: Flashcards -->
      <a href="{{ url('/flashcards') }}" class="hub-card">
        <div>
          <div class="hub-card-icon" style="background: #eef2ff; color: #4f46e5;">
            🎴
          </div>
          <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem;">Ôn tập Flashcard 3D</h3>
          <p class="text-secondary" style="font-size: 0.925rem; line-height: 1.6;">
            Chế độ lật thẻ 3 chiều mượt mà, hỗ trợ phím tắt bàn phím và phản xạ ghi nhớ mặt chữ Hán không cần nhìn phiên âm.
          </p>
        </div>
        <div style="margin-top: 1.5rem; display: flex; align-items: center; gap: 0.5rem; font-weight: 700; color: #4f46e5; font-size: 0.9rem;">
          <span>Luyện thẻ</span>
          <span>→</span>
        </div>
      </a>

      <!-- Feature 4: Notebooks -->
      <a href="{{ url('/notebooks') }}" class="hub-card">
        <div>
          <div class="hub-card-icon" style="background: #ecfdf5; color: #059669;">
            ⭐
          </div>
          <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem;">Sổ tay từ vựng</h3>
          <p class="text-secondary" style="font-size: 0.925rem; line-height: 1.6;">
            Lưu lại các từ vựng yêu thích hoặc các từ khó nhớ chỉ với 1 cú click để tạo bộ sưu tập ôn tập riêng của bạn.
          </p>
        </div>
        <div style="margin-top: 1.5rem; display: flex; align-items: center; gap: 0.5rem; font-weight: 700; color: #059669; font-size: 0.9rem;">
          <span>Mở sổ tay</span>
          <span>→</span>
        </div>
      </a>

      <!-- Feature 5: Practice & Quiz -->
      <a href="{{ url('/practice') }}" class="hub-card">
        <div>
          <div class="hub-card-icon" style="background: #fdf2f8; color: #db2777;">
            🎯
          </div>
          <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem;">Luyện tập trắc nghiệm</h3>
          <p class="text-secondary" style="font-size: 0.925rem; line-height: 1.6;">
            Bài tập kiểm tra trắc nghiệm nghĩa từ, nhận diện phiên âm và củng cố kiến thức theo phản hồi ngay tức thì.
          </p>
        </div>
        <div style="margin-top: 1.5rem; display: flex; align-items: center; gap: 0.5rem; font-weight: 700; color: #db2777; font-size: 0.9rem;">
          <span>Làm bài tập</span>
          <span>→</span>
        </div>
      </a>

      <!-- Feature 6: Speech & Audio -->
      <a href="{{ url('/dictionary?word=' . urlencode('你好')) }}" class="hub-card">
        <div>
          <div class="hub-card-icon" style="background: #fef2f2; color: #dc2626;">
            🔊
          </div>
          <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem;">Phát âm audio tự nhiên</h3>
          <p class="text-secondary" style="font-size: 0.925rem; line-height: 1.6;">
            Nghe âm thanh chuẩn giọng Quan Thoại (Mandarin) qua công nghệ Text-to-Speech stream chất lượng cao.
          </p>
        </div>
        <div style="margin-top: 1.5rem; display: flex; align-items: center; gap: 0.5rem; font-weight: 700; color: #dc2626; font-size: 0.9rem;">
          <span>Nghe thử phát âm</span>
          <span>→</span>
        </div>
      </a>
    </div>
  </div>
</section>

<!-- 3. HSK LEVELS PREVIEW -->
<section style="padding: 4.5rem 0; background: var(--bg-surface);">
  <div class="container">
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2.5rem; flex-wrap: wrap; gap: 1rem;">
      <div>
        <span class="badge badge-primary" style="margin-bottom: 0.75rem;">Chuẩn quốc tế</span>
        <h2>Khung 6 Cấp Độ HSK</h2>
        <p class="text-secondary" style="margin-top: 0.5rem;">Lựa chọn trình độ phù hợp với năng lực hiện tại của bạn.</p>
      </div>
      <a href="{{ url('/hsk') }}" class="btn btn-outline btn-sm">Xem chi tiết cả 6 cấp độ →</a>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 180px), 1fr)); gap: 1.25rem;">
      @php
        $levels = [
          ['level' => 1, 'name' => 'HSK 1', 'desc' => 'Cơ bản nhập môn', 'words' => 150, 'badge' => 'badge-hsk-1'],
          ['level' => 2, 'name' => 'HSK 2', 'desc' => 'Giao tiếp sơ cấp', 'words' => 300, 'badge' => 'badge-hsk-2'],
          ['level' => 3, 'name' => 'HSK 3', 'desc' => 'Giao tiếp thường nhật', 'words' => 600, 'badge' => 'badge-hsk-3'],
          ['level' => 4, 'name' => 'HSK 4', 'desc' => 'Trung cấp thực hành', 'words' => 1200, 'badge' => 'badge-hsk-4'],
          ['level' => 5, 'name' => 'HSK 5', 'desc' => 'Cao cấp đọc báo', 'words' => 2500, 'badge' => 'badge-hsk-5'],
          ['level' => 6, 'name' => 'HSK 6', 'desc' => 'Thành thạo tự nhiên', 'words' => 5000, 'badge' => 'badge-hsk-6'],
        ];
      @endphp

      @foreach($levels as $lvl)
        <a href="{{ url('/hsk/' . $lvl['level']) }}" class="card card-hover" style="padding: 1.5rem; text-decoration: none; text-align: center;">
          <span class="badge {{ $lvl['badge'] }}" style="margin-bottom: 1rem; font-size: 0.8rem; padding: 0.3rem 0.8rem;">
            {{ $lvl['name'] }}
          </span>
          <div style="font-weight: 700; font-size: 1.1rem; color: var(--text-primary); margin-bottom: 0.35rem;">
            {{ $lvl['desc'] }}
          </div>
          <div class="text-muted" style="font-size: 0.85rem;">
            {{ number_format($catalog[$lvl['level']]['count']) }} từ đang có
          </div>
          <div style="margin-top: 1.25rem; font-size: 0.85rem; font-weight: 600; color: var(--color-primary);">
            Bắt đầu học →
          </div>
        </a>
      @endforeach
    </div>
  </div>
</section>

<!-- 4. CTA BANNER -->
<section style="padding: 4.5rem 0; background: linear-gradient(135deg, var(--color-primary), var(--color-secondary)); color: #ffffff; text-align: center;">
  <div class="container">
    <div style="max-width: 680px; margin: 0 auto;">
      <h2 style="color: #ffffff; font-size: 2.25rem; margin-bottom: 1rem;">
        Bắt đầu hành trình chinh phục tiếng Trung hôm nay
      </h2>
      <p style="font-size: 1.1rem; opacity: 0.9; margin-bottom: 2rem; line-height: 1.6;">
        Tạo tài khoản hoàn toàn miễn phí để lưu lại từ vựng cá nhân, tạo sổ tay ôn tập và theo dõi tiến độ học tập mỗi ngày.
      </p>
      <div style="display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap;">
        <a href="{{ url('/register') }}" class="btn btn-secondary btn-lg" style="background: #ffffff; color: var(--color-primary); font-weight: 700;">
          Đăng ký miễn phí
        </a>
        <a href="{{ url('/dictionary') }}" class="btn btn-outline btn-lg" style="color: #ffffff; border-color: rgba(255, 255, 255, 0.4);">
          Trải nghiệm tra từ
        </a>
      </div>
    </div>
  </div>
</section>
@endsection
