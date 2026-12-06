@extends('layouts.app')

@section('title', !empty($word) ? 'Tra từ: ' . $word . ' — ' : 'Từ Điển Trung - Việt Chuẩn Xác — ')
@section('meta_description', !empty($word) ? 'Tra cứu nghĩa, phát âm, ví dụ và chữ Hán cho từ ' . $word . ' trên từ điển .' : 'Tra cứu từ điển tiếng Trung - Việt với đầy đủ phát âm, giải nghĩa chuẩn, câu ví dụ và liên kết từ liên quan.')

@section('content')
<div class="dictionary-search{{ !empty($word) ? ' dictionary-search-compact' : '' }}">
  <div class="container">
    <div class="dictionary-search-inner">
      <h1>
        Từ Điển <span class="text-primary">Trung — Việt</span>
      </h1>
      <x-search-box :value="$word ?? ''" :size="empty($word) ? 'lg' : 'sm'" :direction="$direction"
        :placeholder="$direction === 'vi-zh' ? 'Nhập từ tiếng Việt, ví dụ: đơn giản…' : 'Nhập chữ Hán, ví dụ: 学习…'" />
    </div>
  </div>
</div>

<div class="container dictionary-content{{ !empty($word) ? ' dictionary-content-compact' : '' }}">
  @if($returnTo)
    <a href="{{ $returnTo }}" class="btn btn-secondary btn-sm" style="margin-bottom:1rem;">← Quay lại danh sách từ</a>
  @endif
  @if(!empty($error) && auth()->guest())
    <div class="state-box" style="border-color: var(--color-danger); background: var(--color-danger-light); color: var(--color-danger); margin-bottom: 2rem;">
      <div class="state-box-icon">⚠️</div>
      <h3 style="color: var(--color-danger); margin-bottom: 0.5rem;">Không thể tra cứu</h3>
      <p>{{ $error }}</p>
      <a href="{{ request()->fullUrl() }}" class="btn btn-secondary btn-sm" style="margin-top: 1rem;">Thử lại</a>
    </div>
  @endif

  @if(empty($word))
    <!-- EMPTY STATE: Haven't searched yet -->
    <div class="dictionary-welcome-grid">
      <div>
        <div class="card" style="padding: clamp(1.25rem, 3vw, 2.5rem); text-align: center;">
          <div style="font-size: 3.5rem; margin-bottom: 1rem;">📖</div>
          <h2 style="font-size: 1.5rem; margin-bottom: 0.75rem;">Tra từ tiếng Trung hoặc tiếng Việt</h2>
          <p class="text-secondary" style="max-width: 520px; margin: 0 auto 1.5rem;">
            Hệ thống hỗ trợ tra cứu chữ Hán giản thể và phồn thể, phân tích giải nghĩa chi tiết bằng tiếng Việt, phiên âm quốc tế IPA và phát âm audio thực tế.
          </p>

          <div style="display: flex; justify-content: center; gap: 0.75rem; flex-wrap: wrap;">
            <span class="search-pill-label" style="align-self: center;">Thử ngay:</span>
            @foreach(['你好', '谢谢', '高兴', '喜欢', '大学', '工作', '时间'] as $demoWord)
              <a href="{{ url('/dictionary?word=' . urlencode($demoWord)) }}" class="search-pill hanzi" style="font-size: 0.95rem;">
                {{ $demoWord }}
              </a>
            @endforeach
          </div>
        </div>
      </div>

      <!-- Quick Recent & Tips Sidebar -->
      <div>
        <div class="card" style="padding: 1.5rem; margin-bottom: 1.5rem;">
          <h3 style="font-size: 1.05rem; margin-bottom: 1rem; display: flex; align-items: center; justify-content: space-between;">
            <span>Lịch sử tra cứu gần đây</span>
            <button type="button" class="btn btn-ghost btn-sm text-muted" id="btn-clear-history" style="font-size: 0.75rem; padding: 0.2rem 0.5rem;">Xóa</button>
          </h3>
          <div id="history-container" style="display: flex; flex-direction: column; gap: 0.5rem;">
            <!-- Rendered by JS -->
            <p class="text-muted" style="font-size: 0.85rem;" id="history-empty">Chưa có lịch sử tra từ.</p>
          </div>
        </div>

        <div class="card" style="padding: 1.5rem; background: var(--color-primary-light); border-color: transparent;">
          <h3 style="font-size: 1rem; color: var(--color-primary); margin-bottom: 0.5rem;">💡 Mẹo tra từ điển hiệu quả</h3>
          <p style="font-size: 0.875rem; color: var(--text-secondary); line-height: 1.6;">
            Bạn có thể sao chép trực tiếp từ trong đoạn văn tiếng Trung để tra cứu. Sử dụng nút phát âm audio để nghe cách đọc chuẩn và lưu từ khó vào sổ tay để ôn lại sau.
          </p>
        </div>
      </div>
    </div>

  @elseif(empty($data['results']) && (!$matches || $matches->total() === 0))
    @auth
      <section data-dictionary-translation="{{ route('vocabulary.translation', [], false) }}"
               data-lookup-url="{{ route('dictionary.index', [], false) }}"
               data-word="{{ $word }}" data-direction="{{ $direction }}">
        <p class="text-secondary" role="status">Đang tra cứu bản dịch…</p>
        <div class="skeleton" data-loading aria-hidden="true" style="height:1rem; width:65%; margin-top:.5rem;"></div>
        <button type="button" class="btn btn-outline btn-sm" style="display:none;">Thử lại</button>
        @if($direction === 'zh-vi')
          <div data-translation-details hidden></div>
        @else
          <div class="dictionary-match-grid" data-translation-results></div>
          <template>
            <a class="card card-hover dictionary-match">
              <strong class="hanzi" lang="zh" data-hanzi></strong>
              <span class="text-secondary" data-pinyin></span>
              <p data-meaning></p>
            </a>
          </template>
        @endif
      </section>
    @else
      <div class="state-box">
        <p class="text-secondary">{{ empty($error) ? 'Chưa tìm thấy “'.$word.'” trong từ điển. ' : '' }}Đăng nhập để xem bản dịch gợi ý.</p>
        <a class="btn btn-outline btn-sm" href="{{ route('login', ['return_to' => request()->getRequestUri()]) }}">Đăng nhập</a>
      </div>
    @endauth

  @elseif(isset($data) && !empty($data['results']))
    @include('pages.dictionary.word-details', ['data' => $data])
  @endif

  @if(empty($data['results']) && $matches && $matches->total() > 0)
    <section class="dictionary-matches" aria-label="Kết quả tra từ">
      <h2>{{ $matches->total() }} {{ $direction === 'vi-zh' ? 'từ tiếng Trung có nghĩa khớp với' : 'từ có chứa' }} “{{ $word }}”</h2>
      <div class="dictionary-match-grid">
        @foreach($matches as $match)
          <a href="{{ route('dictionary.index', ['word' => $match->simplified, 'detail' => 1]) }}" class="card card-hover dictionary-match">
            <span class="hanzi">{{ $match->simplified }}</span>
            <span class="text-secondary">{{ $match->pinyin }}</span>
            @foreach($match->partsOfSpeech as $type)
              <span class="badge badge-pos">{{ $type->name }}</span>
            @endforeach
            <div class="text-secondary">{{ $match->meanings->pluck('definition_vi')->filter()->unique()->implode('; ') }}</div>
          </a>
        @endforeach
      </div>
      @if($matches->hasPages())
        <nav class="dictionary-pagination" aria-label="Trang kết quả">
          @if($matches->previousPageUrl())<a class="btn btn-secondary btn-sm" href="{{ $matches->previousPageUrl() }}">← Trang trước</a>@endif
          <span>Trang {{ $matches->currentPage() }} / {{ $matches->lastPage() }}</span>
          @if($matches->nextPageUrl())<a class="btn btn-secondary btn-sm" href="{{ $matches->nextPageUrl() }}">Trang sau →</a>@endif
        </nav>
      @endif
    </section>
  @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const requestWithRetry = async (url, data, status) => {
    const request = () => window.HoaNguAccount.request(url, 'POST', data);
    try {
      return await request();
    } catch (error) {
      if (!error.retryable) throw error;
      status.textContent = 'Đang tự động thử lại…';
      await new Promise(resolve => setTimeout(resolve, 350));
      return request();
    }
  };

  const initRelatedWords = panel => {
    const { relatedUrl, lookupUrl, word, pinyin, definition, level } = panel.dataset;
    const list = panel.querySelector('[data-related-list]');
    const status = panel.querySelector('[role="status"]');
    const retry = panel.querySelector('button');
    const template = panel.querySelector('template');
    const knownWords = Array.from(list.querySelectorAll('[data-related-word]'), item => item.dataset.relatedWord);

    const load = async () => {
      retry.style.display = 'none';
      status.textContent = 'Đang tìm thêm từ liên quan…';
      try {
        const { related_words } = await requestWithRetry(relatedUrl, {
          word, pinyin, definition, level: Number(level), known_words: knownWords,
        }, status);
        const seen = new Set([word, ...knownWords]);
        related_words.forEach(entry => {
          const hanzi = entry.hanzi.trim();
          if (seen.has(hanzi) || seen.size >= 9) return;
          seen.add(hanzi);
          const row = template.content.cloneNode(true);
          const link = row.querySelector('a');
          link.href = `${lookupUrl}?word=${encodeURIComponent(hanzi)}&detail=1`;
          row.querySelector('[data-hanzi]').textContent = hanzi;
          row.querySelector('[data-pinyin]').textContent = entry.pinyin;
          row.querySelector('[data-meaning]').textContent = entry.meaning_vi;
          list.appendChild(row);
        });
        status.textContent = seen.size > 1 ? '' : 'Chưa tìm thấy từ liên quan.';
      } catch (error) {
        status.textContent = 'Chưa tải được thêm từ liên quan.';
        retry.style.display = '';
      }
    };
    retry.addEventListener('click', load);
    load();
  };

  const loadExplanation = async panel => {
    const { aiExplanation, word, pinyin, definition, level, state } = panel.dataset;
    if (state === 'loading' || state === 'loaded') return;

    const retry = panel.querySelector('button');
    const status = panel.querySelector('[role="status"]');
    const content = panel.querySelector('[data-explanation-content]');
    const loading = panel.querySelector('[data-loading]');
    panel.dataset.state = 'loading';
    retry.style.display = 'none';
    loading.hidden = false;
    status.textContent = 'Đang tải giải thích…';

    try {
      const { explanation } = await requestWithRetry(aiExplanation, { word, pinyin, definition, level: Number(level) }, status);
      content.querySelector('[data-explanation-meaning]').textContent = explanation.meaning;
      content.querySelector('[data-explanation-usage]').textContent = explanation.usage;
      content.hidden = false;
      panel.dataset.state = 'loaded';
      status.textContent = '';
    } catch (error) {
      panel.dataset.state = 'error';
      status.textContent = error.message.startsWith('Tính năng giải nghĩa AI ')
        ? error.message.replace(' AI ', ' ') : 'Chưa tải được giải thích. Vui lòng thử lại.';
      retry.style.display = '';
    } finally {
      loading.hidden = true;
    }
  };

  const loadExamples = async panel => {
    const { aiExamples, word, pinyin, definition, level, state } = panel.dataset;
    if (state === 'loading' || state === 'loaded') return;

    const status = panel.querySelector('[role="status"]');
    const retry = panel.querySelector('button');
    const list = panel.querySelector('[data-example-list]');
    const template = panel.querySelector('template');
    const loading = panel.querySelector('[data-loading]');
    panel.dataset.state = 'loading';
    retry.style.display = 'none';
    loading.hidden = false;
    status.textContent = 'Đang tải câu ví dụ…';

    try {
      const { examples } = await requestWithRetry(aiExamples, { word, pinyin, definition, level: Number(level) }, status);
      list.replaceChildren(...examples.map(example => {
        const row = template.content.cloneNode(true);
        row.querySelector('[data-sentence-cn]').textContent = example.sentence_cn;
        row.querySelector('[data-sentence-pinyin]').textContent = example.pinyin;
        row.querySelector('[data-sentence-vi]').textContent = example.sentence_vi;
        const audio = row.querySelector('.btn-audio');
        audio.dataset.word = example.sentence_cn;
        audio.setAttribute('aria-label', 'Nghe câu ví dụ ' + example.sentence_cn);
        return row;
      }));
      panel.dataset.state = 'loaded';
      status.textContent = '';
    } catch (error) {
      panel.dataset.state = 'error';
      status.textContent = error.message.startsWith('Tính năng ví dụ AI ')
        ? error.message.replace(' AI ', ' ') : 'Chưa tải được câu ví dụ. Vui lòng thử lại.';
      retry.style.display = '';
    } finally {
      loading.hidden = true;
    }
  };

  const initDictionaryResult = result => {
    const tabButtons = Array.from(result.querySelectorAll('.tab-btn'));
    const tabPanes = result.querySelectorAll('.tab-pane');
    const explanation = result.querySelector('[data-ai-explanation]');
    const examples = result.querySelector('[data-ai-examples]');
    if (explanation) explanation.querySelector('button').addEventListener('click', () => loadExplanation(explanation));
    if (examples) examples.querySelector('button').addEventListener('click', () => loadExamples(examples));

    tabButtons.forEach(btn => {
      const targetPane = document.getElementById(btn.dataset.tab);
      btn.addEventListener('click', () => {
        tabButtons.forEach(button => button.classList.toggle('active', button === btn));
        tabPanes.forEach(pane => pane.style.display = pane === targetPane ? 'block' : 'none');
        const explanationLoad = explanation && targetPane.contains(explanation) && !explanation.dataset.state
          ? loadExplanation(explanation) : undefined;
        if (examples && !examples.dataset.state && ('prefetchExamples' in btn.dataset || targetPane.contains(examples))) {
          return loadExamples(examples);
        }
        return explanationLoad;
      });
    });
    const initialTab = tabButtons.find(btn => window.location.hash === '#' + btn.dataset.tab)
      || tabButtons.find(btn => btn.classList.contains('active'));
    if (initialTab) initialTab.click();
  };

  const initNotebookButton = () => {
    const saveBtn = document.getElementById('btn-save-notebook');
    if (!saveBtn || !window.HoaNguNotebook) return;

    const currentWord = saveBtn.getAttribute('data-word');
    const updateSaveBtnState = () => {
      const isSaved = window.HoaNguNotebook.isSaved(currentWord);
      const icon = document.getElementById('save-icon');
      const text = document.getElementById('save-text');
      if (isSaved) {
        if (icon) icon.textContent = '★';
        if (text) text.textContent = 'Đã lưu trong sổ tay';
        saveBtn.classList.remove('btn-outline');
        saveBtn.classList.add('btn-primary');
      } else {
        if (icon) icon.textContent = '☆';
        if (text) text.textContent = 'Lưu vào sổ tay';
        saveBtn.classList.add('btn-outline');
        saveBtn.classList.remove('btn-primary');
      }
    };

    updateSaveBtnState();

    saveBtn.addEventListener('click', async () => {
      await window.HoaNguNotebook.toggle(currentWord, saveBtn.dataset.pinyin, saveBtn.dataset.definition);
      updateSaveBtnState();
    });
  };

  const initDictionaryDetails = root => {
    root.querySelectorAll('[data-dictionary-result]').forEach(initDictionaryResult);
    root.querySelectorAll('[data-related-url]').forEach(initRelatedWords);
    initNotebookButton();
  };
  initDictionaryDetails(document);

  document.querySelectorAll('[data-dictionary-translation]').forEach(panel => {
    const { dictionaryTranslation, lookupUrl, word, direction } = panel.dataset;
    const status = panel.querySelector('[role="status"]');
    const loading = panel.querySelector('[data-loading]');
    const retry = panel.querySelector('button');
    const list = panel.querySelector('[data-translation-results]');
    const details = panel.querySelector('[data-translation-details]');
    const template = panel.querySelector('template');

    const load = async () => {
      retry.style.display = 'none';
      loading.hidden = false;
      status.textContent = 'Đang tra cứu bản dịch…';
      try {
        const { translations, details_html } = await requestWithRetry(dictionaryTranslation, {
          word, direction, ...(details ? { include_details: true } : {}),
        }, status);
        if (details && details_html) {
          details.innerHTML = details_html;
          details.hidden = false;
          initDictionaryDetails(details);
        } else if (list) {
          list.replaceChildren(...translations.map(({ hanzi, pinyin, meaning_vi }) => {
            const row = template.content.cloneNode(true);
            row.querySelector('a').href = `${lookupUrl}?word=${encodeURIComponent(hanzi.trim())}&detail=1`;
            row.querySelector('[data-hanzi]').textContent = hanzi;
            row.querySelector('[data-pinyin]').textContent = pinyin;
            row.querySelector('[data-meaning]').textContent = meaning_vi;
            return row;
          }));
        }
        status.textContent = translations.length ? 'Bản dịch gợi ý' : 'Chưa tìm được bản dịch phù hợp. Hãy kiểm tra từ khóa.';
      } catch (error) {
        status.textContent = error.message.startsWith('Tính năng tra cứu AI ')
          ? error.message.replace(' AI ', ' ') : 'Chưa tải được bản dịch. Vui lòng thử lại.';
        retry.style.display = '';
      } finally {
        loading.hidden = true;
      }
    };
    retry.addEventListener('click', load);
    load();
  });

  // Render search history in sidebar
  const historyContainer = document.getElementById('history-container');
  const historyEmpty = document.getElementById('history-empty');
  const clearHistoryBtn = document.getElementById('btn-clear-history');

  if (historyContainer && window.dictionaryService) {
    const renderHistory = () => {
      const history = window.dictionaryService.getHistory();
      if (history.length > 0) {
        if (historyEmpty) historyEmpty.style.display = 'none';
        historyContainer.innerHTML = history.slice(0, 8).map(w => `
          <a href="/dictionary?word=${encodeURIComponent(w)}" class="card-hover" style="display: flex; align-items: center; justify-content: space-between; padding: 0.5rem 0.75rem; border-radius: var(--radius-md); background: var(--bg-surface-subtle); text-decoration: none;">
            <span class="hanzi" style="font-weight: 700; color: var(--text-primary);">${w}</span>
            <span class="text-muted" style="font-size: 0.75rem;">Tra từ →</span>
          </a>
        `).join('');
      } else {
        if (historyEmpty) historyEmpty.style.display = 'block';
        historyContainer.innerHTML = '<p class="text-muted" style="font-size: 0.85rem;">Chưa có lịch sử tra từ.</p>';
      }
    };

    renderHistory();

    if (clearHistoryBtn) {
      clearHistoryBtn.addEventListener('click', () => {
        window.dictionaryService.clearHistory();
        renderHistory();
      });
    }
  }
});
</script>
@endpush
