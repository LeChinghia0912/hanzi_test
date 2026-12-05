@props([
  'placeholder' => 'Nhập chữ Hán cần tra (ví dụ: 你好, 学习, 谢谢)...',
  'value' => '',
  'size' => 'lg',
  'action' => url('/dictionary'),
  'showPills' => false,
  'reference' => false,
  'direction' => null
])

<form action="{{ $action }}" method="GET" class="search-form {{ $reference ? 'reference-search-form' : '' }}">
  @if($direction !== null)
    <div class="dictionary-direction">
      <label for="dictionary-direction">Ngôn ngữ</label>
      <select id="dictionary-direction" name="direction">
        <option value="zh-vi" {{ $direction === 'zh-vi' ? 'selected' : '' }}>Trung → Việt</option>
        <option value="vi-zh" {{ $direction === 'vi-zh' ? 'selected' : '' }}>Việt → Trung</option>
      </select>
    </div>
  @endif
  <div class="search-wrapper">
    <div class="search-box {{ $size === 'lg' ? 'search-box-lg' : '' }}">
      <button type="submit" class="search-icon-box" aria-label="Tìm kiếm">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      </button>

      <input 
        type="text" 
        name="word" 
        class="search-input hanzi" 
        placeholder="{{ $placeholder }}" 
        value="{{ $value }}"
        autocomplete="off"
        spellcheck="false"
        required
        aria-label="Từ khóa tra cứu"
      >

      <button type="button" class="search-clear-btn" aria-label="Xóa nội dung" title="Xóa">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
      </button>

      @if($reference)
      <div class="search-tools">
        <button type="button" data-voice-search aria-label="Nhập bằng giọng nói" title="Nhập bằng giọng nói"><svg viewBox="0 0 24 24"><rect x="9" y="2" width="6" height="13" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3M9 22h6"/></svg></button>
        <button type="button" data-unavailable="Nhập chữ viết tay" aria-label="Nhập chữ viết tay" title="Nhập chữ viết tay"><svg viewBox="0 0 24 24"><path d="m4 14-2 8 8-2L21 9a3 3 0 0 0-6-6ZM13 5l6 6M4 14l6 6"/></svg></button>
        <button type="button" data-unavailable="Tiện ích tra cứu" aria-label="Tiện ích tra cứu" title="Tiện ích tra cứu"><svg viewBox="0 0 24 24"><path d="M9 3H4v6c5-3 5 5 0 3v8h6c-3-5 5-5 3 0h7v-7c-5 3-5-5 0-3V3h-7c3-5-5-5-4 0Z"/></svg></button>
        <span class="search-language" aria-label="Từ điển Trung Việt"><b>cn</b><span>vi</span></span>
      </div>
      @else
      <button type="submit" class="search-submit-btn">
        <span>Tra từ</span>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
      </button>
      @endif
    </div>

    <!-- Live Autocomplete Dropdown -->
    <div class="search-dropdown" role="listbox"></div>
  </div>

  @if($showPills)
    <div class="search-pills">
      <span class="search-pill-label">Gợi ý phổ biến:</span>
      @php
        $popularWords = ['你好', '学习', '谢谢', '朋友', '中国', '喜欢', '明天', '工作'];
      @endphp
      @foreach($popularWords as $word)
        <a href="{{ url('/dictionary?word=' . urlencode($word)) }}" class="search-pill hanzi">
          <span>{{ $word }}</span>
        </a>
      @endforeach
    </div>
  @endif
</form>
