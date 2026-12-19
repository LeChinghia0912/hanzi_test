/**
 *  Dictionary API Client Service
 * Handles dictionary requests, search history, and browser pronunciation.
 */

class DictionaryService {
  constructor() {
    this.apiBase = '/api/v1';
    this.cache = new Map();
    this.currentSpeech = null;
    this.historyKey = 'hoangu_search_history';
  }

  /**
   * Tra cứu từ vựng
   * @param {string} word 
   * @param {string} lang 
   * @param {string} defLang 
   * @returns {Promise<object>}
   */
  async lookup(word, lang = 'zh', defLang = 'vi') {
    if (!word || !word.trim()) {
      throw new Error('Vui lòng nhập từ cần tra cứu');
    }
    const cleanWord = word.trim();
    const cacheKey = `lookup:${cleanWord}:${lang}:${defLang}`;
    if (this.cache.has(cacheKey)) {
      return this.cache.get(cacheKey);
    }

    const params = new URLSearchParams({
      word: cleanWord,
      lang: lang,
      def_lang: defLang,
    });

    const response = await fetch(`${this.apiBase}/lookup?${params.toString()}`, {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    });

    if (response.status === 404) {
      return { exists: false, word: cleanWord, results: [] };
    }

    if (!response.ok) {
      const errData = await response.json().catch(() => ({}));
      throw new Error(errData.message || 'Dịch vụ tra cứu tạm thời gián đoạn. Vui lòng thử lại sau.');
    }

    const data = await response.json();
    this.cache.set(cacheKey, data);
    this.saveToHistory(cleanWord);
    return data;
  }

  /**
   * Gợi ý từ khi gõ (Autocomplete)
   * @param {string} query 
   * @param {number} limit 
   * @returns {Promise<string[]>}
   */
  async suggest(query, limit = 8) {
    if (!query || !query.trim()) return [];
    const q = query.trim();
    const cacheKey = `suggest:${q}:${limit}`;
    if (this.cache.has(cacheKey)) {
      return this.cache.get(cacheKey);
    }

    try {
      const params = new URLSearchParams({ q, limit });
      const response = await fetch(`${this.apiBase}/suggest?${params.toString()}`, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      });
      if (!response.ok) return [];
      const data = await response.json();
      const suggestions = data.suggestions || [];
      this.cache.set(cacheKey, suggestions);
      return suggestions;
    } catch (e) {
      console.warn('Lỗi gợi ý:', e);
      return [];
    }
  }

  playAudio(text, lang = 'zh', button = null) {
    const spokenText = text?.trim();
    if (!spokenText) return;

    const synthesis = window.speechSynthesis;
    const notify = message => window.HoaNguUI.showToast(message, 'error');
    if (!synthesis || !window.SpeechSynthesisUtterance) {
      notify('Trình duyệt này chưa hỗ trợ phát âm.');
      return;
    }

    this.stopAudio();
    const language = lang.toLowerCase() === 'zh' ? 'zh-CN' : lang;
    const voices = synthesis.getVoices();
    const voice = this.pronunciationVoice(voices, language);
    const missingVoice = language.toLowerCase() === 'zh-cn'
      ? 'Thiết bị chưa có giọng đọc tiếng Trung phổ thông. Hãy thêm giọng tiếng Trung trong cài đặt hoặc thử trình duyệt khác.'
      : 'Thiết bị chưa có giọng đọc cho ngôn ngữ này.';
    if (voices.length && !voice) {
      notify(missingVoice);
      return;
    }

    // Some browsers expose an empty voice list at first. The language lets
    // the browser pick its default voice directly from the learner's click.
    const utterance = new window.SpeechSynthesisUtterance(spokenText);
    utterance.lang = voice?.lang || language;
    utterance.voice = voice || null;
    utterance.rate = 0.9;
    const playback = {
      utterance,
      finish: () => {
        clearTimeout(startTimer);
        button?.classList.remove('playing');
        this.currentSpeech = null;
      },
    };
    const fail = reason => {
      if (this.currentSpeech !== playback) return;
      playback.finish();
      if (reason === 'canceled' || reason === 'interrupted') return;
      if (['language-unavailable', 'voice-unavailable', 'synthesis-unavailable'].includes(reason)) {
        notify(missingVoice);
      } else if (reason === 'not-allowed') {
        notify('Trình duyệt chặn phát âm. Hãy cho phép phát âm thanh và bấm lại nút loa.');
      } else {
        notify('Chưa phát được âm thanh. Vui lòng thử lại.');
      }
    };
    const startTimer = setTimeout(() => {
      if (this.currentSpeech !== playback) return;
      fail();
      synthesis.cancel();
    }, 8000);

    this.currentSpeech = playback;
    utterance.onstart = () => {
      if (this.currentSpeech !== playback) return;
      clearTimeout(startTimer);
      button?.classList.add('playing');
    };
    utterance.onend = () => {
      if (this.currentSpeech === playback) playback.finish();
    };
    utterance.onerror = event => fail(event.error);

    try {
      synthesis.speak(utterance);
    } catch {
      fail();
    }
  }

  pronunciationVoice(voices, language) {
    const locale = language.toLowerCase();
    const voiceLocale = voice => voice.lang.toLowerCase().replace(/_/g, '-');
    const preferLocal = candidates => candidates.find(voice => voice.localService) || candidates[0];
    const exact = preferLocal(voices.filter(voice => voiceLocale(voice) === locale));
    if (exact) return exact;

    if (locale === 'zh-cn') {
      const mandarin = /^(?:cmn(?:-|$)|zh(?:$|-(?:cn|sg|tw|hans|hant-tw)(?:-|$)))/;
      return preferLocal(voices.filter(voice => mandarin.test(voiceLocale(voice))));
    }
    return preferLocal(voices.filter(voice => voiceLocale(voice).split('-')[0] === locale.split('-')[0]));
  }

  stopAudio() {
    if (!this.currentSpeech) return;
    this.currentSpeech.finish();
    window.speechSynthesis.cancel();
  }

  /**
   * Lịch sử tìm kiếm gần đây
   */
  getHistory() {
    try {
      const stored = localStorage.getItem(this.historyKey);
      return stored ? JSON.parse(stored) : [];
    } catch {
      return [];
    }
  }

  saveToHistory(word) {
    try {
      let history = this.getHistory();
      history = history.filter(w => w !== word);
      history.unshift(word);
      if (history.length > 10) history = history.slice(0, 10);
      localStorage.setItem(this.historyKey, JSON.stringify(history));
    } catch (e) {
      console.warn('Lỗi lưu lịch sử:', e);
    }
  }

  clearHistory() {
    try {
      localStorage.removeItem(this.historyKey);
    } catch {}
  }
}

window.dictionaryService = new DictionaryService();
