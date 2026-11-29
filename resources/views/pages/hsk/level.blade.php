@extends('layouts.app')

@section('title', 'Từ Vựng HSK Cấp Độ ' . $level . ' — HoaNgữ')
@section('meta_description', 'Danh sách từ vựng HSK ' . $level . ' có phiên âm, giải nghĩa tiếng Việt và phát âm audio thực tế.')

@section('content')
<div style="background: var(--bg-surface-subtle); padding: 2.5rem 0; border-bottom: 1px solid var(--border-subtle);">
  <div class="container">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
      <div>
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
          <a href="{{ url('/hsk') }}" class="text-muted" style="font-size: 0.9rem;">← Tất cả cấp độ</a>
          <span class="text-muted">•</span>
          <span class="badge badge-hsk-{{ $level }}">HSK {{ $level }}</span>
          <span class="badge badge-primary">{{ count($words) }} từ vựng</span>
        </div>
        <h1 style="font-size: 2rem;">Từ Vựng HSK Cấp Độ {{ $level }}</h1>
        <p class="text-secondary" style="font-size: 0.95rem; margin-top: 0.25rem;">
          Bộ sưu tập từ vựng trọng tâm cấp độ {{ $level }}. Nhấp vào từ để tra nghĩa sâu hoặc nghe phát âm audio.
        </p>
      </div>

      <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
        <a href="{{ url('/practice?level=' . $level) }}" class="btn btn-secondary btn-sm">Luyện trắc nghiệm</a>
        <a href="{{ url('/flashcards?source=hsk&level=' . $level) }}" class="btn btn-primary btn-sm">
          🎴 Luyện Flashcard cấp {{ $level }}
        </a>
      </div>
    </div>
  </div>
</div>

<div class="container" style="padding: 2.5rem 1.25rem 4rem;">
  <label for="hsk-word-search">Tìm chữ Hán, pinyin hoặc nghĩa</label>
  @php
    $typeOptions = collect($partsOfSpeech)->flatten()->unique()->sort()->values();
  @endphp
  @if($typeOptions->isNotEmpty())
    <label for="hsk-type-filter" style="margin-left:16px;">Từ loại</label>
    <select id="hsk-type-filter" style="padding:8px; background:var(--bg-input); color:var(--text-primary); border:1px solid var(--border-default); border-radius:8px;">
      <option value="">Tất cả từ loại</option>
      @foreach($typeOptions as $type)
        <option value="{{ $type }}">{{ $type }}</option>
      @endforeach
    </select>
  @endif
  <input id="hsk-word-search" class="search-input" type="search" placeholder="Tìm trong danh sách từ…" style="display:block; width:100%; background:var(--bg-input); border:1px solid var(--border-default); border-radius:12px; padding:12px; margin:8px 0 20px;">
  <p id="hsk-search-count" class="text-secondary" aria-live="polite">{{ count($words) }} từ vựng</p>
  @if(empty($words))
    <p class="state-box">Danh mục này chưa có từ vựng.</p>
  @endif
  <!-- Words Grid -->
  <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.25rem;">
    @foreach($words as $item)
      @php($wordTypes = $partsOfSpeech[$item['word']] ?? [])
      <div class="card card-hover hsk-word-card" data-types="{{ json_encode($wordTypes, JSON_UNESCAPED_UNICODE) }}" data-search="{{ $item['word'] }} {{ $item['pinyin'] }} {{ $item['meaning'] }}" style="padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between;">
        <div>
          <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 0.5rem;">
            <div>
              <span class="hanzi" style="font-size: 1.75rem; font-weight: 800; color: var(--text-primary); display: block; line-height: 1.1;">
                {{ $item['word'] }}
              </span>
              <span style="font-size: 0.95rem; font-weight: 600; color: var(--color-primary);">
                {{ $item['pinyin'] }}
              </span>
            </div>
            <x-audio-button :word="$item['word']" lang="zh" />
          </div>

          <div style="font-size: 0.95rem; color: var(--text-secondary); margin-top: 0.5rem; line-height: 1.4;">
            @foreach($wordTypes as $type)
              <span class="badge badge-pos" style="margin:0 4px 6px 0;">{{ $type }}</span>
            @endforeach
            <div>{{ $item['meaning'] }}</div>
          </div>
        </div>

        <div style="margin-top: 1.25rem; pt: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
          <a href="{{ url('/dictionary?word=' . urlencode($item['word'])) }}" style="font-size: 0.85rem; font-weight: 600;">
            Tra chi tiết →
          </a>
          <button type="button" class="btn btn-ghost btn-sm btn-save-quick" data-word="{{ $item['word'] }}" data-pinyin="{{ $item['pinyin'] }}" data-meaning="{{ $item['meaning'] }}" title="Lưu từ">
            ⭐ Lưu
          </button>
        </div>
      </div>
    @endforeach
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
  const searchInput = document.getElementById('hsk-word-search');
  const typeFilter = document.getElementById('hsk-type-filter');
  const filterWords = () => {
    const query = normalize(searchInput.value.trim());
    const type = typeFilter ? typeFilter.value : '';
    let count = 0;
    document.querySelectorAll('.hsk-word-card').forEach(card => {
      const matches = normalize(card.dataset.search).includes(query) && (!type || JSON.parse(card.dataset.types).includes(type));
      card.style.display = matches ? 'flex' : 'none';
      if (matches) count++;
    });
    document.getElementById('hsk-search-count').textContent = `${count} từ vựng`;
  };
  searchInput.addEventListener('input', filterWords);
  if (typeFilter) typeFilter.addEventListener('change', filterWords);
  document.querySelectorAll('.btn-save-quick').forEach(btn => {
    const word = btn.getAttribute('data-word');
    const pinyin = btn.getAttribute('data-pinyin');
    const meaning = btn.getAttribute('data-meaning');

    const updateState = () => {
      if (window.HoaNguNotebook && window.HoaNguNotebook.isSaved(word)) {
        btn.textContent = '★ Đã lưu';
        btn.classList.add('text-primary');
      } else {
        btn.textContent = '⭐ Lưu';
        btn.classList.remove('text-primary');
      }
    };
    updateState();

    btn.addEventListener('click', async () => {
      if (window.HoaNguNotebook) {
        await window.HoaNguNotebook.toggle(word, pinyin, meaning);
        updateState();
      }
    });
  });
});
</script>
@endpush
