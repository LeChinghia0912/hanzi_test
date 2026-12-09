@foreach($labels as $label)
  @php($abbreviation = \App\Models\PartOfSpeech::abbreviation($label))
  <span class="badge badge-pos word-hero-pos" data-part-of-speech="{{ mb_strtolower($label) }}">
    @if($abbreviation)
      <span class="word-hero-pos-code" aria-hidden="true">{{ $abbreviation }}</span>
    @endif
    {{ $label }}
  </span>
@endforeach
