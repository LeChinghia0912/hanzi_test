@extends('layouts.app')

@section('title', 'Lộ Trình Học Từ Vựng HSK 1 - HSK 6 — HoaNgữ')
@section('meta_description', 'Khám phá trọn bộ từ vựng luyện thi HSK từ cấp độ 1 đến 6 theo tiêu chuẩn Hán ngữ quốc tế, có kèm phát âm và câu ví dụ.')

@section('content')
<div style="background: var(--bg-surface-subtle); padding: 3rem 0; border-bottom: 1px solid var(--border-subtle); text-align: center;">
  <div class="container">
    <div style="max-width: 680px; margin: 0 auto;">
      <span class="badge badge-primary" style="margin-bottom: 0.75rem;">Tiêu chuẩn quốc tế</span>
      <h1 style="font-size: 2.25rem; margin-bottom: 0.75rem;">Lộ Trình Từ Vựng HSK (1 — 6)</h1>
      <p class="text-secondary" style="font-size: 1.05rem; line-height: 1.6;">
        Hệ thống phân cấp từ vựng chuẩn HSK (Hanyu Shuiping Kaoshi) giúp bạn từng bước tích lũy vốn từ từ cơ bản nhập môn đến thành thạo chuyên sâu.
      </p>
    </div>
  </div>
</div>

<div class="container" style="padding: 3.5rem 1.25rem;">
  <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 320px), 1fr)); gap: 1.75rem;">
    @php
      $hskLevels = [
        [
          'level' => 1,
          'title' => 'HSK Cấp độ 1',
          'badge' => 'badge-hsk-1',
          'tag' => 'Cơ bản nhập môn',
          'words' => 150,
          'charCount' => 174,
          'target' => 'Hiểu và sử dụng các từ ngữ, câu chào hỏi rất đơn giản hàng ngày.',
          'sampleWords' => ['你好', '谢谢', '再见', '苹果', '水', '猫', '中国']
        ],
        [
          'level' => 2,
          'title' => 'HSK Cấp độ 2',
          'badge' => 'badge-hsk-2',
          'tag' => 'Giao tiếp sơ cấp',
          'words' => 300,
          'charCount' => 347,
          'target' => 'Giao tiếp trực tiếp và đơn giản về các chủ đề quen thuộc thường ngày.',
          'sampleWords' => ['帮助', '唱歌', '运动', '便宜', '时间', '虽然']
        ],
        [
          'level' => 3,
          'title' => 'HSK Cấp độ 3',
          'badge' => 'badge-hsk-3',
          'tag' => 'Giao tiếp thường nhật',
          'words' => 600,
          'charCount' => 617,
          'target' => 'Có thể giao tiếp cơ bản trong sinh hoạt, học tập và công việc hàng ngày.',
          'sampleWords' => ['打算', '环境', '相信', '解决', '几乎', '清楚']
        ],
        [
          'level' => 4,
          'title' => 'HSK Cấp độ 4',
          'badge' => 'badge-hsk-4',
          'tag' => 'Trung cấp thực hành',
          'words' => 1200,
          'charCount' => 1064,
          'target' => 'Thảo luận lưu loát nhiều chủ đề rộng, giao tiếp tự tin với người bản xứ.',
          'sampleWords' => ['安排', '成功', '坚持', '丰富', '甚至', '严格']
        ],
        [
          'level' => 5,
          'title' => 'HSK Cấp độ 5',
          'badge' => 'badge-hsk-5',
          'tag' => 'Cao cấp đọc báo',
          'words' => 2500,
          'charCount' => 1685,
          'target' => 'Đọc báo chí, thưởng thức phim ảnh tiếng Trung và thuyết trình lưu loát.',
          'sampleWords' => ['把握', '采取', '概念', '面临', '趋势', '资格']
        ],
        [
          'level' => 6,
          'title' => 'HSK Cấp độ 6',
          'badge' => 'badge-hsk-6',
          'tag' => 'Thành thạo tự nhiên',
          'words' => 5000,
          'charCount' => 2633,
          'target' => 'Dễ dàng hiểu thông tin bằng văn bản hoặc lời nói, diễn đạt tự do và chuẩn xác.',
          'sampleWords' => ['按揭', '阐述', '颠簸', '捍卫', '侃侃而谈', '蕴含']
        ],
      ];
    @endphp

    @foreach($hskLevels as $hsk)
      <div class="card card-hover" style="display: flex; flex-direction: column; justify-content: space-between;">
        <div class="card-body">
          <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
            <span class="badge {{ $hsk['badge'] }}" style="font-size: 0.8rem; padding: 0.3rem 0.75rem;">
              {{ $hsk['title'] }}
            </span>
            <span class="text-muted" style="font-size: 0.825rem; font-weight: 600;">
              {{ $hsk['tag'] }}
            </span>
          </div>

          <div style="display: flex; align-items: baseline; gap: 0.5rem; margin-bottom: 0.75rem;">
            <span style="font-size: 1.75rem; font-weight: 800; color: var(--text-primary);">
              {{ number_format($catalog[$hsk['level']]['count']) }}
            </span>
            <span class="text-muted" style="font-size: 0.9rem;">từ đang có trong danh mục</span>
          </div>

          <p class="text-secondary" style="font-size: 0.925rem; line-height: 1.5; margin-bottom: 1.25rem;">
            {{ $hsk['target'] }}
          </p>

          <div>
            <div style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.5rem;">
              Từ vựng tiêu biểu:
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
              @foreach($catalog[$hsk['level']]['examples'] as $sw)
                <a href="{{ url('/dictionary?word=' . urlencode($sw)) }}" class="search-pill hanzi" style="font-size: 0.85rem; padding: 0.15rem 0.5rem;">
                  {{ $sw }}
                </a>
              @endforeach
            </div>
          </div>
        </div>

        <div style="padding: 1.25rem; border-top: 1px solid var(--border-subtle); background: var(--bg-surface-subtle); display: flex; gap: 0.75rem;">
          <a href="{{ url('/hsk/' . $hsk['level']) }}" class="btn btn-primary btn-sm" style="flex: 1;">
            Học danh sách từ
          </a>
          <a href="{{ url('/flashcards?source=hsk&level=' . $hsk['level']) }}" class="btn btn-secondary btn-sm" title="Luyện Flashcard cấp độ này">
            🎴 Flashcard
          </a>
        </div>
      </div>
    @endforeach
  </div>
</div>
@endsection
