@extends('layouts.app')
@section('title', 'Tài khoản & Tiến độ học — HoaNgữ')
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
  <p class="text-secondary">Số từ bạn đánh dấu “Đã nhớ” trong Flashcards của từng bộ HSK.</p>
  <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 240px), 1fr)); gap:16px; margin:20px 0 32px;">
    @foreach ($levels as $item)
      <a href="{{ url('/flashcards?source=hsk&level='.$item['level']) }}" class="card" style="padding:20px;">
        <h3>HSK {{ $item['level'] }}</h3>
        <p>{{ $item['remembered'] }} / {{ $item['total'] }} từ đã nhớ</p>
        <progress value="{{ $item['remembered'] }}" max="{{ max(1, $item['total']) }}" style="width:100%;" aria-label="Tiến độ HSK {{ $item['level'] }}"></progress>
      </a>
    @endforeach
  </div>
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
