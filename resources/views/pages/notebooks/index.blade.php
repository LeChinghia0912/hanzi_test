@extends('layouts.app')

@section('title', 'Sổ Tay Từ Vựng Của Tôi — ')
@section('meta_description', 'Quản lý, tìm kiếm và ôn tập danh sách từ vựng tiếng Trung cá nhân đã được lưu trữ.')

@section('content')
<div style="background: var(--bg-surface-subtle); padding: 2.5rem 0; border-bottom: 1px solid var(--border-subtle);">
  <div class="container">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
      <div>
        <span class="badge badge-primary" style="margin-bottom: 0.5rem;">Bộ sưu tập cá nhân</span>
        <h1 style="font-size: 2rem;">Sổ Tay Từ Vựng</h1>
        <p class="text-secondary" style="font-size: 0.95rem; margin-top: 0.25rem;">
          Lưu trữ và tổ chức các từ vựng bạn muốn ghi nhớ lâu dài.
        </p>
      </div>

      <div style="display: flex; gap: 0.75rem;" id="notebook-actions">
        <a href="{{ url('/flashcards?source=notebook') }}" class="btn btn-primary btn-sm" id="btn-practice-notebook">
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
  <div id="legacy-notebook" class="card" style="display:none; padding:16px; margin-bottom:20px;">
    <p>Trình duyệt này có sổ tay từ phiên bản cũ. Bạn có thể nhập các từ đó vào tài khoản hiện tại.</p>
    <button type="button" id="btn-import-legacy" class="btn btn-secondary">Nhập sổ tay cũ vào tài khoản</button>
  </div>
  <!-- Filter & Search Inside Notebook -->
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div style="display: flex; align-items: center; gap: 0.5rem; flex: 1; max-width: 380px;">
      <input 
        type="text" 
        id="notebook-search" 
        class="search-input" 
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
    <h2 style="font-size: 1.35rem; margin-bottom: 0.5rem;">Sổ tay của bạn đang trống</h2>
    <p class="text-secondary" style="max-width: 460px; margin-bottom: 1.5rem;">
      Khi tra từ điển hoặc xem danh sách từ HSK, hãy bấm vào biểu tượng ngôi sao để thêm từ vào sổ tay và ôn lại tại đây.
    </p>
    <a href="{{ url('/dictionary') }}" class="btn btn-primary btn-sm">Tra từ ngay</a>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const grid = document.getElementById('notebook-grid');
  const emptyBox = document.getElementById('notebook-empty');
  const countEl = document.getElementById('notebook-count');
  const searchInput = document.getElementById('notebook-search');
  const exportBtn = document.getElementById('btn-export-notebook');
  const practiceBtn = document.getElementById('btn-practice-notebook');

  const renderWords = (filter = '') => {
    const list = window.HoaNguNotebook ? window.HoaNguNotebook.getAll() : [];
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
            <button type="button" class="btn-audio" data-word="${item.word}" data-lang="zh" title="Phát âm">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                <path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>
              </svg>
            </button>
          </div>

          <div style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 0.75rem; line-height: 1.5;">
            ${item.definition || 'Chưa lưu giải nghĩa.'}
          </div>
        </div>

        <div style="margin-top: 1.25rem; padding-top: 0.75rem; border-top: 1px solid var(--border-subtle); display: flex; align-items: center; justify-content: space-between;">
          <a href="/dictionary?word=${encodeURIComponent(raw.word)}" style="font-size: 0.85rem; font-weight: 600;">
            Tra chi tiết →
          </a>
          <button type="button" class="btn btn-ghost btn-sm text-danger btn-remove-word" data-word="${item.word}" style="color: var(--color-danger); font-size: 0.8rem;">
            Xóa
          </button>
        </div>
      </div>
    `; }).join('');

    // Attach remove handlers
    grid.querySelectorAll('.btn-remove-word').forEach(btn => {
      btn.addEventListener('click', async () => {
        const word = btn.getAttribute('data-word');
        if (await window.HoaNguDialog.confirm(`Bạn có chắc chắn muốn xóa "${word}" khỏi sổ tay?`)) {
          await window.HoaNguNotebook.remove(word);
          renderWords(searchInput.value);
        }
      });
    });
  };

  renderWords();
  let legacyWords = [];
  try {
    const stored = JSON.parse(localStorage.getItem('hoangu_saved_words') || '[]');
    if (Array.isArray(stored)) legacyWords = stored;
  } catch (_) { /* Local storage may be unavailable. */ }
  const legacyBox = document.getElementById('legacy-notebook');
  const importButton = document.getElementById('btn-import-legacy');
  if (legacyWords.length) legacyBox.style.display = 'block';
  importButton.addEventListener('click', async () => {
    if (!await window.HoaNguDialog.confirm('Nhập sổ tay trên trình duyệt này vào tài khoản đang đăng nhập?')) return;
    importButton.disabled = true;
    try {
      window.HoaNguNotebook.items = await window.HoaNguAccount.request('/account/words/import', 'POST', {words: legacyWords});
      legacyBox.style.display = 'none';
      try { localStorage.removeItem('hoangu_saved_words'); } catch (_) {}
      renderWords(searchInput.value);
      window.HoaNguUI.showToast('Đã nhập sổ tay cũ vào tài khoản.', 'success');
    } catch (error) { window.HoaNguUI.showToast(error.message, 'error'); }
    finally { importButton.disabled = false; }
  });

  if (searchInput) {
    searchInput.addEventListener('input', () => renderWords(searchInput.value));
  }

  if (exportBtn) {
    exportBtn.addEventListener('click', () => {
      const list = window.HoaNguNotebook ? window.HoaNguNotebook.getAll() : [];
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
