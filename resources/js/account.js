// Account requests use the Laravel web session and CSRF protection.
window.HoaNguAccount = {
  async request(path, method = 'GET', data) {
    const response = await fetch(path, {
      method, credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
      ...(data ? { body: JSON.stringify(data) } : {}),
    }).catch(error => {
      error.retryable = error.name === 'TypeError';
      throw error;
    });
    if (response.status === 401 || response.status === 419) {
      location.assign('/login');
      throw new Error('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
    }
    if (!response.ok) {
      const body = await response.json().catch(() => ({}));
      const error = new Error(Object.values(body.errors || {}).flat()[0] || 'Không thể lưu dữ liệu. Vui lòng thử lại.');
      error.retryable = body.retryable !== false && [408, 500, 502, 503, 504].includes(response.status);
      throw error;
    }
    return response.json();
  },
};

const accountData = JSON.parse(document.getElementById('account-data').textContent);
window.HoaNguNotebook = {
  items: accountData.words,
  busy: false,
  getAll() { return this.items; },
  isSaved(word) { return this.items.some(item => item.word === word); },
  async toggle(word, pinyin = '', definition = '') {
    if (!accountData.authenticated) {
      location.assign('/login?return_to=' + encodeURIComponent(location.pathname + location.search));
      return;
    }
    if (this.busy) return;
    this.busy = true;
    try {
      const removing = this.isSaved(word);
      this.items = await window.HoaNguAccount.request('/account/words', removing ? 'DELETE' : 'POST', { word, pinyin, definition });
      window.HoaNguUI.showToast(removing ? 'Đã xóa từ khỏi sổ tay.' : 'Đã lưu từ vào tài khoản.', 'success');
    } catch (error) {
      window.HoaNguUI.showToast(error.message, 'error');
    } finally { this.busy = false; }
  },
  async remove(word) {
    if (this.busy) return;
    this.busy = true;
    try {
      this.items = await window.HoaNguAccount.request('/account/words', 'DELETE', { word });
      window.HoaNguUI.showToast('Đã xóa từ khỏi sổ tay.');
    } catch (error) { window.HoaNguUI.showToast(error.message, 'error'); }
    finally { this.busy = false; }
  },
};

window.addEventListener('load', () => {
  document.querySelectorAll('#login-form, #register-form').forEach(form => {
    form.addEventListener('submit', event => {
      if (event.defaultPrevented || !form.checkValidity()) return;
      if (form.dataset.submitting) { event.preventDefault(); return; }
      form.dataset.submitting = 'true';
      const button = form.querySelector('[type="submit"]');
      button.disabled = true;
      button.textContent = 'Đang xử lý…';
    });
  });
});

window.addEventListener('pageshow', event => {
  if (event.persisted) location.reload();
});
