<!DOCTYPE html>
<html lang="vi" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  
  <title>@yield('title', 'Nền Tảng Học Tiếng Trung & Tra Từ Điển Thông Minh Cho Người Việt')</title>
  <meta name="description" content="@yield('meta_description', 'Tra cứu từ điển Trung - Việt chuẩn xác, học từ vựng HSK 1-6, ôn tập Flashcard 3D thông minh và luyện tập ngữ pháp tiếng Trung miễn phí.')">
  
  <!-- Preconnect Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- Compiled CSS -->
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <link rel="stylesheet" href="{{ asset('css/dialog.css') }}">
  @stack('styles')
</head>
<body>
  <!-- Header -->
  @include('components.header')

  <!-- Main Content -->
  <main class="main-content">
    @yield('content')
  </main>

  <!-- Footer -->
  @include('components.footer')

  <!-- Toast Notification Container -->
  <div id="toast-container" class="toast-container" aria-live="polite"></div>

  @php
    $accountData = [
      'authenticated' => auth()->check(),
      'words' => auth()->check() ? \App\Models\PersonalNotebook::savedWordsFor(auth()->id()) : [],
      'notebooks' => auth()->check() ? auth()->user()->personalNotebooks()->orderBy('name')->get(['id', 'name']) : [],
    ];
  @endphp
  @auth
    @include('components.personal-notebook-dialog')
  @endauth
  <script type="application/json" id="account-data">@json($accountData)</script>
  <!-- Compiled JS -->
  <script src="{{ asset('js/app.js') }}"></script>
  <script src="{{ asset('js/dialog.js') }}"></script>
  @stack('scripts')
</body>
</html>
