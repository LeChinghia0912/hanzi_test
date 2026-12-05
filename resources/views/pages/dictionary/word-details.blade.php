@php
  $allRelations = collect($data['results'])->pluck('relations')->collapse()->all();
  $relatedWords = collect($allRelations)->pluck('related_word')->filter()
    ->map(fn ($hanzi) => ['hanzi' => $hanzi, 'pinyin' => '', 'meaning_vi' => ''])
    ->concat($data['related'] ?? [])->reject(fn ($entry) => $entry['hanzi'] === $data['word'])
    ->unique('hanzi')->take(8)->values();
  $loadRelated = auth()->check() && $relatedWords->count() < 5 && preg_match('/\p{Han}/u', $data['word']);
@endphp
<div class="dict-main">
    @foreach($data['results'] as $resultIdx => $result)
      @php
        $tabSuffix = $loop->first ? '' : '-' . $loop->iteration;
      @endphp
      <section class="dictionary-entry" data-dictionary-result>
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
        @if($loop->first)
          <div class="dictionary-actions" role="group" aria-label="Thao tác nhanh">
            <button type="button" class="btn btn-outline btn-sm" id="btn-save-notebook" data-word="{{ $data['word'] }}" data-pinyin="{{ $result['pinyin'] ?? '' }}" data-definition="{{ implode('; ', array_column($result['meanings'] ?? [], 'definition')) }}">
              <span id="save-icon">⭐</span>
              <span id="save-text">Lưu vào sổ tay</span>
            </button>
            <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $data['word'] }}">📋 Sao chép chữ Hán</button>
            <a href="{{ url('/flashcards?source=single&word=' . urlencode($data['word'])) }}" class="btn btn-secondary btn-sm">🎴 Luyện Flashcard</a>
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
                  <a href="{{ route('dictionary.index', ['word' => $link, 'detail' => 1]) }}" class="search-pill" style="font-size: 0.8rem; padding: 0.15rem 0.6rem;">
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
            <x-dictionary-explanation :word="$data['word']" :pinyin="$result['pinyin'] ?? ''"
              :definition="implode('; ', array_column($result['meanings'] ?? [], 'definition'))"
              :level="$result['hsk_level'] ?? 0" :content-id="'word-explanation'.$tabSuffix" />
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
            <a href="{{ route('dictionary.index', ['word' => $rel['related_word'], 'detail' => 1]) }}" class="card card-hover" style="padding: 1rem; text-decoration: none; display: flex; align-items: center; justify-content: space-between;">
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
</div>

@if($relatedWords->isNotEmpty() || $loadRelated)
  <section class="dictionary-matches" aria-labelledby="dictionary-related-title"
    @if($loadRelated)
      data-related-url="{{ route('vocabulary.related', [], false) }}"
      data-lookup-url="{{ route('dictionary.index', [], false) }}"
      data-word="{{ $data['word'] }}"
      data-pinyin="{{ mb_substr($data['results'][0]['pinyin'] ?? '', 0, 255) }}"
      data-definition="{{ mb_substr(implode('; ', array_column($data['results'][0]['meanings'] ?? [], 'definition')), 0, 500) }}"
      data-level="{{ max(0, min(6, (int) ($data['results'][0]['hsk_level'] ?? 0))) }}"
    @endif>
    <h2 id="dictionary-related-title">Các từ liên quan</h2>
    <div class="dictionary-match-grid" data-related-list>
      @foreach($relatedWords as $entry)
        <a href="{{ route('dictionary.index', ['word' => $entry['hanzi'], 'detail' => 1]) }}" class="card card-hover dictionary-match" data-related-word="{{ $entry['hanzi'] }}">
          <span class="hanzi" lang="zh">{{ $entry['hanzi'] }}</span>
          <span class="text-secondary">{{ $entry['pinyin'] }}</span>
          <div class="text-secondary">{{ $entry['meaning_vi'] }}</div>
        </a>
      @endforeach
    </div>
    @if($loadRelated)
      <p class="text-secondary" role="status">Đang tìm thêm từ liên quan…</p>
      <button type="button" class="btn btn-outline btn-sm" style="display:none;">Thử lại</button>
      <template>
        <a class="card card-hover dictionary-match" data-related-word>
          <span class="hanzi" lang="zh" data-hanzi></span>
          <span class="text-secondary" data-pinyin></span>
          <div class="text-secondary" data-meaning></div>
        </a>
      </template>
    @endif
  </section>
@endif
