@extends('layouts.app')

@section('title', !empty($word) ? 'Tra từ: ' . $word . ' — ' : 'Từ Điển Trung - Việt Chuẩn Xác — ')
@section('meta_description', !empty($word) ? 'Tra cứu nghĩa, phát âm, ví dụ và chữ Hán cho từ ' . $word . ' trên từ điển .' : 'Tra cứu từ điển tiếng Trung - Việt với đầy đủ phát âm, giải nghĩa chuẩn, câu ví dụ và liên kết từ liên quan.')

@section('content')
<div style="background: var(--bg-surface-subtle); padding: 2rem 0; border-bottom: 1px solid var(--border-subtle);">
  <div class="container">
    <div style="max-width: 780px; margin: 0 auto;">
      <h1 style="font-size: 1.6rem; text-align: center; margin-bottom: 1rem;">
        Từ Điển <span class="text-primary">Trung — Việt</span>
      </h1>
      <x-search-box :value="$word ?? ''" placeholder="Nhập chữ Hán cần tra (vd: 你好, 学习, 朋友)..." />
    </div>
  </div>
</div>

<div class="container" style="padding-top: 2rem; padding-bottom: 4rem;">
  @if($matches && $matches->total() > 0)
    <section aria-label="Các từ chứa chữ tìm kiếm" style="margin-bottom:2rem;">
      <h2 style="font-size:1.25rem; margin-bottom:1rem;">{{ $matches->total() }} từ có chứa “{{ $word }}”</h2>
      <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 240px), 1fr)); gap:1rem;">
        @foreach($matches as $match)
          <a href="{{ url('/dictionary?word=' . urlencode($match->simplified)) }}" class="card card-hover" style="padding:1rem;">
            <span class="hanzi" style="font-size:1.5rem; color:var(--text-primary);">{{ $match->simplified }}</span>
            <span style="display:block;">{{ $match->pinyin }}</span>
            @foreach($match->partsOfSpeech as $type)
              <span class="badge badge-pos">{{ $type->name }}</span>
            @endforeach
            <span style="display:block; color:var(--text-secondary);">{{ $match->meanings->pluck('definition_vi')->filter()->unique()->implode('; ') }}</span>
          </a>
        @endforeach
      </div>
      @if($matches->hasPages())
        <nav aria-label="Trang kết quả" style="display:flex; gap:1rem; align-items:center; margin-top:1rem;">
          @if($matches->previousPageUrl())<a class="btn btn-secondary btn-sm" href="{{ $matches->previousPageUrl() }}">← Trang trước</a>@endif
          <span>Trang {{ $matches->currentPage() }} / {{ $matches->lastPage() }}</span>
          @if($matches->nextPageUrl())<a class="btn btn-secondary btn-sm" href="{{ $matches->nextPageUrl() }}">Trang sau →</a>@endif
        </nav>
      @endif
    </section>
  @endif
  @if(!empty($error))
    <div class="state-box" style="border-color: var(--color-danger); background: var(--color-danger-light); color: var(--color-danger); margin-bottom: 2rem;">
      <div class="state-box-icon">⚠️</div>
      <h3 style="color: var(--color-danger); margin-bottom: 0.5rem;">Không thể tra cứu</h3>
      <p>{{ $error }}</p>
      <a href="{{ url('/dictionary') }}" class="btn btn-secondary btn-sm" style="margin-top: 1rem;">Quay lại</a>
    </div>
  @endif

  @if(empty($word))
    <!-- EMPTY STATE: Haven't searched yet -->
    <div class="dictionary-welcome-grid">
      <div>
        <div class="card" style="padding: clamp(1.25rem, 3vw, 2.5rem); text-align: center;">
          <div style="font-size: 3.5rem; margin-bottom: 1rem;">📖</div>
          <h2 style="font-size: 1.5rem; margin-bottom: 0.75rem;">Nhập chữ Hán vào ô tìm kiếm để bắt đầu tra từ</h2>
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

  @elseif(isset($data) && empty($data['exists']))
    <!-- 404 STATE: Word not found in API -->
    <div class="state-box" style="margin: 2rem auto; max-width: 650px;">
      <div class="state-box-icon">🔍</div>
      <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem;">Không tìm thấy mục từ "{{ $word }}"</h2>
      <p class="text-secondary" style="margin-bottom: 1.5rem; max-width: 480px;">
        Từ này hiện chưa có dữ liệu trong kho từ điển. Vui lòng kiểm tra lại chính tả hoặc thử các từ đồng nghĩa khác.
      </p>
      <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; justify-content: center;">
        <a href="{{ url('/dictionary') }}" class="btn btn-secondary btn-sm">Tra từ khác</a>
        <a href="{{ url('/dictionary?word=' . urlencode('你好')) }}" class="btn btn-primary btn-sm">Thử từ "你好"</a>
      </div>
    </div>

  @elseif(isset($data) && !empty($data['results']))
    <!-- 2-COLUMN RESULTS LAYOUT -->
    <div class="dict-layout">
      <!-- LEFT SIDEBAR: Words, Related, Shortcuts -->
      <aside class="dict-sidebar">
        <!-- Quick Actions Card -->
        <div class="card" style="padding: 1.25rem;">
          <h4 style="font-size: 0.95rem; margin-bottom: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">
            Thao tác nhanh
          </h4>
          <div style="display: flex; flex-direction: column; gap: 0.5rem;">
            <button type="button" class="btn btn-outline" style="width: 100%; justify-content: flex-start;" id="btn-save-notebook" data-word="{{ $data['word'] }}" data-pinyin="{{ $data['results'][0]['pinyin'] ?? '' }}" data-definition="{{ implode('; ', array_column($data['results'][0]['meanings'] ?? [], 'definition')) }}">
              <span id="save-icon">⭐</span>
              <span id="save-text">Lưu vào sổ tay</span>
            </button>
            <button type="button" class="btn btn-secondary" style="width: 100%; justify-content: flex-start;" data-copy="{{ $data['word'] }}">
              <span>📋</span>
              <span>Sao chép chữ Hán</span>
            </button>
            <a href="{{ url('/flashcards?source=single&word=' . urlencode($data['word'])) }}" class="btn btn-secondary" style="width: 100%; justify-content: flex-start;">
              <span>🎴</span>
              <span>Luyện Flashcard từ này</span>
            </a>
          </div>
        </div>

        <!-- Related words (Relations) -->
        @php
          $allRelations = [];
          foreach($data['results'] as $res) {
            if (!empty($res['relations'])) {
              foreach($res['relations'] as $rel) {
                $allRelations[] = $rel;
              }
            }
          }
        @endphp

        @if(!empty($allRelations))
          <div class="card" style="padding: 1.25rem;">
            <h4 style="font-size: 0.95rem; margin-bottom: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">
              Từ liên quan & phái sinh ({{ count($allRelations) }})
            </h4>
            <div style="display: flex; flex-direction: column; gap: 0.5rem; max-height: 400px; overflow-y: auto;">
              @foreach($allRelations as $rel)
                <a href="{{ url('/dictionary?word=' . urlencode($rel['related_word'])) }}" class="card-hover" style="display: flex; align-items: center; justify-content: space-between; padding: 0.5rem 0.75rem; border-radius: var(--radius-md); background: var(--bg-surface-subtle); text-decoration: none;">
                  <span class="hanzi" style="font-size: 1.15rem; font-weight: 700; color: var(--text-primary);">
                    {{ $rel['related_word'] }}
                  </span>
                  <span class="badge badge-pos" style="font-size: 0.7rem;">
                    {{ $rel['relation_type'] ?? 'Liên quan' }}
                  </span>
                </a>
              @endforeach
            </div>
          </div>
        @endif
      </aside>

      <!-- RIGHT MAIN CONTENT: Details, Pronunciations, Meanings -->
      <main class="dict-main">
        @foreach($data['results'] as $resultIdx => $result)
          @php
            $tabSuffix = $loop->first ? '' : '-' . $loop->iteration;
          @endphp
          <section data-dictionary-result style="display:flex; flex-direction:column; gap:1.5rem;">
          <div class="word-hero-card">
            <!-- Header of Word Hero -->
            <div class="word-hero-header">
              <div>
                <h1 class="word-hero-hanzi hanzi" style="margin-bottom: 0.25rem;">
                  {{ $data['word'] }}
                </h1>
                
                @if(!empty($result['pinyin']))
                  <div class="word-hero-pinyin" style="font-size: 1.5rem; font-weight: 700; color: var(--color-primary); margin-bottom: 0.35rem;">
                    {{ $result['pinyin'] }}
                  </div>
                @endif

                <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.25rem; flex-wrap: wrap;">
                  @if(!empty($result['hsk_level']))
                    <span class="badge badge-hsk-{{ $result['hsk_level'] }}">HSK {{ $result['hsk_level'] }}</span>
                  @endif

                  @if(!empty($result['sino_vietnamese']))
                    <span class="badge" style="background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; text-transform: none;">
                      Hán-Việt: <strong>{{ ucfirst($result['sino_vietnamese']) }}</strong>
                    </span>
                  @endif

                  <span class="badge badge-primary">{{ $result['lang_name'] ?? 'Tiếng Trung' }}</span>
                  <span class="badge badge-pos">Kho từ vựng </span>
                </div>
              </div>

              <!-- Audio button -->
              <div style="display: flex; align-items: center; gap: 0.75rem;">
                <x-audio-button :word="$data['word']" lang="zh" />
              </div>
            </div>

            <!-- Pronunciations & IPA breakdown -->
            @if(!empty($result['pronunciations']))
              <div style="margin-top: 1rem;">
                <div style="font-size: 0.85rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.4rem;">
                  Phiên âm ngữ âm (IPA)
                </div>
                <div class="word-pronounce-box">
                  @php
                    // Filter Mandarin first
                    $mandarinP = array_filter($result['pronunciations'], fn($p) => ($p['region'] ?? '') === 'Mandarin');
                    $otherP = array_filter($result['pronunciations'], fn($p) => ($p['region'] ?? '') !== 'Mandarin');
                  @endphp

                  @if(!empty($mandarinP))
                    @foreach($mandarinP as $mp)
                      <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                        <span class="badge badge-primary" style="font-size: 0.7rem;">Quan Thoại</span>
                        <code class="ipa-text">{{ $mp['ipa'] }}</code>
                      </div>
                    @endforeach
                  @endif

                  @if(!empty($otherP))
                    @foreach(array_slice($otherP, 0, 4) as $op)
                      <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                        <span class="badge badge-pos" style="font-size: 0.7rem;">{{ $op['region'] ?? 'Phương ngữ' }}</span>
                        <code class="ipa-text">{{ $op['ipa'] }}</code>
                      </div>
                    @endforeach
                  @endif
                </div>
              </div>
            @endif
          </div>

          <!-- Tabs Nav -->
          <div class="tabs-nav" role="tablist">
            <button type="button" class="tab-btn active" data-tab="tab-meanings{{ $tabSuffix }}">
              📖 Giải nghĩa chi tiết ({{ count($result['meanings'] ?? []) }})
            </button>
            <button type="button" class="tab-btn" data-tab="tab-examples{{ $tabSuffix }}">
              💬 Câu ví dụ
            </button>
            @if(!empty($allRelations))
              <button type="button" class="tab-btn" data-tab="tab-relations{{ $tabSuffix }}">
                🔗 Từ phái sinh & liên quan
              </button>
            @endif
          </div>

          <!-- TAB CONTENT 1: Meanings -->
          <div id="tab-meanings{{ $tabSuffix }}" class="tab-pane active">
            @if(!empty($result['meanings']))
              @foreach($result['meanings'] as $mIdx => $m)
                <div class="meaning-item">
                  <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.5rem; flex-wrap: wrap;">
                    <span style="font-weight: 800; color: var(--color-primary); font-size: 1rem;">
                      {{ $mIdx + 1 }}.
                    </span>
                    @if(!empty($m['pos']))
                      <span class="badge badge-pos">{{ $m['pos'] }}</span>
                    @endif
                    @if(!empty($m['sub_pos']))
                      <span class="badge badge-pos">{{ $m['sub_pos'] }}</span>
                    @endif
                  </div>

                  <div class="meaning-def">
                    {{ $m['definition'] }}
                  </div>

                  @if(!empty($m['example']))
                    <div class="meaning-example">
                      <div class="example-hanzi hanzi">
                        {{ $m['example'] }}
                      </div>
                      <div style="margin-top: 0.35rem; display: flex; align-items: center; gap: 0.5rem;">
                        <x-audio-button :word="$m['example']" lang="zh" />
                        <span class="text-muted" style="font-size: 0.8rem;">Nghe ví dụ</span>
                      </div>
                    </div>
                  @endif

                  @if(!empty($m['links']))
                    <div style="margin-top: 0.75rem; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; font-size: 0.85rem;">
                      <span class="text-muted">Từ khóa liên kết:</span>
                      @foreach($m['links'] as $link)
                        <a href="{{ url('/dictionary?word=' . urlencode($link)) }}" class="search-pill" style="font-size: 0.8rem; padding: 0.15rem 0.6rem;">
                          {{ $link }}
                        </a>
                      @endforeach
                    </div>
                  @endif
                </div>
              @endforeach
            @else
              <div class="state-box">
                <p class="text-muted">Chưa có giải nghĩa chi tiết cho mục từ này.</p>
              </div>
            @endif

            @if(preg_match('/\p{Han}/u', $data['word']))
              @auth
                <div class="meaning-item" data-ai-explanation="{{ route('vocabulary.explanation', [], false) }}"
                     data-word="{{ $data['word'] }}"
                     data-pinyin="{{ mb_substr($result['pinyin'] ?? '', 0, 255) }}"
                     data-definition="{{ mb_substr(implode('; ', array_column($result['meanings'] ?? [], 'definition')), 0, 500) }}"
                     data-level="{{ max(0, min(6, (int) ($result['hsk_level'] ?? 0))) }}">
                  <p class="text-secondary" role="status">Đang tải giải thích…</p>
                  <div class="skeleton" data-loading aria-hidden="true" style="height:1rem; width:85%; margin-top:.5rem;"></div>
                  <button type="button" class="btn btn-outline btn-sm" aria-controls="word-explanation{{ $tabSuffix }}" style="display:none;">Thử lại</button>
                  <div id="word-explanation{{ $tabSuffix }}" data-explanation-content hidden style="overflow-wrap:anywhere;">
                    <h3 class="meaning-def">Nghĩa của từ</h3>
                    <p data-explanation-meaning></p>
                    <h3 class="meaning-def" style="margin-top:.75rem;">Cách dùng</h3>
                    <p data-explanation-usage></p>
                  </div>
                </div>
              @else
                <div class="meaning-item">
                  <a class="btn btn-outline btn-sm" href="{{ route('login', ['return_to' => request()->getRequestUri() . '#tab-meanings' . $tabSuffix]) }}">Đăng nhập để xem giải thích</a>
                </div>
              @endauth
            @endif
          </div>

          <!-- TAB CONTENT 2: Examples -->
          <div id="tab-examples{{ $tabSuffix }}" class="tab-pane" style="display: none;">
            @php
              $examples = array_filter($result['meanings'] ?? [], fn($m) => !empty($m['example']));
            @endphp
            @if(!empty($examples))
              @foreach($examples as $ex)
                <div class="meaning-item">
                  <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem;">
                    <div>
                      <div class="example-hanzi hanzi" style="font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem;">
                        {{ $ex['example'] }}
                      </div>
                      <div class="text-secondary" style="font-size: 0.95rem;">
                        Ngữ cảnh: {{ $ex['definition'] }}
                      </div>
                    </div>
                    <x-audio-button :word="$ex['example']" lang="zh" />
                  </div>
                </div>
              @endforeach
            @elseif(preg_match('/\p{Han}/u', $data['word']))
              @auth
                <div data-ai-examples="{{ route('vocabulary.examples', [], false) }}"
                     data-word="{{ $data['word'] }}"
                     data-pinyin="{{ mb_substr($result['pinyin'] ?? '', 0, 255) }}"
                     data-definition="{{ mb_substr(implode('; ', array_column($result['meanings'] ?? [], 'definition')), 0, 500) }}"
                     data-level="{{ max(0, min(6, (int) ($result['hsk_level'] ?? 0))) }}">
                  <p class="text-secondary" role="status" style="margin-bottom:.75rem;"></p>
                  <div class="skeleton" data-loading aria-hidden="true" hidden style="height:1rem; width:65%; margin-bottom:.75rem;"></div>
                  <button type="button" class="btn btn-outline btn-sm" style="display:none;">Thử lại</button>
                  <div data-example-list></div>
                  <template>
                    <div class="meaning-item" style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; overflow-wrap:anywhere;">
                      <div style="min-width:0;">
                        <p class="example-hanzi hanzi" lang="zh" data-sentence-cn></p>
                        <p class="text-secondary" data-sentence-pinyin></p>
                        <p data-sentence-vi></p>
                      </div>
                      <x-audio-button word="" lang="zh" />
                    </div>
                  </template>
                </div>
              @else
                <div class="state-box">
                  <p class="text-muted">Đăng nhập để xem thêm câu ví dụ cho từ này.</p>
                  <a class="btn btn-outline btn-sm" href="{{ route('login', ['return_to' => request()->getRequestUri() . '#tab-examples' . $tabSuffix]) }}">Đăng nhập</a>
                </div>
              @endauth
            @else
              <div class="state-box">
                <div class="state-box-icon">💬</div>
                <p class="text-muted">Chưa có câu ví dụ riêng cho từ này.</p>
              </div>
            @endif
          </div>

          <!-- TAB CONTENT 3: Relations -->
          @if(!empty($allRelations))
            <div id="tab-relations{{ $tabSuffix }}" class="tab-pane" style="display: none;">
              <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem;">
                @foreach($allRelations as $rel)
                  <a href="{{ url('/dictionary?word=' . urlencode($rel['related_word'])) }}" class="card card-hover" style="padding: 1rem; text-decoration: none; display: flex; align-items: center; justify-content: space-between;">
                    <span class="hanzi" style="font-size: 1.2rem; font-weight: 700; color: var(--text-primary);">
                      {{ $rel['related_word'] }}
                    </span>
                    <span class="badge badge-pos">{{ $rel['relation_type'] ?? 'Liên quan' }}</span>
                  </a>
                @endforeach
              </div>
            </div>
          @endif
          </section>
        @endforeach
      </main>
    </div>
  @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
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
      const { explanation } = await window.HoaNguAccount.request(aiExplanation, 'POST', { word, pinyin, definition, level: Number(level) });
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
      const { examples } = await window.HoaNguAccount.request(aiExamples, 'POST', { word, pinyin, definition, level: Number(level) });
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

  document.querySelectorAll('[data-dictionary-result]').forEach(result => {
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
        if (explanation && targetPane.contains(explanation) && !explanation.dataset.state) return loadExplanation(explanation);
        if (examples && targetPane.contains(examples) && !examples.dataset.state) return loadExamples(examples);
      });
    });
    const initialTab = tabButtons.find(btn => window.location.hash === '#' + btn.dataset.tab)
      || tabButtons.find(btn => btn.classList.contains('active'));
    if (initialTab) initialTab.click();
  });

  // Notebook save/toggle logic
  const saveBtn = document.getElementById('btn-save-notebook');
  if (saveBtn && window.HoaNguNotebook) {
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
  }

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
