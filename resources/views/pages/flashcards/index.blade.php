@extends('layouts.app')

@section('title', 'Luyện Tập Flashcard Tiếng Trung 3D — ')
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
  <div id="flashcard-setup" class="card" style="max-width: 580px; margin: 0 auto; padding: clamp(1.25rem, 3vw, 2rem);">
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

    <label for="flashcard-filter" style="display:block; font-weight:600; margin-bottom:.5rem;">Nhóm từ muốn học</label>
    <select id="flashcard-filter" style="width:100%; padding:.75rem; background:var(--bg-input); border:1px solid var(--border-default); border-radius:var(--radius-md);">
      <option value="pending">Chưa học & chưa nhớ</option>
      <option value="new">Chưa học</option>
      <option value="hard">Chưa nhớ</option>
    </select>
    <p id="flashcard-deck-summary" class="text-secondary" style="margin:1rem 0;" aria-live="polite"></p>
    <details style="margin-bottom:1rem;">
      <summary style="cursor:pointer;">Xem danh sách từ trong nhóm đã chọn</summary>
      <div id="flashcard-word-list" style="max-height:300px; overflow:auto; margin-top:.75rem;"></div>
    </details>
    <p id="flashcard-empty-message" role="status" style="margin-bottom:1rem;"></p>
    <button type="button" class="btn btn-primary btn-lg" id="btn-start-deck" style="width: 100%;">
      Bắt đầu luyện tập ngay →
    </button>
  </div>

  <!-- STUDY SCREEN (Hidden initially) -->
  <div id="flashcard-study" style="display: none; max-width: 600px; margin: 0 auto;">
    <p id="flashcard-study-summary" class="text-secondary" style="margin-bottom:.75rem;" aria-live="polite"></p>
    <p id="flashcard-saved-status" role="status" style="margin-bottom:.75rem;"></p>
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
            <button type="button" class="btn btn-outline btn-sm btn-audio btn-audio-label" id="card-back-audio" data-word="你好" data-lang="zh">
              🔊 Nghe phát âm
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ACTION BUTTONS -->
    <div class="study-actions">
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

    <section aria-label="Câu ví dụ" style="margin-top: 1rem;">
      <button type="button" class="btn btn-outline btn-sm" id="btn-card-examples" aria-controls="card-examples-list">
        Xem câu ví dụ
      </button>
      <p id="card-examples-status" class="text-secondary" role="status"></p>
      <ol id="card-examples-list" style="display:grid; gap:.5rem; margin-top:.5rem; list-style:none;"></ol>
    </section>

    <div style="text-align: center; margin-top: 1.5rem;">
      <button type="button" class="btn btn-ghost btn-sm text-muted" id="btn-exit-study">
        Dừng bài học
      </button>
    </div>
  </div>

  <!-- FINISH SCREEN -->
  <div id="flashcard-finish" class="card" style="display: none; max-width: 520px; margin: 2rem auto; padding: clamp(1.25rem, 3vw, 2.5rem); text-align: center;">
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

    <p id="flashcard-finish-summary" class="text-secondary" style="margin-bottom:1rem;"></p>
    <div class="result-actions">
      <button type="button" class="btn btn-primary" id="btn-review-hard">Ôn từ chưa nhớ</button>
      <button type="button" class="btn btn-secondary" id="btn-study-new">Học tiếp từ chưa học</button>
      <button type="button" class="btn btn-primary" id="btn-restart-deck">Luyện tiếp các từ còn lại</button>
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

  const progress = @json($flashcardProgress);
  const progressKey = (word, level) => JSON.stringify([level, word]);
  const savedProgress = new Map(progress.map(item => [progressKey(item.word, item.level), item.remembered]));
  const rememberedWords = new Set(progress.filter(item => item.remembered).map(item => item.word));
  const stateOf = (word, level) => rememberedWords.has(word) ? true : savedProgress.get(progressKey(word, level));
  const filterDeck = (deck, level, mode) => deck.filter(card => {
    const state = stateOf(card.word, level);
    if (state === true) return false;
    if (mode === 'new') return state === undefined;
    if (mode === 'hard') return state === false;
    return true;
  });
  let sourceDeck = [];
  // State
  let currentDeck = [];
  let currentIndex = 0;
  let goodCount = 0;
  let hardCount = 0;
  let currentLevel = 0;
  let savingCard = false;
  let cardRevision = 0;
  const exampleRequests = new Map();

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
  const btnExamples = document.getElementById('btn-card-examples');
  const examplesStatus = document.getElementById('card-examples-status');
  const examplesList = document.getElementById('card-examples-list');

  const progressText = document.getElementById('study-progress-text');
  const progressBar = document.getElementById('study-progress-bar');

  const btnStart = document.getElementById('btn-start-deck');
  const btnFlip = document.getElementById('btn-card-flip');
  const btnHard = document.getElementById('btn-card-hard');
  const btnGood = document.getElementById('btn-card-good');
  const btnExit = document.getElementById('btn-exit-study');
  const btnRestart = document.getElementById('btn-restart-deck');
  const btnBackSetup = document.getElementById('btn-back-setup');

  const filterSelect = document.getElementById('flashcard-filter');
  const btnReviewHard = document.getElementById('btn-review-hard');
  const btnStudyNew = document.getElementById('btn-study-new');
  const savedStatus = document.getElementById('flashcard-saved-status');
  const urlParams = new URLSearchParams(window.location.search);
  const sourceParam = urlParams.get('source');
  const wordParam = urlParams.get('word');
  const notebookId = sourceParam === 'notebook' ? urlParams.get('notebook') : null;
  const notebookDeck = () => window.HoaNguNotebook ? window.HoaNguNotebook.getAll(notebookId) : [];
  const selectedDeck = () => {
    const key = document.querySelector('input[name="deck_source"]:checked').value;
    return key === 'notebook'
      ? { deck: notebookDeck(), level: 0 }
      : { deck: builtInDecks[key] || [], level: Number(key.replace('hsk', '')) };
  };
  const summary = (deck, level) => {
    const good = deck.filter(card => rememberedWords.has(card.word)).length;
    const hard = filterDeck(deck, level, 'hard').length;
    return `Đã nhớ: ${good} · Chưa nhớ: ${hard} · Chưa học: ${deck.length - good - hard} / ${deck.length} từ`;
  };
  const updateSetup = () => {
    const { deck, level } = selectedDeck();
    const filtered = filterDeck(deck, level, filterSelect.value);
    document.getElementById('flashcard-deck-summary').textContent = summary(deck, level);
    const list = document.getElementById('flashcard-word-list');
    list.replaceChildren();
    filtered.forEach(card => {
      const row = document.createElement('p');
      row.style.cssText = 'padding:.75rem 0; border-bottom:1px solid var(--border-subtle); overflow-wrap:anywhere;';
      row.textContent = `${card.word} · ${card.pinyin || ''} — ${card.definition || ''}`;
      list.appendChild(row);
    });
    btnStart.disabled = filtered.length === 0;
    document.getElementById('flashcard-empty-message').textContent = filtered.length ? '' :
      (deck.length && deck.every(card => rememberedWords.has(card.word))
        ? 'Bạn đã nhớ hết các từ trong bộ này.'
        : 'Nhóm này chưa có từ. Hãy chọn nhóm hoặc bộ từ khác.');
  };
  const updateStudySummary = () => {
    const text = summary(sourceDeck, currentLevel);
    document.getElementById('flashcard-study-summary').textContent = text;
    document.getElementById('flashcard-finish-summary').textContent = text;
    btnReviewHard.disabled = filterDeck(sourceDeck, currentLevel, 'hard').length === 0;
    btnStudyNew.disabled = filterDeck(sourceDeck, currentLevel, 'new').length === 0;
    btnRestart.disabled = !sourceDeck.some(card => !rememberedWords.has(card.word));
  };
  filterSelect.addEventListener('change', updateSetup);
  document.querySelectorAll('input[name="deck_source"]').forEach(input => input.addEventListener('change', updateSetup));

  const notebookCountLabel = document.getElementById('notebook-deck-count');
  if (notebookCountLabel && window.HoaNguNotebook) {
    const name = window.HoaNguNotebook.nameFor(notebookId);
    notebookCountLabel.textContent = name ? `${name} · ${notebookDeck().length} từ` : `${notebookDeck().length} từ đã lưu trong sổ tay`;
  }

  const startWithDeck = (deck, level = 0, mode = filterSelect.value) => {
    if (savingCard) return;
    const filtered = filterDeck(deck || [], level, mode);
    if (!deck || deck.length === 0) {
      window.HoaNguDialog.notify('Bộ từ này hiện chưa có dữ liệu. Hãy thêm từ vào sổ tay trước!');
      return;
    }
    if (!filtered.length) {
      studyScreen.style.display = finishScreen.style.display = 'none';
      setupScreen.style.display = 'block';
      updateSetup();
      return;
    }
    currentLevel = level;
    sourceDeck = [...deck];
    currentDeck = filtered;
    for (let i = currentDeck.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [currentDeck[i], currentDeck[j]] = [currentDeck[j], currentDeck[i]];
    }
    savedStatus.textContent = '';
    updateStudySummary();
    currentIndex = 0;
    goodCount = 0;
    hardCount = 0;

    setupScreen.style.display = 'none';
    finishScreen.style.display = 'none';
    studyScreen.style.display = 'block';

    renderCurrentCard();
  };

  const renderCurrentCard = () => {
    window.dictionaryService?.stopAudio();
    cardRevision++;
    btnExamples.disabled = false;
    examplesStatus.textContent = '';
    examplesList.replaceChildren();

    if (currentIndex >= currentDeck.length) {
      // Finished
      studyScreen.style.display = 'none';
      finishScreen.style.display = 'block';
      document.getElementById('finish-good-count').textContent = goodCount;
      document.getElementById('finish-hard-count').textContent = hardCount;
      return;
    }

    // New cards start face-up immediately; only manual flips animate.
    // Flush the reset before updating the answer to prevent a mid-turn flash.
    const previousTransition = flashcardEl.style.transition;
    flashcardEl.style.transition = 'none';
    flashcardEl.classList.remove('flipped');
    void flashcardEl.offsetWidth;
    flashcardEl.style.transition = previousTransition;
    const card = currentDeck[currentIndex];

    frontHanzi.textContent = card.word;
    backHanzi.textContent = card.word;
    backPinyin.textContent = card.pinyin || '';
    backDef.textContent = card.definition || 'Chưa có giải nghĩa chi tiết.';
    backAudio.setAttribute('data-word', card.word);
    savedStatus.textContent = stateOf(card.word, currentLevel) === false
      ? 'Trạng thái đã lưu: Chưa nhớ' : 'Từ chưa học';

    // Update Progress
    const total = currentDeck.length;
    progressText.textContent = `${currentIndex + 1} / ${total} thẻ`;
    progressBar.style.width = `${((currentIndex + 1) / total) * 100}%`;
  };

  const flipCard = () => {
    if (savingCard || studyScreen.style.display !== 'block') return;
    flashcardEl.classList.toggle('flipped');
  };

  flashcardEl.addEventListener('click', event => {
    if (!backAudio.contains(event.target)) flipCard();
  });
  btnFlip.addEventListener('click', flipCard);

  btnExamples.addEventListener('click', async () => {
    const card = currentDeck[currentIndex];
    if (!card || studyScreen.style.display !== 'block') return;

    const revision = cardRevision;
    const data = {
      word: card.word,
      pinyin: card.pinyin || '',
      definition: card.definition || '',
      level: currentLevel,
    };
    const key = JSON.stringify(data);
    btnExamples.disabled = true;
    examplesStatus.textContent = 'Đang tải câu ví dụ…';

    try {
      if (!exampleRequests.has(key)) {
        const request = window.HoaNguAccount.request('/flashcards/examples', 'POST', data).catch(error => {
          exampleRequests.delete(key);
          throw error;
        });
        exampleRequests.set(key, request);
      }
      const { examples } = await exampleRequests.get(key);
      if (revision !== cardRevision) return;

      examples.forEach(example => {
        const item = document.createElement('li');
        item.className = 'card';
        item.style.cssText = 'padding:.75rem 1rem; overflow-wrap:anywhere;';
        const sentence = document.createElement('p');
        sentence.className = 'hanzi';
        sentence.lang = 'zh';
        sentence.textContent = example.sentence_cn;
        const pinyin = document.createElement('p');
        pinyin.className = 'text-secondary';
        pinyin.textContent = example.pinyin;
        const translation = document.createElement('p');
        translation.textContent = example.sentence_vi;
        item.appendChild(sentence);
        item.appendChild(pinyin);
        item.appendChild(translation);
        examplesList.appendChild(item);
      });
      examplesStatus.textContent = '';
    } catch (error) {
      if (revision !== cardRevision) return;
      examplesStatus.textContent = error.message.startsWith('Tính năng ví dụ AI ')
        ? error.message.replace(' AI ', ' ') : 'Chưa tải được câu ví dụ. Hãy bấm để thử lại.';
      btnExamples.disabled = false;
    }
  });

  const rateCard = async remembered => {
    if (savingCard || currentIndex >= currentDeck.length || studyScreen.style.display !== 'block') return;
    savingCard = true;
    btnGood.disabled = btnHard.disabled = btnFlip.disabled = btnExit.disabled = true;
    savedStatus.textContent = 'Đang lưu trạng thái…';
    try {
      const { word } = currentDeck[currentIndex];
      await window.HoaNguAccount.request('/account/progress', 'POST', {
        word, level: currentLevel, remembered,
      });
      savedProgress.set(progressKey(word, currentLevel), remembered);
      if (remembered) rememberedWords.add(word);
      updateStudySummary();
      updateSetup();
      if (remembered) goodCount++; else hardCount++;
      currentIndex++;
      renderCurrentCard();
    } catch (error) {
      savedStatus.textContent = 'Chưa lưu được. Hãy bấm Đã nhớ hoặc Chưa nhớ để thử lại.';
      window.HoaNguUI.showToast(error.message, 'error');
    }
    finally { savingCard = false; btnGood.disabled = btnHard.disabled = btnFlip.disabled = btnExit.disabled = false; }
  };
  btnGood.addEventListener('click', () => rateCard(true));
  btnHard.addEventListener('click', () => rateCard(false));

  btnExit.addEventListener('click', async () => {
    if (await window.HoaNguDialog.confirm('Bạn có chắc muốn thoát buổi học?')) {
      window.dictionaryService?.stopAudio();
      cardRevision++;
      studyScreen.style.display = 'none';
      setupScreen.style.display = 'block';
    }
  });

  btnRestart.addEventListener('click', () => {
    startWithDeck(sourceDeck, currentLevel, 'pending');
  });

  btnBackSetup.addEventListener('click', () => {
    finishScreen.style.display = 'none';
    setupScreen.style.display = 'block';
  });

  btnStart.addEventListener('click', () => {
    const { deck, level } = selectedDeck();
    startWithDeck(deck, level);
  });
  btnReviewHard.addEventListener('click', () => startWithDeck(sourceDeck, currentLevel, 'hard'));
  btnStudyNew.addEventListener('click', () => startWithDeck(sourceDeck, currentLevel, 'new'));
  updateSetup();

  if (sourceParam === 'single' && wordParam) {
    if (rememberedWords.has(wordParam)) {
      window.HoaNguDialog.notify(`Bạn đã nhớ từ ${wordParam}.`);
    } else {
      startWithDeck([{ word: wordParam, pinyin: 'Phiên âm', definition: 'Đang xem từ vựng' }], 0, 'pending');
    }
  } else if (sourceParam === 'notebook') {
    const choice = [...document.querySelectorAll('input[name="deck_source"]')].find(input => input.value === 'notebook');
    if (choice) choice.checked = true;
    updateSetup();
    const list = notebookDeck();
    if (list.length > 0) startWithDeck(list);
  }

  else if (sourceParam === 'hsk') {
    const key = 'hsk' + urlParams.get('level');
    const choice = [...document.querySelectorAll('input[name="deck_source"]')].find(input => input.value === key);
    if (choice) choice.checked = true;
    updateSetup();
    if (builtInDecks[key]) startWithDeck(builtInDecks[key], Number(urlParams.get('level')));
  }

  // Keyboard Shortcuts
  document.addEventListener('keydown', (e) => {
    if (studyScreen.style.display !== 'block') return;
    if (e.code === 'Space') {
      if (e.target === btnExamples || e.target === backAudio) return;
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
