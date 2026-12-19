@extends('layouts.app')

@section('title', 'Luyện Tập Trắc Nghiệm Tiếng Trung — ')
@section('meta_description', 'Làm bài tập trắc nghiệm nghĩa từ, nhận diện phiên âm chữ Hán với phản hồi kết quả trực tiếp.')

@section('content')
<div style="background: var(--bg-surface-subtle); padding: 2.5rem 0; border-bottom: 1px solid var(--border-subtle); text-align: center;">
  <div class="container">
    <div style="max-width: 620px; margin: 0 auto;">
      <span class="badge badge-primary" style="margin-bottom: 0.5rem;">Củng cố kiến thức</span>
      <h1 style="font-size: 2rem;">Luyện Tập & Trắc Nghiệm</h1>
      <p class="text-secondary" style="font-size: 0.95rem; margin-top: 0.25rem;">
        Kiểm tra độ hiểu biết về nghĩa của chữ Hán và phiên âm qua các bài trắc nghiệm tương tác nhanh.
      </p>
    </div>
  </div>
</div>

<div class="container" style="padding: 2.5rem 1.25rem 4rem;">
  <form method="GET" action="{{ url('/practice') }}" class="practice-deck-picker">
    <label for="practice-level">Bộ từ vựng</label>
    <select name="level" id="practice-level" aria-describedby="practice-deck-help">
      @foreach(range(1,6) as $option)
        <option value="{{ $option }}" {{ $level === $option ? 'selected' : '' }}>HSK {{ $option }}</option>
      @endforeach
    </select>
    <a class="practice-deck-link" href="{{ url('/hsk/' . $level) }}">Xem {{ count($words) }} từ →</a>
    <p id="practice-deck-help" class="text-secondary">Mỗi lượt tối đa 20 từ chưa luyện. Hoàn thành lượt để lưu tiến độ và học tiếp.</p>
  </form>
  <section class="card" style="max-width:650px; margin:0 auto 1.25rem; padding:1.25rem;" aria-label="Tiến độ luyện từ vựng">
    <strong>Tiến độ HSK {{ $level }}</strong>
    <p id="practice-coverage" class="text-secondary" aria-live="polite"></p>
    <progress id="practice-coverage-bar" value="0" max="1" style="width:100%; accent-color:var(--color-primary);" aria-label="Số từ đã luyện"></progress>
    <p id="practice-round-label" class="text-secondary"></p>
  </section>
  <!-- QUIZ CONTAINER -->
  <div id="quiz-wrapper" class="card" style="max-width: 650px; margin: 0 auto; padding: clamp(1.25rem, 3vw, 2.5rem);">
    <!-- Quiz Header with Progress -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
      <span class="badge badge-pos" id="quiz-question-num">Câu hỏi 1 / 5</span>
      <span style="font-weight: 700; color: var(--color-primary);" id="quiz-score-badge">Điểm: 0</span>
    </div>

    <!-- Progress bar -->
    <div style="width: 100%; height: 6px; background: var(--bg-surface-subtle); border-radius: 999px; overflow: hidden; margin-bottom: 2rem;">
      <div id="quiz-progress-bar" style="height: 100%; width: 20%; background: var(--color-primary); transition: width 0.3s ease;"></div>
    </div>

    <!-- Question Box -->
    <div style="text-align: center; margin-bottom: 2rem;">
      <div style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 0.5rem;">Nghĩa của chữ Hán dưới đây là gì?</div>
      <div class="hanzi" id="quiz-question-word" style="font-size: 3.5rem; font-weight: 800; color: var(--text-primary); line-height: 1.1; margin-bottom: 0.5rem;">
        你好
      </div>
      <div style="display: flex; justify-content: center;">
        <button type="button" class="btn btn-ghost btn-sm btn-audio btn-audio-label" id="quiz-audio-btn" data-word="你好" data-lang="zh">
          🔊 Nghe phát âm
        </button>
      </div>
    </div>

    <!-- Answers Options -->
    <div id="quiz-options-container" style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 2rem;">
      <!-- Options injected by JS -->
    </div>

    <!-- Feedback Banner -->
    <div id="quiz-feedback" role="status" style="display: none; padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; text-align: center; font-weight: 600;"></div>

    <!-- Controls -->
    <div style="display: flex; justify-content: flex-end;">
      <button type="button" class="btn btn-primary" id="btn-next-question" style="display: none;">
        Câu tiếp theo →
      </button>
    </div>
  </div>

  <!-- RESULT SCREEN (Initially Hidden) -->
  <div id="quiz-result" class="card" style="display: none; max-width: 580px; margin: 0 auto; padding: clamp(1.25rem, 3vw, 2.5rem); text-align: center;">
    <div style="font-size: 3.5rem; margin-bottom: 0.75rem;">🏆</div>
    <h2 style="font-size: 1.75rem; margin-bottom: 0.5rem;">Kết Quả Bài Luyện Tập</h2>
    <p class="text-secondary" style="margin-bottom: 2rem;">Tuyệt vời! Bạn đã hoàn thành tất cả các câu hỏi trắc nghiệm.</p>

    <div class="quiz-result-stats">
      <div class="card" style="padding: 1rem;">
        <div style="font-size: 1.75rem; font-weight: 800; color: var(--text-primary);" id="res-total">5</div>
        <div style="font-size: 0.8rem; color: var(--text-muted);">Tổng câu hỏi</div>
      </div>
      <div class="card" style="padding: 1rem; background: var(--color-success-light);">
        <div style="font-size: 1.75rem; font-weight: 800; color: var(--color-success);" id="res-correct">0</div>
        <div style="font-size: 0.8rem; color: var(--color-success);">Số câu đúng</div>
      </div>
      <div class="card" style="padding: 1rem; background: var(--color-primary-light);">
        <div style="font-size: 1.75rem; font-weight: 800; color: var(--color-primary);" id="res-accuracy">0%</div>
        <div style="font-size: 0.8rem; color: var(--color-primary);">Độ chính xác</div>
      </div>
    </div>

    <p id="result-save-status" role="status" style="margin-bottom:12px;"></p>
    <button type="button" id="btn-save-result" class="btn btn-secondary" style="display:none; margin-bottom:16px;">Thử lưu lại kết quả</button>
    <p id="practice-next-summary" class="text-secondary" style="margin-bottom:1rem;"></p>
    <div id="practice-mistakes" style="text-align:left; margin-bottom:1.25rem;"></div>
    <div class="result-actions">
      <button type="button" class="btn btn-primary" id="btn-continue-quiz">Học tiếp từ chưa luyện →</button>
      <button type="button" class="btn btn-secondary" id="btn-review-mistakes" style="display:none;">Ôn các câu sai</button>
      <button type="button" class="btn btn-secondary" id="btn-retry-quiz">Làm lại bài này</button>
      <a href="{{ url('/flashcards?source=hsk&level=' . $level) }}" class="btn btn-secondary">Chuyển sang Flashcard</a>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const levelSelect = document.getElementById('practice-level');
  levelSelect.addEventListener('change', () => levelSelect.form.requestSubmit());
  const vocabulary = @json($words).filter(item => item.word && typeof item.meaning === 'string' && item.meaning.trim());
  const practiced = new Set(@json($practicedWords));
  const remainingWords = () => vocabulary.filter(item => !practiced.has(item.word));
  let wrongQuestions = [];
  let resultSaved = false;
  const updateCoverage = () => {
    const remaining = remainingWords().length;
    const done = vocabulary.length - remaining;
    document.getElementById('practice-coverage').textContent = `Đã luyện ${done} / ${vocabulary.length} từ · Còn ${remaining} từ chưa luyện`;
    const bar = document.getElementById('practice-coverage-bar');
    bar.max = Math.max(1, vocabulary.length);
    bar.value = done;
    document.getElementById('practice-next-summary').textContent = remaining
      ? `Lượt tiếp theo: ${Math.min(20, remaining)} từ chưa luyện trong HSK {{ $level }}.`
      : 'Bạn đã luyện hết từ trong cấp độ này! Bạn có thể ôn câu sai, luyện ngẫu nhiên hoặc chọn cấp HSK khác.';
    continueBtn.textContent = remaining ? 'Học tiếp từ chưa luyện →' : 'Luyện lượt ngẫu nhiên';
  };
  const shuffle = list => {
    const result = [...list];
    for (let i = result.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [result[i], result[j]] = [result[j], result[i]];
    }
    return result;
  };
  const makeQuestions = (pool = vocabulary) => shuffle(pool).slice(0, 20).map(item => ({
    word: item.word,
    pinyin: item.pinyin,
    correct: item.meaning,
    options: [item.meaning, ...shuffle([...new Set(vocabulary.map(other => other.meaning))].filter(meaning => meaning !== item.meaning)).slice(0, 3)]
  }));
  let questions = makeQuestions(remainingWords().length ? remainingWords() : vocabulary);

  let currentIdx = 0;
  let correctCount = 0;
  let answered = false;
  let answers = [];
  const newAttemptId = () => '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, c => (c ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> c / 4).toString(16));
  let attemptId = newAttemptId();
  let savingResult = false;
  const saveStatus = document.getElementById('result-save-status');
  const saveResultButton = document.getElementById('btn-save-result');
  const saveResult = async () => {
    if (savingResult) return;
    savingResult = true;
    setRoundButtonsDisabled(true);
    saveResultButton.style.display = 'none';
    saveStatus.textContent = 'Đang lưu kết quả…';
    try {
      await window.HoaNguAccount.request('/account/results', 'POST', { attempt_id: attemptId, level: @json($level), answers });
      questions.forEach(q => practiced.add(q.word));
      resultSaved = true;
      updateCoverage();
      saveStatus.textContent = 'Đã lưu kết quả vào tài khoản. Xem lại tại trang Tài khoản & Tiến độ.';
    } catch (error) {
      saveStatus.textContent = `${error.message} Hãy thử lưu lại để tiếp tục mà không mất tiến độ.`;
      saveResultButton.style.display = 'inline-flex';
    } finally { savingResult = false; setRoundButtonsDisabled(!resultSaved); }
  };
  saveResultButton.addEventListener('click', saveResult);

  const quizWrapper = document.getElementById('quiz-wrapper');
  const quizResult = document.getElementById('quiz-result');
  const qNum = document.getElementById('quiz-question-num');
  const scoreBadge = document.getElementById('quiz-score-badge');
  const progressBar = document.getElementById('quiz-progress-bar');
  const wordEl = document.getElementById('quiz-question-word');
  const audioBtn = document.getElementById('quiz-audio-btn');
  const optionsContainer = document.getElementById('quiz-options-container');
  const feedbackEl = document.getElementById('quiz-feedback');
  const nextBtn = document.getElementById('btn-next-question');
  const retryBtn = document.getElementById('btn-retry-quiz');
  const continueBtn = document.getElementById('btn-continue-quiz');
  const mistakesBtn = document.getElementById('btn-review-mistakes');
  const setRoundButtonsDisabled = disabled => {
    [retryBtn, continueBtn, mistakesBtn].forEach(button => { button.disabled = disabled; });
  };
  const showMistakes = () => {
    const container = document.getElementById('practice-mistakes');
    container.replaceChildren();
    wrongQuestions = questions.filter((q, index) => answers[index].answer !== q.correct);
    mistakesBtn.style.display = wrongQuestions.length ? 'inline-flex' : 'none';
    mistakesBtn.textContent = `Ôn ${wrongQuestions.length} câu sai`;
    if (!wrongQuestions.length) return;
    const heading = document.createElement('h3');
    heading.textContent = 'Các từ cần ôn lại';
    container.appendChild(heading);
    wrongQuestions.forEach(q => {
      const row = document.createElement('p');
      row.style.cssText = 'padding:.75rem 0; border-bottom:1px solid var(--border-subtle); overflow-wrap:anywhere;';
      row.textContent = `${q.word} · ${q.pinyin || ''} — ${q.correct}`;
      container.appendChild(row);
    });
  };

  const renderQuestion = () => {
    window.dictionaryService?.stopAudio();
    if (currentIdx >= questions.length) {
      // Show result
      quizWrapper.style.display = 'none';
      quizResult.style.display = 'block';

      document.getElementById('res-total').textContent = questions.length;
      document.getElementById('res-correct').textContent = correctCount;
      const pct = Math.round((correctCount / questions.length) * 100);
      document.getElementById('res-accuracy').textContent = `${pct}%`;
      showMistakes();
      saveResult();
      return;
    }

    answered = false;
    feedbackEl.style.display = 'none';
    nextBtn.style.display = 'none';
    nextBtn.textContent = currentIdx === questions.length - 1 ? 'Xem kết quả →' : 'Câu tiếp theo →';

    const q = questions[currentIdx];
    qNum.textContent = `Câu hỏi ${currentIdx + 1} / ${questions.length}`;
    scoreBadge.textContent = `Điểm: ${correctCount * 10}`;
    progressBar.style.width = `${((currentIdx + 1) / questions.length) * 100}%`;

    wordEl.textContent = q.word;
    audioBtn.setAttribute('data-word', q.word);

    // Shuffle options
    const shuffled = shuffle(q.options);
    optionsContainer.replaceChildren();
    shuffled.forEach(opt => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'btn btn-secondary quiz-opt';
      button.style.cssText = 'width:100%; justify-content:flex-start; padding:1rem 1.25rem; white-space:normal; text-align:left;';
      button.dataset.val = opt;
      button.textContent = opt;
      optionsContainer.appendChild(button);
    });

    optionsContainer.querySelectorAll('.quiz-opt').forEach(btn => {
      btn.addEventListener('click', () => {
        if (answered) return;
        answered = true;
        const selected = btn.getAttribute('data-val');
        answers.push({word: q.word, answer: selected});

        if (selected === q.correct) {
          correctCount++;
          btn.style.background = 'var(--color-success)';
          btn.style.color = '#ffffff';
          btn.style.borderColor = 'var(--color-success)';
          feedbackEl.textContent = '✓ Chính xác! Bạn đã chọn đáp án đúng.';
          feedbackEl.style.background = 'var(--color-success-light)';
          feedbackEl.style.color = 'var(--color-success)';
        } else {
          btn.style.background = 'var(--color-danger)';
          btn.style.color = '#ffffff';
          btn.style.borderColor = 'var(--color-danger)';
          feedbackEl.textContent = `✕ Chưa đúng! Đáp án đúng là: "${q.correct}"`;
          feedbackEl.style.background = 'var(--color-danger-light)';
          feedbackEl.style.color = 'var(--color-danger)';

          // Highlight the right one
          optionsContainer.querySelectorAll('.quiz-opt').forEach(b => {
            if (b.getAttribute('data-val') === q.correct) {
              b.style.borderColor = 'var(--color-success)';
              b.style.borderWidth = '2px';
            }
          });
        }

        feedbackEl.textContent += ` (${q.word}: ${q.pinyin})`;
        feedbackEl.style.display = 'block';
        nextBtn.style.display = 'inline-flex';
        scoreBadge.textContent = `Điểm: ${correctCount * 10}`;
      });
    });
  };

  nextBtn.addEventListener('click', () => {
    if (!answered || currentIdx >= questions.length) return;
    currentIdx++;
    renderQuestion();
  });

  const startRound = (nextQuestions, label) => {
    if (savingResult || !resultSaved || !nextQuestions.length) return;
    questions = nextQuestions;
    resultSaved = false;
    saveStatus.textContent = '';
    saveResultButton.style.display = 'none';
    document.getElementById('practice-round-label').textContent = label;
    answers = [];
    attemptId = newAttemptId();
    currentIdx = 0;
    correctCount = 0;
    quizResult.style.display = 'none';
    quizWrapper.style.display = 'block';
    renderQuestion();
  };
  retryBtn.addEventListener('click', () => startRound(shuffle(questions), 'Ôn lại lượt vừa hoàn thành'));
  mistakesBtn.addEventListener('click', () => startRound(shuffle(wrongQuestions), 'Ôn các từ trả lời sai'));
  continueBtn.addEventListener('click', () => {
    const remaining = remainingWords();
    startRound(makeQuestions(remaining.length ? remaining : vocabulary), remaining.length ? 'Luyện từ chưa làm' : 'Ôn tập ngẫu nhiên');
  });
  updateCoverage();
  document.getElementById('practice-round-label').textContent = remainingWords().length ? 'Luyện từ chưa làm' : 'Ôn tập ngẫu nhiên';

  if (new Set(vocabulary.map(item => item.meaning)).size < 4) {
    quizWrapper.textContent = 'Bộ từ chưa đủ dữ liệu để tạo bài trắc nghiệm (cần ít nhất 4 nghĩa khác nhau).';
  } else {
    renderQuestion();
  }
});
</script>
@endpush
