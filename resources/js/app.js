require('./bootstrap');
require('./dictionary-service');

/**
 * Notebook Storage Helper
 */
window.HoaNguNotebook = {
  key: 'hoangu_saved_words',

  getAll() {
    try {
      return JSON.parse(localStorage.getItem(this.key) || '[]');
    } catch {
      return [];
    }
  },

  isSaved(word) {
    const list = this.getAll();
    return list.some(item => item.word === word);
  },

  toggle(word, pinyin = '', definition = '') {
    let list = this.getAll();
    const index = list.findIndex(item => item.word === word);
    if (index > -1) {
      list.splice(index, 1);
      localStorage.setItem(this.key, JSON.stringify(list));
      window.HoaNguUI.showToast(`Đã xóa "${word}" khỏi sổ tay từ vựng`);
      return false;
    } else {
      list.unshift({
        word,
        pinyin,
        definition,
        savedAt: new Date().toISOString()
      });
      localStorage.setItem(this.key, JSON.stringify(list));
      window.HoaNguUI.showToast(`Đã lưu "${word}" vào sổ tay từ vựng!`, 'success');
      return true;
    }
  },

  remove(word) {
    let list = this.getAll().filter(item => item.word !== word);
    localStorage.setItem(this.key, JSON.stringify(list));
    window.HoaNguUI.showToast(`Đã xóa "${word}"`);
  }
};

/**
 * UI Utilities (Theme, Search, Toasts, Drawers)
 */
