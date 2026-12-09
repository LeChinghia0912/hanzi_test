@extends('layouts.app')
@section('title', 'Tài khoản & Tiến độ học')
@section('content')
<div class="container" style="padding: 40px 20px;">
  <h1>Tài khoản & Tiến độ học</h1>
  <p>Xin chào, {{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
  <div style="display:flex; gap:16px; flex-wrap:wrap; margin:24px 0;">
    <a class="btn btn-primary" href="{{ url('/notebooks') }}">Sổ tay · {{ $savedCount }} từ</a>
    <a class="btn btn-secondary" href="{{ url('/flashcards') }}">Học Flashcards</a>
    <a class="btn btn-secondary" href="{{ url('/practice') }}">Luyện tập</a>
  </div>
  <h2>Tiến độ HSK</h2>
  <p class="text-secondary">Số từ đã nhớ trong mỗi bộ HSK, tính cả những từ bạn đánh dấu ở sổ tay hoặc bộ khác.</p>
  <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 240px), 1fr)); gap:16px; margin:20px 0 32px;">
    @foreach ($levels as $item)
      <a href="{{ url('/flashcards?source=hsk&level='.$item['level']) }}" class="card" style="padding:20px;">
        <h3>HSK {{ $item['level'] }}</h3>
        <p>{{ $item['remembered'] }} / {{ $item['total'] }} từ đã nhớ</p>
        <progress value="{{ $item['remembered'] }}" max="{{ max(1, $item['total']) }}" style="width:100%;" aria-label="Tiến độ HSK {{ $item['level'] }}"></progress>
      </a>
    @endforeach
  </div>
  <section aria-labelledby="memory-heading" style="margin-bottom:2.5rem;">
    <h2 id="memory-heading">Từ vựng đã học của tôi</h2>
    <p class="text-secondary" style="margin:.5rem 0 1rem;">Trạng thái mới nhất bạn đã đánh dấu trong Flashcard, được lưu riêng theo từng bộ từ.</p>
    <form method="GET" action="{{ url()->current() }}" style="display:flex; flex-wrap:wrap; gap:1rem; align-items:flex-end; margin-bottom:1rem;">
      <div>
        <label for="memory-filter" style="display:block; margin-bottom:.35rem;">Trạng thái</label>
        <select id="memory-filter" name="memory" class="btn btn-secondary">
          <option value="all" {{ $memory === 'all' ? 'selected' : '' }}>Tất cả đã học</option>
          <option value="remembered" {{ $memory === 'remembered' ? 'selected' : '' }}>Đã nhớ</option>
          <option value="forgotten" {{ $memory === 'forgotten' ? 'selected' : '' }}>Chưa nhớ</option>
        </select>
      </div>
      <div>
        <label for="memory-level" style="display:block; margin-bottom:.35rem;">Bộ từ</label>
        <select id="memory-level" name="memory_level" class="btn btn-secondary">
          <option value="">Tất cả bộ từ</option>
          <option value="0" {{ (string) $memoryLevel === '0' ? 'selected' : '' }}>Sổ tay / từ riêng</option>
          @foreach(range(1, 6) as $level)
            <option value="{{ $level }}" {{ (string) $memoryLevel === (string) $level ? 'selected' : '' }}>HSK {{ $level }}</option>
          @endforeach
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Lọc từ vựng</button>
    </form>
    <p style="margin-bottom:1rem;" role="status">
      <strong style="color:var(--color-success);">Đã nhớ: {{ $memoryCounts['remembered'] }}</strong>
      · <strong style="color:var(--color-danger);">Chưa nhớ: {{ $memoryCounts['forgotten'] }}</strong>
      <span class="text-secondary"> · Trong bộ từ đã chọn</span>
    </p>
    <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(min(100%, 260px),1fr)); gap:1rem;">
      @forelse($memoryWords as $item)
        <article class="card" style="padding:1.25rem;">
          <div style="display:flex; flex-wrap:wrap; gap:.5rem; margin-bottom:.75rem;">
            <span class="badge badge-pos">{{ $item->level ? 'HSK '.$item->level : 'Sổ tay / từ riêng' }}</span>
            <span class="badge" style="background:var(--color-{{ $item->remembered ? 'success' : 'danger' }}-light); color:var(--color-{{ $item->remembered ? 'success' : 'danger' }});">{{ $item->remembered ? 'Đã nhớ' : 'Chưa nhớ' }}</span>
          </div>
          <a class="hanzi" href="{{ url('/dictionary?word='.urlencode($item->word)) }}" style="font-size:1.75rem; font-weight:700; overflow-wrap:anywhere;">{{ $item->word }}</a>
          @if($item->pinyin)<p class="text-primary">{{ $item->pinyin }}</p>@endif
          @if($item->definition)<p style="margin-top:.5rem;">{{ $item->definition }}</p>@endif
          <p class="text-secondary" style="font-size:.8rem; margin-top:1rem;">Cập nhật {{ \Carbon\Carbon::parse($item->updated_at)->format('d/m/Y H:i') }}</p>
        </article>
      @empty
        <p class="state-box" style="grid-column:1/-1;">Chưa có từ thuộc nhóm này. Hãy học Flashcard và đánh dấu Đã nhớ / Chưa nhớ để lưu vào tài khoản.</p>
      @endforelse
    </div>
    @if($memoryWords->hasPages())
      <nav aria-label="Phân trang từ vựng" style="display:flex; flex-wrap:wrap; align-items:center; gap:1rem; margin-top:1rem;">
        @if($memoryWords->previousPageUrl())<a class="btn btn-secondary" href="{{ $memoryWords->previousPageUrl() }}#memory-heading">← Trang trước</a>@endif
        <span>Trang {{ $memoryWords->currentPage() }} / {{ $memoryWords->lastPage() }} · {{ $memoryWords->total() }} từ</span>
        @if($memoryWords->nextPageUrl())<a class="btn btn-secondary" href="{{ $memoryWords->nextPageUrl() }}#memory-heading">Trang sau →</a>@endif
      </nav>
    @endif
  </section>
  <h2>Lịch sử luyện tập</h2>
  <div style="display:grid; gap:12px; margin-top:16px;">
    @forelse ($results as $result)
      <div class="card" style="padding:16px;">HSK {{ $result->level }} · {{ $result->correct }}/{{ $result->total }} câu đúng ({{ round($result->correct / $result->total * 100) }}%) · {{ \Carbon\Carbon::parse($result->created_at)->format('d/m/Y H:i') }}</div>
    @empty
      <p class="text-secondary">Bạn chưa có bài luyện tập nào. Hoàn thành một bài để xem kết quả tại đây.</p>
    @endforelse
  </div>
  <div style="display:flex; gap:16px; margin-top:20px;">
    @if ($results->previousPageUrl()) <a href="{{ $results->previousPageUrl() }}">← Mới hơn</a> @endif
    @if ($results->nextPageUrl()) <a href="{{ $results->nextPageUrl() }}">Cũ hơn →</a> @endif
  </div>
  <form method="POST" action="{{ url('/logout') }}" style="margin-top:24px;">@csrf<button class="btn btn-secondary" type="submit">Đăng xuất</button></form>
</div>
@endsection
