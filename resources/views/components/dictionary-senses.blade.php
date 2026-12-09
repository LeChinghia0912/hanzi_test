<h2 class="meaning-def dictionary-senses-heading">{{ $examplesOnly ? 'Ví dụ theo từ loại' : 'Từ loại và cách dùng' }}</h2>
@foreach(collect($senses)->groupBy(fn ($sense) => mb_strtolower(trim($sense['part_of_speech']))) as $group)
  <section class="meaning-item dictionary-sense-group">
    <h3 class="badge badge-pos">{{ $group->first()['part_of_speech'] }}</h3>
    @foreach($group as $sense)
      <div class="dictionary-sense">
        <div class="dictionary-sense-title">
          <h4>{{ $sense['meaning'] }}</h4>
          <span class="text-secondary">{{ $sense['pinyin'] }}</span>
        </div>
        @if($examplesOnly)
          @foreach($sense['examples'] as $example)
            <x-dictionary-example :sentence="$example['sentence_cn']" :pinyin="$example['pinyin']" :translation="$example['sentence_vi']" />
          @endforeach
        @else
          <dl class="dictionary-sense-notes">
            <div>
              <dt>Cách dùng</dt>
              <dd>{{ $sense['usage'] }}</dd>
            </div>
            <div>
              <dt>Cấu trúc thường gặp</dt>
              <dd>{{ $sense['pattern'] }}</dd>
            </div>
          </dl>
        @endif
      </div>
    @endforeach
  </section>
@endforeach