window.HoaNguUI = {
  init() {
    this.initTheme();
    this.initSearchBoxes();
    this.initAudioButtons();
    this.initMobileDrawer();
    this.initCopyButtons();
  },

  initTheme() {
    const savedTheme = localStorage.getItem('hoangu_theme') || 
      (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    document.documentElement.setAttribute('data-theme', savedTheme);
    this.updateThemeToggleIcons(savedTheme);

    document.querySelectorAll('[data-toggle-theme]').forEach(btn => {
      btn.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-theme') || 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('hoangu_theme', next);
        this.updateThemeToggleIcons(next);
      });
    });
  },

  updateThemeToggleIcons(theme) {
    document.querySelectorAll('.theme-icon-light').forEach(el => {
      el.style.display = theme === 'dark' ? 'none' : 'inline-block';
    });
    document.querySelectorAll('.theme-icon-dark').forEach(el => {
      el.style.display = theme === 'dark' ? 'inline-block' : 'none';
    });
  },

  initMobileDrawer() {
    const drawer = document.getElementById('mobile-drawer');
    const openBtn = document.getElementById('btn-open-mobile-menu');
    const closeBtn = document.getElementById('btn-close-mobile-menu');

    if (openBtn && drawer) {
      openBtn.addEventListener('click', () => drawer.classList.add('active'));
    }
    if (closeBtn && drawer) {
      closeBtn.addEventListener('click', () => drawer.classList.remove('active'));
    }
    if (drawer) {
      drawer.addEventListener('click', (e) => {
        if (e.target === drawer) drawer.classList.remove('active');
      });
    }
  },

  initAudioButtons() {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('.btn-audio');
      if (!btn) return;
      const word = btn.getAttribute('data-word');
      const lang = btn.getAttribute('data-lang') || 'zh';
      if (word && window.dictionaryService) {
        window.dictionaryService.playAudio(word, lang, btn);
      }
    });
  },

  initCopyButtons() {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-copy]');
      if (!btn) return;
      const text = btn.getAttribute('data-copy');
      if (text) {
        navigator.clipboard.writeText(text).then(() => {
          this.showToast(`Đã sao chép: "${text}"`, 'success');
        }).catch(() => {
          this.showToast('Không thể sao chép văn bản', 'error');
        });
      }
    });
  },

  showToast(message, type = 'info') {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    let icon = 'ℹ️';
    if (type === 'success') icon = '✓';
    if (type === 'error') icon = '✕';

    toast.innerHTML = `
      <span style="font-weight: bold;">${icon}</span>
      <span style="flex: 1;">${message}</span>
    `;
    container.appendChild(toast);

    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(20px)';
      toast.style.transition = 'all 0.3s ease';
      setTimeout(() => toast.remove(), 300);
    }, 3200);
  },

  initSearchBoxes() {
    document.querySelectorAll('.search-wrapper').forEach(wrapper => {
      const input = wrapper.querySelector('.search-input');
      const clearBtn = wrapper.querySelector('.search-clear-btn');
      const dropdown = wrapper.querySelector('.search-dropdown');
      const form = wrapper.closest('form');
      if (!input) return;

      let debounceTimer = null;
      let selectedIdx = -1;

      // Clear button visibility
      const updateClearBtn = () => {
        if (clearBtn) {
          clearBtn.style.display = input.value.trim() ? 'inline-flex' : 'none';
        }
      };
      input.addEventListener('input', updateClearBtn);
      if (clearBtn) {
        clearBtn.addEventListener('click', () => {
          input.value = '';
          updateClearBtn();
          if (dropdown) dropdown.classList.remove('active');
          input.focus();
        });
      }

      // Input debounce suggestion
      input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const query = input.value.trim();
        selectedIdx = -1;
        if (dropdown) dropdown.classList.remove('active');
        if (!query) {
          if (dropdown) dropdown.classList.remove('active');
          return;
        }

        debounceTimer = setTimeout(async () => {
          if (!window.dictionaryService) return;
          const suggestions = await window.dictionaryService.suggest(query, 6);
          if (!dropdown || input.value.trim() !== query || document.activeElement !== input) return;

          if (suggestions && suggestions.length > 0) {
            dropdown.replaceChildren();
            const title = document.createElement('div');
            title.className = 'dropdown-section-title';
            title.textContent = 'Từ vựng phù hợp';
            dropdown.appendChild(title);
            suggestions.forEach(word => {
              const item = document.createElement('div');
              item.className = 'suggestion-item';
              item.dataset.word = word;
              item.setAttribute('role', 'option');
              const label = document.createElement('span');
              label.className = 'hanzi-text';
              label.textContent = word;
              item.appendChild(label);
              dropdown.appendChild(item);
            });
            const allResults = document.createElement('a');
            allResults.href = `/dictionary?word=${encodeURIComponent(query)}`;
            allResults.className = 'dropdown-section-title';
            allResults.style.display = 'block';
            allResults.textContent = `Xem tất cả từ có chứa “${query}” →`;
            dropdown.appendChild(allResults);
            dropdown.classList.add('active');
          } else {
            dropdown.classList.remove('active');
          }
        }, 220);
      });

      // Suggestion selection
      if (dropdown) {
        dropdown.addEventListener('click', (e) => {
          const item = e.target.closest('.suggestion-item');
          if (item) {
            const word = item.getAttribute('data-word');
            if (word) {
              window.location.href = `/dictionary?word=${encodeURIComponent(word)}`;
            }
          }
        });
      }

      // Keyboard navigation
      input.addEventListener('keydown', (e) => {
        if (!dropdown || !dropdown.classList.contains('active')) return;
        const items = dropdown.querySelectorAll('.suggestion-item');
        if (!items.length) return;

        if (e.key === 'ArrowDown') {
          e.preventDefault();
          selectedIdx = (selectedIdx + 1) % items.length;
          items.forEach((it, idx) => it.classList.toggle('selected', idx === selectedIdx));
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          selectedIdx = (selectedIdx - 1 + items.length) % items.length;
          items.forEach((it, idx) => it.classList.toggle('selected', idx === selectedIdx));
        } else if (e.key === 'Enter') {
          if (selectedIdx >= 0 && items[selectedIdx]) {
            e.preventDefault();
            const word = items[selectedIdx].getAttribute('data-word');
            window.location.href = `/dictionary?word=${encodeURIComponent(word)}`;
          }
        } else if (e.key === 'Escape') {
          dropdown.classList.remove('active');
        }
      });

      // Close dropdown on outside click
      document.addEventListener('click', (e) => {
        if (!wrapper.contains(e.target)) {
          if (dropdown) dropdown.classList.remove('active');
        }
      });
    });
  }
};

document.addEventListener('DOMContentLoaded', () => {
  window.HoaNguUI.init();
});

// Controls shown in the compact reference layout.
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-unavailable]').forEach(button => {
    button.addEventListener('click', () => {
      window.HoaNguUI.showToast(`${button.dataset.unavailable}: chức năng đang được phát triển.`);
    });
  });
  document.querySelectorAll('[data-voice-search]').forEach(button => {
    button.addEventListener('click', () => {
      const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
      if (!Recognition) {
        window.HoaNguUI.showToast('Trình duyệt chưa hỗ trợ nhập giọng nói. Vui lòng nhập bằng bàn phím.');
        return;
      }
      const recognition = new Recognition();
      recognition.lang = 'zh-CN';
      recognition.onstart = () => { button.disabled = true; window.HoaNguUI.showToast('Đang nghe tiếng Trung…'); };
      recognition.onend = () => { button.disabled = false; };
      recognition.onresult = event => {
        const input = button.closest('form').querySelector('.search-input');
        input.value = event.results[0][0].transcript;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.focus();
      };
      recognition.onerror = () => window.HoaNguUI.showToast('Không thể nhận giọng nói. Vui lòng kiểm tra quyền micro.', 'error');
      recognition.start();
    });
  });
});
