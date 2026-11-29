@extends('layouts.app')

@section('title', 'Luyện Tập Flashcard Tiếng Trung 3D — HoaNgữ')
@section('meta_description', 'Ôn tập từ vựng tiếng Trung tương tác bằng Flashcard 3D, hỗ trợ phím tắt, phát âm chuẩn và phản xạ ghi nhớ mặt chữ Hán.')

@section('content')
<div style="background: var(--bg-surface-subtle); padding: 2.5rem 0; border-bottom: 1px solid var(--border-subtle); text-align: center;">
  <div class="container">
    <div style="max-width: 620px; margin: 0 auto;">
      <span class="badge badge-primary" style="margin-bottom: 0.5rem;">Phương pháp ghi nhớ phản xạ</span>
      <h1 style="font-size: 2rem;">Ôn Tập Từ Vựng Flashcard</h1>
      <p class="text-secondary" style="font-size: 0.95rem; margin-top: 0.25rem;">
        Lật thẻ hai chiều để rèn luyện trí nhớ nhận diện mặt chữ Hán, phát âm và nghĩa tiếng Việt.
      </p>
    </div>
  </div>
</div>

<div class="container" style="padding: 2.5rem 1.25rem 4rem;">
  <!-- CONTROLS & SOURCE SELECTION -->
  <div id="flashcard-setup" class="card" style="max-width: 580px; margin: 0 auto; padding: 2rem;">
    <h3 style="font-size: 1.25rem; margin-bottom: 1.25rem; text-align: center;">Chọn bộ thẻ muốn học</h3>

    <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.75rem;">
      @foreach($decks as $key => $deck)
      <label class="card card-hover" style="padding: 1rem; display: flex; align-items: center; gap: 0.75rem; cursor: pointer;">
        <input type="radio" name="deck_source" value="{{ $key }}" {{ $key === 'hsk2' ? 'checked' : '' }}>
        <div>
          <div style="font-weight: 700;">Bộ từ vựng {{ strtoupper($key) }}</div>
          <div class="text-secondary" style="font-size: 0.85rem;">{{ count($deck) }} từ vựng</div>
        </div>
      </label>
      @endforeach

      <label class="card card-hover" style="padding: 1rem; display: flex; align-items: center; gap: 0.75rem; cursor: pointer;">
        <input type="radio" name="deck_source" value="notebook">
        <div>
          <div style="font-weight: 700; color: var(--text-primary);">Sổ tay từ vựng của tôi</div>
          <div class="text-muted" style="font-size: 0.85rem;" id="notebook-deck-count">Đang tải số từ...</div>
        </div>
      </label>
    </div>

    <button type="button" class="btn btn-primary btn-lg" id="btn-start-deck" style="width: 100%;">
      Bắt đầu luyện tập ngay →
    </button>
  </div>

  <!-- STUDY SCREEN (Hidden initially) -->
  <div id="flashcard-study" style="display: none; max-width: 600px; margin: 0 auto;">
    <!-- Progress Indicator -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; font-size: 0.9rem;">
      <span class="text-muted">Tiến độ bài học:</span>
      <span style="font-weight: 700; color: var(--color-primary);" id="study-progress-text">1 / 10 thẻ</span>
    </div>

    <!-- Progress Bar -->
    <div style="width: 100%; height: 6px; background: var(--bg-surface-subtle); border-radius: 999px; overflow: hidden; margin-bottom: 1.5rem;">
      <div id="study-progress-bar" style="height: 100%; width: 10%; background: var(--color-primary); transition: width 0.3s ease;"></div>
    </div>

    <!-- 3D FLIP CARD -->
    <div class="flashcard-container">
      <div class="flashcard" id="the-flashcard" title="Bấm vào thẻ hoặc nhấn Space để lật">
        <!-- Front Side: Hanzi -->
        <div class="flashcard-face flashcard-front">
          <span class="badge badge-pos" style="position: absolute; top: 1.25rem; left: 1.25rem;">Mặt trước (Chữ Hán)</span>
          <div class="flashcard-hanzi hanzi" id="card-front-hanzi">
            你好
          </div>
          <p class="text-muted" style="font-size: 0.85rem; margin-top: 1rem;">
            👆 Bấm vào thẻ để xem phiên âm & giải nghĩa
          </p>
        </div>

        <!-- Back Side: Pinyin, Definition, Audio -->
        <div class="flashcard-face flashcard-back">
          <span class="badge badge-primary" style="position: absolute; top: 1.25rem; left: 1.25rem;">Mặt sau (Giải nghĩa)</span>
          
          <div class="hanzi" id="card-back-hanzi" style="font-size: 2.25rem; font-weight: 800; margin-bottom: 0.25rem;">
            你好
          </div>
          <div id="card-back-pinyin" style="font-size: 1.25rem; font-weight: 700; color: var(--color-primary); margin-bottom: 1rem;">
            nǐ hǎo
          </div>

          <div id="card-back-definition" style="font-size: 1.15rem; font-weight: 600; color: var(--text-primary); margin-bottom: 1.5rem; max-width: 440px;">
            Xin chào; chào.
          </div>

          <div>
            <button type="button" class="btn btn-outline btn-sm btn-audio" id="card-back-audio" data-word="你好" data-lang="zh">
              🔊 Nghe phát âm
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ACTION BUTTONS -->
    <div style="display: flex; justify-content: center; gap: 1rem; margin-top: 2rem;">
      <button type="button" class="btn btn-secondary btn-lg" id="btn-card-hard" style="flex: 1; border-color: var(--color-danger); color: var(--color-danger);">
        ✕ Chưa nhớ (←)
      </button>
      <button type="button" class="btn btn-ghost btn-lg" id="btn-card-flip" style="flex: 0 0 auto;">
        🔄 Lật (Space)
      </button>
      <button type="button" class="btn btn-primary btn-lg" id="btn-card-good" style="flex: 1; background: var(--color-success); border-color: var(--color-success);">
        ✓ Đã nhớ (→)
      </button>
    </div>

    <div style="text-align: center; margin-top: 1.5rem;">
      <button type="button" class="btn btn-ghost btn-sm text-muted" id="btn-exit-study">
        Dừng bài học
      </button>
    </div>
  </div>

  <!-- FINISH SCREEN -->
  <div id="flashcard-finish" class="card" style="display: none; max-width: 520px; margin: 2rem auto; padding: 2.5rem; text-align: center;">
    <div style="font-size: 3.5rem; margin-bottom: 0.75rem;">🎉</div>
    <h2 style="font-size: 1.75rem; margin-bottom: 0.5rem;">Hoàn thành buổi luyện tập!</h2>
    <p class="text-secondary" style="margin-bottom: 1.5rem;">
      Bạn đã hoàn thành toàn bộ các thẻ trong phiên học này.
    </p>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
      <div class="card" style="padding: 1.25rem; background: var(--color-success-light);">
        <div style="font-size: 2rem; font-weight: 800; color: var(--color-success);" id="finish-good-count">0</div>
        <div style="font-size: 0.85rem; font-weight: 600; color: var(--color-success);">Đã nhớ</div>
      </div>
      <div class="card" style="padding: 1.25rem; background: var(--color-danger-light);">
        <div style="font-size: 2rem; font-weight: 800; color: var(--color-danger);" id="finish-hard-count">0</div>
        <div style="font-size: 0.85rem; font-weight: 600; color: var(--color-danger);">Cần ôn lại</div>
      </div>
    </div>

    <div style="display: flex; gap: 0.75rem; justify-content: center;">
      <button type="button" class="btn btn-primary" id="btn-restart-deck">Học lại bộ này</button>
      <button type="button" class="btn btn-secondary" id="btn-back-setup">Chọn bộ khác</button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  // Built-in sets
  const builtInDecks = @json($decks);

  // State
  let currentDeck = [];
  let currentIndex = 0;
  let goodCount = 0;
  let hardCount = 0;
  let currentLevel = 0;
  let savingCard = false;

  // DOM Elements
  const setupScreen = document.getElementById('flashcard-setup');
  const studyScreen = document.getElementById('flashcard-study');
  const finishScreen = document.getElementById('flashcard-finish');

  const flashcardEl = document.getElementById('the-flashcard');
  const frontHanzi = document.getElementById('card-front-hanzi');
  const backHanzi = document.getElementById('card-back-hanzi');
  const backPinyin = document.getElementById('card-back-pinyin');
  const backDef = document.getElementById('card-back-definition');
  const backAudio = document.getElementById('card-back-audio');

  const progressText = document.getElementById('study-progress-text');
  const progressBar = document.getElementById('study-progress-bar');

  const btnStart = document.getElementById('btn-start-deck');
  const btnFlip = document.getElementById('btn-card-flip');
  const btnHard = document.getElementById('btn-card-hard');
  const btnGood = document.getElementById('btn-card-good');
  const btnExit = document.getElementById('btn-exit-study');
  const btnRestart = document.getElementById('btn-restart-deck');
  const btnBackSetup = document.getElementById('btn-back-setup');

  const notebookCountLabel = document.getElementById('notebook-deck-count');
  if (notebookCountLabel && window.HoaNguNotebook) {
    const list = window.HoaNguNotebook.getAll();
    notebookCountLabel.textContent = `${list.length} từ đã lưu trong sổ tay`;
  }

  // Check URL params for direct card practice
  const urlParams = new URLSearchParams(window.location.search);
  const sourceParam = urlParams.get('source');
  const wordParam = urlParams.get('word');

  const startWithDeck = (deck, level = 0) => {
    currentLevel = level;
    if (!deck || deck.length === 0) {
      alert('Bộ từ này hiện chưa có dữ liệu. Hãy thêm từ vào sổ tay trước!');
      return;
    }
    currentDeck = [...deck];
    currentIndex = 0;
    goodCount = 0;
    hardCount = 0;

    setupScreen.style.display = 'none';
    finishScreen.style.display = 'none';
    studyScreen.style.display = 'block';

    renderCurrentCard();
  };

  const renderCurrentCard = () => {
    if (currentIndex >= currentDeck.length) {
      // Finished
      studyScreen.style.display = 'none';
      finishScreen.style.display = 'block';
      document.getElementById('finish-good-count').textContent = goodCount;
      document.getElementById('finish-hard-count').textContent = hardCount;
      return;
    }

    flashcardEl.classList.remove('flipped');
    const card = currentDeck[currentIndex];

    frontHanzi.textContent = card.word;
    backHanzi.textContent = card.word;
    backPinyin.textContent = card.pinyin || '';
    backDef.textContent = card.definition || 'Chưa có giải nghĩa chi tiết.';
    backAudio.setAttribute('data-word', card.word);

    // Update Progress
    const total = currentDeck.length;
    progressText.textContent = `${currentIndex + 1} / ${total} thẻ`;
    progressBar.style.width = `${((currentIndex + 1) / total) * 100}%`;
  };

  const flipCard = () => {
    flashcardEl.classList.toggle('flipped');
  };

  flashcardEl.addEventListener('click', flipCard);
  btnFlip.addEventListener('click', flipCard);

  const rateCard = async remembered => {
    if (savingCard || currentIndex >= currentDeck.length || studyScreen.style.display !== 'block') return;
    savingCard = true;
    btnGood.disabled = btnHard.disabled = btnExit.disabled = true;
    try {
      await window.HoaNguAccount.request('/account/progress', 'POST', {
        word: currentDeck[currentIndex].word, level: currentLevel, remembered,
      });
      if (remembered) goodCount++; else hardCount++;
      currentIndex++;
      renderCurrentCard();
    } catch (error) { window.HoaNguUI.showToast(error.message, 'error'); }
    finally { savingCard = false; btnGood.disabled = btnHard.disabled = btnExit.disabled = false; }
  };
  btnGood.addEventListener('click', () => rateCard(true));
  btnHard.addEventListener('click', () => rateCard(false));

  btnExit.addEventListener('click', () => {
    if (confirm('Bạn có chắc muốn thoát buổi học?')) {
      studyScreen.style.display = 'none';
      setupScreen.style.display = 'block';
    }
  });

  btnRestart.addEventListener('click', () => {
    startWithDeck(currentDeck, currentLevel);
  });

  btnBackSetup.addEventListener('click', () => {
    finishScreen.style.display = 'none';
    setupScreen.style.display = 'block';
  });

  btnStart.addEventListener('click', () => {
    const selectedSource = document.querySelector('input[name="deck_source"]:checked').value;
    if (selectedSource === 'notebook') {
      const list = window.HoaNguNotebook ? window.HoaNguNotebook.getAll() : [];
      startWithDeck(list);
    } else {
      startWithDeck(builtInDecks[selectedSource] || [], Number(selectedSource.replace('hsk', '')));
    }
  });

  if (sourceParam === 'single' && wordParam) {
    startWithDeck([{ word: wordParam, pinyin: 'Phiên âm', definition: 'Đang xem từ vựng' }]);
  } else if (sourceParam === 'notebook') {
    const list = window.HoaNguNotebook ? window.HoaNguNotebook.getAll() : [];
    if (list.length > 0) startWithDeck(list);
  }

  else if (sourceParam === 'hsk') {
    const key = 'hsk' + urlParams.get('level');
    const choice = [...document.querySelectorAll('input[name="deck_source"]')].find(input => input.value === key);
    if (choice) choice.checked = true;
    if (builtInDecks[key]) startWithDeck(builtInDecks[key], Number(urlParams.get('level')));
  }

  // Keyboard Shortcuts
  document.addEventListener('keydown', (e) => {
    if (studyScreen.style.display !== 'block') return;
    if (e.code === 'Space') {
      e.preventDefault();
      flipCard();
    } else if (e.key === 'ArrowLeft') {
      e.preventDefault();
      btnHard.click();
    } else if (e.key === 'ArrowRight') {
      e.preventDefault();
      btnGood.click();
    }
  });
});
</script>
@endpush
