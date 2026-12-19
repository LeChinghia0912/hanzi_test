@extends('layouts.app')

@section('title', 'Sổ Tay Từ Vựng Của Tôi — ')
@section('meta_description', 'Quản lý, tìm kiếm và ôn tập danh sách từ vựng tiếng Trung cá nhân đã được lưu trữ.')

@section('content')
<div style="background: var(--bg-surface-subtle); padding: 2.5rem 0; border-bottom: 1px solid var(--border-subtle);">
  <div class="container">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
      <div>
        @if($notebook)
          <a href="{{ route('notebooks.index') }}">← Sổ tay từ vựng</a>
        @endif
        <h1 class="notebook-title">{{ $notebook->name ?? 'Sổ tay từ vựng' }}</h1>
        @if($notebook && $notebook->description)
          <p class="text-secondary">{{ $notebook->description }}</p>
        @endif
      </div>

      <div style="display: flex; gap: 0.75rem;" id="notebook-actions">
        @if($notebook)
          <button type="button" class="btn btn-secondary btn-sm" id="btn-edit-notebook">Chỉnh sửa</button>
          <button type="button" class="btn btn-ghost btn-sm text-danger" id="btn-delete-notebook">Xóa sổ tay</button>
        @else
          <button type="button" class="btn btn-primary btn-sm" id="btn-create-notebook">+ Tạo sổ tay</button>
        @endif
        <a href="{{ route('flashcards.index', array_filter(['source' => 'notebook', 'notebook' => $notebook->id ?? null])) }}" class="btn btn-secondary btn-sm" id="btn-practice-notebook">
          🎴 Ôn tập bằng Flashcard
        </a>
        <button type="button" class="btn btn-secondary btn-sm" id="btn-export-notebook">
          📥 Xuất danh sách
        </button>
      </div>
    </div>
  </div>
</div>

<div class="container" style="padding: 2.5rem 1.25rem 4rem;">
  @unless($notebook)
    <section class="notebook-collection" aria-labelledby="notebook-collection-title">
      <h2 id="notebook-collection-title">Sổ tay của tôi</h2>
      @forelse($notebooks as $item)
        @if($loop->first)<div class="notebook-collection-grid">@endif
        <a class="card card-hover notebook-collection-card" href="{{ route('notebooks.show', $item->id) }}">
          <h3>{{ $item->name }}</h3>
          @if($item->description)<p class="text-secondary">{{ $item->description }}</p>@endif
          <p class="text-muted" style="font-size: .85rem;">
            <span data-notebook-count="{{ $item->id }}">{{ $item->word_links_count }}</span> từ · Cập nhật {{ $item->updated_at->format('d/m/Y') }}
          </p>
        </a>
        @if($loop->last)</div>@endif
      @empty
        <p class="text-secondary">Hãy tạo sổ tay đầu tiên để lưu từ theo chủ đề bạn học.</p>
      @endforelse
    </section>
    <h2 style="margin-bottom: 1rem;">Tất cả từ đã lưu</h2>
  @endunless
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div style="display: flex; align-items: center; gap: 0.5rem; flex: 1; max-width: 380px;">
      <input 
        type="text" 
        id="notebook-search" 
        class="search-input" 
        aria-label="Tìm kiếm từ đã lưu"
        placeholder="Tìm kiếm trong sổ tay..." 
        style="background: var(--bg-surface); border: 1px solid var(--border-default); border-radius: var(--radius-md); padding: 0.5rem 0.85rem;"
      >
    </div>

    <div style="font-size: 0.9rem; color: var(--text-muted);" id="notebook-count-label">
      Đang có <strong id="notebook-count" style="color: var(--text-primary);">0</strong> từ được lưu
    </div>
  </div>

  <!-- Words List / Cards -->
  <div id="notebook-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr)); gap: 1.25rem;">
    <!-- Rendered dynamically by JS -->
  </div>

  <!-- EMPTY STATE -->
  <div id="notebook-empty" class="state-box" style="display: none; margin-top: 2rem;">
    <div class="state-box-icon">⭐</div>
    <h2 style="font-size: 1.35rem; margin-bottom: 0.5rem;">Chưa có từ nào ở đây</h2>
    <p class="text-secondary" style="max-width: 460px; margin-bottom: 1.5rem;">
      Khi tra từ điển hoặc học HSK, bấm Lưu và chọn sổ tay cho từ bạn muốn ôn lại.
    </p>
    <a href="{{ url('/dictionary') }}" class="btn btn-primary btn-sm">Tra từ ngay</a>
  </div>
</div>
@endsection

