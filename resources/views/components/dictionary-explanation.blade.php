@props(['word', 'pinyin' => '', 'definition' => '', 'level' => 0, 'contentId', 'explanation' => null])

<div class="meaning-item"
     @if($explanation === null)
     data-ai-explanation="{{ route('vocabulary.explanation', [], false) }}"
     data-word="{{ $word }}"
     data-pinyin="{{ mb_substr($pinyin, 0, 255) }}"
     data-definition="{{ mb_substr($definition, 0, 500) }}"
     data-level="{{ max(0, min(6, (int) $level)) }}"
     @endif>
  @if($explanation === null)
    <p class="text-secondary" role="status"></p>
    <div class="skeleton" data-loading aria-hidden="true" hidden style="height:1rem; width:85%; margin-top:.5rem;"></div>
    <button type="button" class="btn btn-outline btn-sm" aria-controls="{{ $contentId }}" style="display:none;">Thử lại</button>
  @endif
  <div id="{{ $contentId }}" data-explanation-content @if($explanation === null) hidden @endif style="overflow-wrap:anywhere;">
    <h3 class="meaning-def">Nghĩa của từ</h3>
    <p data-explanation-meaning>{{ $explanation['meaning'] ?? '' }}</p>
    <h3 class="meaning-def" style="margin-top:.75rem;">Cách dùng</h3>
    <p data-explanation-usage>{{ $explanation['usage'] ?? '' }}</p>
  </div>
</div>
