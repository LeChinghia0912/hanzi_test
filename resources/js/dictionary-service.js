/**
 * HoaNgữ Dictionary API Client Service
 * Encapsulates /api/v1/lookup, /api/v1/suggest, /api/v1/tts
 * Includes debounce, in-memory cache, and audio player helpers
 */

class DictionaryService {
  constructor() {
    this.apiBase = '/api/v1';
    this.cache = new Map();
    this.currentAudio = null;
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

  /**
   * Phát âm audio TTS
   * @param {string} word 
   * @param {string} lang 
   * @param {HTMLElement} btnElement Optional button element to trigger animations
   */
  playAudio(word, lang = 'zh', btnElement = null) {
    if (!word) return;
    if (this.currentAudio) {
      this.currentAudio.pause();
      this.currentAudio = null;
      document.querySelectorAll('.btn-audio.playing').forEach(el => el.classList.remove('playing'));
    }

    const url = `${this.apiBase}/tts?word=${encodeURIComponent(word)}&lang=${encodeURIComponent(lang)}`;
    const audio = new Audio(url);
    this.currentAudio = audio;

    if (btnElement) btnElement.classList.add('playing');

    audio.play().catch(err => {
      console.warn('Không thể phát âm thanh:', err);
      if (btnElement) btnElement.classList.remove('playing');
    });

    audio.onended = () => {
      if (btnElement) btnElement.classList.remove('playing');
      this.currentAudio = null;
    };

    audio.onerror = () => {
      if (btnElement) btnElement.classList.remove('playing');
      this.currentAudio = null;
    };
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
