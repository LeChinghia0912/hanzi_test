@extends('layouts.app')
@section('title', 'Nhập từ vựng — Quản trị')
@push('styles')
<meta name="robots" content="noindex,nofollow">
<link rel="stylesheet" href="{{ asset('css/admin-vocabulary.css') }}">
@endpush
@section('content')
<div class="container vocabulary-admin">
  <div class="admin-heading">
    <div><span class="admin-eyebrow">QUẢN TRỊ NỘI DUNG</span><h1>Nhập từ vựng</h1><p>Thêm từng mục từ hoặc nhập bộ từ vựng từ Excel.</p></div>
    <div class="admin-heading-actions">
      <a class="btn btn-primary" href="#manual-import">Nhập tay</a>
      <a class="btn btn-secondary" href="{{ url('/hsk') }}">Xem kho HSK</a>
    </div>
  </div>
  @if(session('status'))<div class="admin-notice" role="status">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="admin-notice admin-error" role="alert"><strong>Chưa thể tiếp tục</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  <div class="admin-upload-grid">
    <section class="admin-panel" aria-labelledby="upload-title">
      <h2 id="upload-title">Tải lên bộ từ vựng</h2><p class="admin-secondary">Chọn file, kiểm tra bản xem trước rồi mới lưu vào hệ thống.</p>
      <form method="POST" action="{{ route('admin.vocabulary.preview') }}" enctype="multipart/form-data" data-import-form>
        @csrf
        <label class="admin-file" for="excel-file"><strong>Chọn file Excel (.xlsx)</strong><span>Tối đa 5 MB · 5.000 dòng từ vựng</span><input id="excel-file" type="file" name="file" accept=".xlsx" required aria-describedby="file-help"></label>
        <p id="file-help" class="admin-secondary">Chỉ các sheet có đủ cột từ vựng, Pinyin và nghĩa được nhận diện.</p>
        <div class="admin-fields"><div><label for="collection-title">Tên bộ từ vựng</label><input id="collection-title" name="title" maxlength="200" value="{{ old('title', $import->title ?? 'Ôn tập HSK 3') }}" required></div><div><label for="hsk-level">Cấp độ</label><select id="hsk-level" name="level">@foreach(range(1, 6) as $level)<option value="{{ $level }}" {{ (int) old('level', $import->level ?? 3) === $level ? 'selected' : '' }}>HSK {{ $level }}</option>@endforeach</select></div></div>
        <button type="submit" class="btn btn-primary" data-busy-label="Đang đọc Excel…">Phân tích và xem trước</button>
      </form>
    </section>
    <aside class="admin-panel admin-guide"><h2>Dữ liệu sẽ được lấy</h2><dl><dt>TỪ VỰNG / CHỮ HÁN</dt><dd>Chữ Hán trong từ điển</dd><dt>PINYIN / PHIÊN ÂM</dt><dd>Phiên âm có dấu</dd><dt>ĐÁP ÁN CHÍNH XÁC / NGHĨA</dt><dd>Nghĩa tiếng Việt</dd></dl><div class="admin-guide-note">Bỏ qua STT, NHẬP ĐÁP ÁN, KẾT QUẢ đúng/sai và các cột phụ.</div><p>Hệ thống bỏ qua từ đã có trong từ điển. Chỉ từ mới được thêm vào bộ học theo tên và cấp độ đã chọn.</p></aside>
  </div>
  @if($import)
    <section class="admin-panel admin-preview" aria-labelledby="preview-title">
      <div class="admin-heading"><div><span class="admin-eyebrow">{{ $import->imported_at ? 'ĐÃ XỬ LÝ' : 'BẢN XEM TRƯỚC' }} · HSK {{ $import->level }}</span><h2 id="preview-title">{{ $import->title }}</h2><p class="admin-secondary">{{ $import->filename }}</p></div>@if($import->imported_at && $import->result['notebook_id'])<a href="{{ url('/hsk/'.$import->level) }}" class="btn btn-primary">Mở bộ học HSK {{ $import->level }}</a>@endif</div>
      @php($payload = $import->payload)
      @php($newCount = $import->imported_at ? $import->result['created'] : count($payload['words']) - count($existing))
      <div class="admin-stats"><div><strong>{{ $payload['total_rows'] }}</strong><span>Dòng dữ liệu</span></div><div><strong>{{ count($payload['words']) }}</strong><span>Từ sau khi gộp</span></div><div><strong>{{ $newCount }}</strong><span>{{ $import->imported_at ? 'Từ đã tạo mới' : 'Từ mới dự kiến' }}</span></div><div><strong>{{ count($payload['errors']) }}</strong><span>Dòng cần sửa</span></div></div>
      @if($import->imported_at)
        <div class="admin-notice" role="status">
          Đã xử lý {{ $import->result['total'] }} từ. Tạo {{ $newCount }} từ mới và thêm {{ $import->result['meanings'] }} nghĩa.
          @if(isset($import->result['skipped']))
            Bỏ qua {{ $import->result['skipped'] }} từ đã có.
          @else
            Dùng lại {{ $import->result['existing'] }} từ có sẵn.
          @endif
        </div>
      @else
        <p class="admin-secondary">Bản xem trước có hiệu lực 2 giờ. Bỏ qua {{ count($existing) }} từ đã có trong từ điển.</p>
      @endif
      <p class="admin-secondary">@foreach($payload['sheets'] as $sheet){{ $sheet['name'] }}: {{ $sheet['recognized'] ? $sheet['rows'].' dòng' : 'bỏ qua' }}{{ !$loop->last ? ' · ' : '' }}@endforeach</p>
      @if($payload['errors'])<div class="admin-notice admin-error" role="alert"><strong>Sửa các dòng sau trong Excel rồi tải lại. Chưa có từ nào được nhập.</strong><ul>@foreach($payload['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
      @if($payload['warnings'])<details class="admin-warnings" open><summary>{{ count($payload['warnings']) }} lưu ý khi đọc file</summary><ul>@foreach($payload['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach</ul></details>@endif
      <div class="admin-table-tools"><label for="preview-search">Tìm trong bản xem trước</label><input id="preview-search" type="search" placeholder="Nhập chữ Hán, Pinyin hoặc nghĩa…"><span id="preview-count" aria-live="polite"></span></div>
      <div class="admin-table-wrap" tabindex="0" role="region" aria-label="Danh sách từ vựng trong file"><table class="admin-table"><thead><tr><th scope="col">Nguồn</th><th scope="col">Chữ Hán</th><th scope="col">Pinyin</th><th scope="col">Nghĩa tiếng Việt</th>@unless($import->imported_at)<th scope="col">Thao tác</th>@endunless</tr></thead><tbody id="preview-rows">@foreach($payload['words'] as $item)<tr><td>{{ $item['location'] }}</td><td class="admin-hanzi" lang="zh">{{ $item['word'] }}</td><td>{{ $item['pinyin'] }}</td><td>{{ implode('; ', $item['meanings']) }}</td>@unless($import->imported_at)<td><span class="admin-tag">{{ in_array($item['word'], $existing, true) ? 'Bỏ qua vì đã có' : 'Tạo mới' }}</span></td>@endunless</tr>@endforeach</tbody></table></div>
      <p id="preview-empty" hidden>Không tìm thấy từ phù hợp.</p>
      <div class="admin-pagination" id="preview-pagination" hidden><button type="button" class="btn btn-secondary" id="preview-prev">Trang trước</button><span id="preview-page" aria-live="polite"></span><button type="button" class="btn btn-secondary" id="preview-next">Trang sau</button></div>
      @unless($import->imported_at)
      <div class="admin-commit">
        @if($newCount)
          <p>Thêm từ mới vào bộ HSK {{ $import->level }}.</p>
          <form method="POST" action="{{ route('admin.vocabulary.import', $import->id) }}" data-import-form>
            @csrf
            <button class="btn btn-primary" type="submit" data-busy-label="Đang lưu dữ liệu…" {{ $payload['errors'] || $import->expires_at->isPast() ? 'disabled' : '' }}>Nhập {{ $newCount }} từ mới</button>
          </form>
        @elseif(!$payload['errors'])
          <p>Tất cả từ trong file đã có trong từ điển.</p>
        @endif
        @if($import->expires_at->isPast())<p class="admin-error-text">Bản xem trước hết hạn. Vui lòng tải lại file.</p>@endif
      </div>
      @endunless
    </section>
  @endif
  <section id="manual-import" class="admin-panel admin-manual" aria-labelledby="manual-title" tabindex="-1">
    <h2 id="manual-title">Nhập tay</h2>
    <p class="admin-secondary" id="manual-help">Nhập chữ Hán rồi điền các mục bạn đã biết. Khi lưu, AI sẽ bổ sung các mục còn trống nếu tìm được.</p>
    @if(session('manual_status'))
      <div class="admin-notice" role="status">
        {{ session('manual_status') }}
        <a href="{{ route('dictionary.index', ['word' => session('manual_word'), 'detail' => 1]) }}">Xem mục từ</a>
        @if(session('manual_hsk_level'))
          <a href="{{ url('/hsk/'.session('manual_hsk_level')) }}">Xem bộ HSK {{ session('manual_hsk_level') }}</a>
        @endif
      </div>
    @endif
    @php($manual = array_filter(session()->getOldInput(), 'is_string'))
    <form method="POST" action="{{ route('admin.vocabulary.manual') }}" aria-describedby="manual-help" data-import-form>
      @csrf
      <div class="admin-fields admin-manual-fields">
        <div>
          <label for="manual-word">Từ vựng / Chữ Hán</label>
          <input id="manual-word" name="word" value="{{ $manual['word'] ?? '' }}" maxlength="100" placeholder="Ví dụ: 联系" required>
        </div>
        <div>
          <label for="manual-hsk-level">Cấp độ HSK</label>
          <select id="manual-hsk-level" name="hsk_level" required>
            <option value="">Chọn cấp độ</option>
            @foreach(range(1, 6) as $level)
              <option value="{{ $level }}" {{ (int) ($manual['hsk_level'] ?? 0) === $level ? 'selected' : '' }}>HSK {{ $level }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label for="manual-pinyin">Pinyin</label>
          <input id="manual-pinyin" name="pinyin" value="{{ $manual['pinyin'] ?? '' }}" maxlength="150" placeholder="Ví dụ: liánxì">
        </div>
        <div>
          <label for="manual-definition">Nghĩa tiếng Việt</label>
          <textarea id="manual-definition" name="definition" rows="2" maxlength="1500" placeholder="Ví dụ: liên hệ">{{ $manual['definition'] ?? '' }}</textarea>
        </div>
        <div>
          <label for="manual-examples">Câu ví dụ <span>(tùy chọn)</span></label>
          <textarea id="manual-examples" name="examples" rows="4" maxlength="8000" aria-describedby="manual-examples-help">{{ $manual['examples'] ?? '' }}</textarea>
          <p class="admin-secondary" id="manual-examples-help">Mỗi dòng một câu tiếng Trung. Có thể thêm pinyin và bản dịch theo mẫu <code>请联系我。 | Qǐng liánxì wǒ. | Hãy liên hệ với tôi.</code></p>
        </div>
        <div>
          <label for="manual-related">Các từ liên quan <span>(tùy chọn)</span></label>
          <textarea id="manual-related" name="related_words" rows="4" maxlength="1200" placeholder="联络, 沟通" aria-describedby="manual-related-help">{{ $manual['related_words'] ?? '' }}</textarea>
          <p class="admin-secondary" id="manual-related-help">Cách nhau bằng dấu phẩy hoặc xuống dòng.</p>
        </div>
      </div>
      <button type="submit" class="btn btn-primary" data-busy-label="Đang bổ sung dữ liệu và lưu…">Lưu từ vựng</button>
    </form>
  </section>
  <section class="admin-panel"><h2>Lịch sử nhập Excel</h2><p class="admin-secondary">10 lần nhập thành công gần nhất.</p>@forelse($history as $entry)<a class="admin-history" href="{{ route('admin.vocabulary', ['preview' => $entry->id]) }}"><span><strong>{{ $entry->title }}</strong><span>{{ $entry->filename }}</span></span><span>HSK {{ $entry->level }} · {{ $entry->result['total'] }} từ</span></a>@empty<p>Chưa có lần nhập nào. Bắt đầu bằng cách chọn một file Excel ở trên.</p>@endforelse</section>
</div>
@endsection
@push('scripts')<script src="{{ asset('js/admin-vocabulary.js') }}" defer></script>@endpush
