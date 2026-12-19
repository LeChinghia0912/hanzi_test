@props(['sentence' => '', 'pinyin' => '', 'translation' => '', 'partsOfSpeech' => []])

<div class="meaning-item" style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; overflow-wrap:anywhere;">
  <div style="min-width:0;">
    @foreach($partsOfSpeech as $pos)
      <span class="badge badge-pos">{{ $pos }}</span>
    @endforeach
    <p class="example-hanzi hanzi" lang="zh" data-sentence-cn>{{ $sentence }}</p>
    <p class="text-secondary" data-sentence-pinyin>{{ $pinyin }}</p>
    <p data-sentence-vi>{{ $translation }}</p>
  </div>
  <x-audio-button :word="$sentence" lang="zh" title="Nghe câu ví dụ" />
</div>
