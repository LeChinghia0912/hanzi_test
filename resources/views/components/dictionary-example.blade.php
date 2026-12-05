@props(['sentence' => '', 'pinyin' => '', 'translation' => ''])

<div class="meaning-item" style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; overflow-wrap:anywhere;">
  <div style="min-width:0;">
    <p class="example-hanzi hanzi" lang="zh" data-sentence-cn>{{ $sentence }}</p>
    <p class="text-secondary" data-sentence-pinyin>{{ $pinyin }}</p>
    <p data-sentence-vi>{{ $translation }}</p>
  </div>
  <x-audio-button :word="$sentence" lang="zh" />
</div>