@push('scripts')
@php($notebookDetails = $notebook ? $notebook->only(['id', 'name', 'description']) : null)
<script>
document.addEventListener('DOMContentLoaded', () => {
  const notebooks = window.HoaNguNotebook;
  const current = @json($notebookDetails);
  const getWords = () => notebooks.getAll(current?.id ?? null);
  const deleteNotebookBtn = document.getElementById('btn-delete-notebook');
  const grid = document.getElementById('notebook-grid');
  const emptyBox = document.getElementById('notebook-empty');
  const countEl = document.getElementById('notebook-count');
  const searchInput = document.getElementById('notebook-search');
  const exportBtn = document.getElementById('btn-export-notebook');
  const practiceBtn = document.getElementById('btn-practice-notebook');

  const renderWords = (filter = '') => {
    const list = getWords();
    if (deleteNotebookBtn) {
      deleteNotebookBtn.disabled = list.length > 0;
      const message = 'Chuyển hoặc xóa hết từ trước khi xóa sổ tay.';
      deleteNotebookBtn.title = list.length ? message : '';
      if (list.length) deleteNotebookBtn.setAttribute('aria-label', message);
      else deleteNotebookBtn.removeAttribute('aria-label');
    }
    const counts = new Map();
    for (const item of list) counts.set(String(item.notebook_id), (counts.get(String(item.notebook_id)) || 0) + 1);
    document.querySelectorAll('[data-notebook-count]').forEach(node => {
      node.textContent = counts.get(node.dataset.notebookCount) || 0;
    });
    let filtered = list;
    if (filter.trim()) {
      const q = filter.trim().toLowerCase();
      filtered = list.filter(it => it.word.includes(q) || (it.pinyin && it.pinyin.toLowerCase().includes(q)) || (it.definition && it.definition.toLowerCase().includes(q)));
    }

    if (countEl) countEl.textContent = list.length;

    if (list.length === 0) {
      grid.style.display = 'none';
      emptyBox.style.display = 'flex';
      if (practiceBtn) practiceBtn.style.display = 'none';
      if (exportBtn) exportBtn.style.display = 'none';
      return;
    }

    grid.style.display = 'grid';
    emptyBox.style.display = 'none';
    if (practiceBtn) practiceBtn.style.display = 'inline-flex';
    if (exportBtn) exportBtn.style.display = 'inline-flex';

    if (filtered.length === 0) {
      grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: var(--text-muted); padding: clamp(1.25rem, 3vw, 2rem);">Không tìm thấy từ nào khớp với từ khóa tìm kiếm.</div>';
      return;
    }

    const escape = value => String(value || '').replace(/[&<>"']/g, char => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[char]));
    grid.innerHTML = filtered.map(raw => { const item = {word: escape(raw.word), pinyin: escape(raw.pinyin), definition: escape(raw.definition)}; return `
      <div class="card card-hover" style="padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between;">
        <div>
          <div style="display: flex; align-items: flex-start; justify-content: space-between;">
            <div>
              <span class="hanzi" style="font-size: 2rem; font-weight: 800; color: var(--text-primary); display: block; line-height: 1.1;">
                ${item.word}
              </span>
              ${item.pinyin ? `<span style="font-size: 0.95rem; font-weight: 600; color: var(--color-primary);">${item.pinyin}</span>` : ''}
            </div>
            <button type="button" class="btn-audio" data-word="${item.word}" data-lang="zh" title="Phát âm" aria-label="Phát âm ${item.word}">
              <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                <path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>
              </svg>
            </button>
          </div>

          <div style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 0.75rem; line-height: 1.5;">
            ${item.definition || 'Chưa lưu giải nghĩa.'}
          </div>
          ${current ? '' : `<p class="text-muted" style="font-size:.8rem; margin-top:.75rem;">${escape(notebooks.nameFor(raw.notebook_id))}</p>`}
        </div>

        <div class="notebook-word-actions">
          <a href="/dictionary?word=${encodeURIComponent(raw.word)}" style="font-size: 0.85rem; font-weight: 600;">
            Tra chi tiết →
          </a>
          <button type="button" class="btn btn-ghost btn-sm" data-move-word="${item.word}">Chuyển sổ tay</button>
          <button type="button" class="btn btn-ghost btn-sm text-danger" data-remove-word="${item.word}" data-notebook-id="${escape(raw.notebook_id)}" style="color: var(--color-danger); font-size: 0.8rem;">
            Xóa
          </button>
        </div>
      </div>
    `; }).join('');

  };

  grid.addEventListener('click', async event => {
    const move = event.target.closest('[data-move-word]');
    if (move) {
      const previousCount = notebooks.notebooks.length;
      await notebooks.save(move.dataset.moveWord);
      if (!current && previousCount !== notebooks.notebooks.length) return location.reload();
      renderWords(searchInput.value);
      return;
    }
    const remove = event.target.closest('[data-remove-word]');
    if (remove && await window.HoaNguDialog.confirm(`Xóa “${remove.dataset.removeWord}” khỏi sổ tay?`)) {
      await notebooks.remove(remove.dataset.removeWord, Number(remove.dataset.notebookId));
      renderWords(searchInput.value);
    }
  });
  document.getElementById('btn-create-notebook')?.addEventListener('click', async () => {
    if (await notebooks.editNotebook()) location.reload();
  });
  document.getElementById('btn-edit-notebook')?.addEventListener('click', async () => {
    if (await notebooks.editNotebook(current)) location.reload();
  });
  deleteNotebookBtn?.addEventListener('click', async () => {
    if (!await window.HoaNguDialog.confirm(`Xóa sổ tay “${current.name}”?`)) return;
    deleteNotebookBtn.disabled = true;
    try {
      await window.HoaNguAccount.request(`/account/notebooks/${current.id}`, 'DELETE');
      location.assign(@json(route('notebooks.index')));
    } catch (error) {
      window.HoaNguUI.showToast(error.message, 'error');
      deleteNotebookBtn.disabled = false;
    }
  });

  renderWords();
  if (searchInput) {
    searchInput.addEventListener('input', () => renderWords(searchInput.value));
  }

  if (exportBtn) {
    exportBtn.addEventListener('click', () => {
      const list = getWords();
      if (list.length === 0) return;
      const text = list.map(item => `${item.word}\t${item.pinyin || ''}\t${item.definition || ''}`).join('\n');
      const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `hoangu_vocabulary_${new Date().toISOString().slice(0, 10)}.txt`;
      a.click();
      URL.revokeObjectURL(url);
    });
  }
});
</script>
@endpush
