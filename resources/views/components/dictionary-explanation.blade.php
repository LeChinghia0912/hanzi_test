@props(['word', 'pinyin' => '', 'definition' => '', 'level' => 0, 'contentId', 'explanation' => null, 'examplesOnly' => false, 'tabId'])

@php
  $senses = $explanation['senses'] ?? [];
  $canLoad = $senses === [] && preg_match('/\p{Han}/u', $word);
  $showLegacy = !$examplesOnly && $senses === [] && !empty($explanation['meaning']);
@endphp
<div class="dictionary-explanation"
     @if($canLoad && auth()->check())
     data-ai-explanation="{{ route('vocabulary.explanation', [], false) }}"
     data-word="{{ $word }}"
     data-pinyin="{{ mb_substr($pinyin, 0, 255) }}"
     data-definition="{{ mb_substr($definition, 0, 5000) }}"
     data-level="{{ max(0, min(6, (int) $level)) }}"
     data-explanation-view="{{ $examplesOnly ? 'examples_html' : 'usage_html' }}"
     @endif>
  @if($canLoad)
    @auth
      <p class="text-secondary" role="status"></p>
      <div class="skeleton" data-loading aria-hidden="true" hidden style="height:1rem; width:85%; margin-top:.5rem;"></div>
      <button type="button" class="btn btn-outline btn-sm" data-retry-explanation aria-controls="{{ $contentId }}" hidden>Thử lại</button>
    @else
      <a class="btn btn-outline btn-sm" href="{{ route('login', ['return_to' => request()->getRequestUri() . '#' . $tabId]) }}">
        {{ $examplesOnly ? 'Đăng nhập để xem ví dụ theo từ loại' : 'Đăng nhập để xem cách dùng theo từ loại' }}
      </a>
    @endauth
  @endif
  <div id="{{ $contentId }}" data-explanation-content @if($senses === [] && !$showLegacy) hidden @endif>
    @if($senses !== [])
      @include('components.dictionary-senses', ['senses' => $senses, 'examplesOnly' => $examplesOnly])
    @elseif($showLegacy)
      <div class="meaning-item">
        <h3 class="meaning-def">Nghĩa của từ</h3>
        <p>{{ $explanation['meaning'] }}</p>
        <h3 class="meaning-def">Cách dùng</h3>
        <p>{{ $explanation['usage'] }}</p>
      </div>
    @endif
  </div>
</div>
