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
  notebooks: accountData.notebooks || [],
  busy: false,
  getAll(notebookId = null) {
    return notebookId === null ? this.items : this.items.filter(item => String(item.notebook_id) === String(notebookId));
  },
  isSaved(word) { return this.items.some(item => item.word === word); },
  nameFor(notebookId) {
    return this.notebooks.find(notebook => String(notebook.id) === String(notebookId))?.name;
  },
  async save(word, pinyin = '', definition = '') {
    if (!accountData.authenticated) {
      location.assign('/login?return_to=' + encodeURIComponent(location.pathname + location.search));
      return;
    }
    if (this.busy) return;
    this.busy = true;
    try {
      const saved = this.items.find(item => item.word === word);
      const current = this.nameFor(saved?.notebook_id);
      return await this.openEditor({
        title: saved ? 'Chuyển sang sổ tay khác' : 'Lưu vào sổ tay',
        message: current ? `“${word}” đang nằm trong “${current}”.` : `Chọn sổ tay cho “${word}”.`,
        pickDestination: true,
        action: async notebookId => {
          const data = saved ? { word } : { word, pinyin, definition };
          this.items = await window.HoaNguAccount.request('/account/words', saved ? 'PATCH' : 'POST', { ...data, notebook_id: notebookId });
          window.HoaNguUI.showToast(`Đã ${saved ? 'chuyển' : 'lưu'} từ vào “${this.nameFor(notebookId)}”.`, 'success');
        },
      });
    } finally { this.busy = false; }
  },
  async remove(word, notebookId) {
    if (this.busy) return;
    this.busy = true;
    try {
      this.items = await window.HoaNguAccount.request('/account/words', 'DELETE', { word, notebook_id: notebookId });
      if (!this.isSaved(word)) window.HoaNguUI.showToast('Đã xóa từ khỏi sổ tay.');
    } catch (error) { window.HoaNguUI.showToast(error.message, 'error'); }
    finally { this.busy = false; }
  },
  async editNotebook(notebook = null) {
    return this.openEditor({
      title: notebook ? 'Chỉnh sửa sổ tay' : 'Tạo sổ tay mới',
      notebook,
      action: details => window.HoaNguAccount.request(
        notebook ? `/account/notebooks/${notebook.id}` : '/account/notebooks',
        notebook ? 'PATCH' : 'POST',
        details
      ),
    });
  },
  openEditor({ title, message = '', notebook, pickDestination = false, action }) {
    const dialog = document.getElementById('personal-notebook-dialog');
    if (dialog.open) return Promise.resolve(false);
    const form = dialog.querySelector('form');
    const select = form.elements.destination;
    const name = form.elements.name;
    const description = form.elements.description;
    const selectField = document.getElementById('notebook-destination-field');
    const detailsFields = document.getElementById('notebook-details-fields');
    const submit = form.querySelector('[type="submit"]');
    const cancel = form.querySelector('[data-cancel]');
    const error = document.getElementById('notebook-dialog-error');
    const hasChoices = pickDestination && this.notebooks.length > 0;
    let saving = false;

    document.getElementById('notebook-dialog-title').textContent = title;
    document.getElementById('notebook-dialog-message').textContent = message;
    error.hidden = true;
    name.value = notebook?.name || '';
    description.value = notebook?.description || '';
    select.replaceChildren(
      new Option('Chọn sổ tay', ''),
      ...this.notebooks.map(item => new Option(item.name, item.id)),
      new Option('+ Tạo sổ tay mới', 'new')
    );
    select.value = hasChoices ? '' : 'new';
    selectField.hidden = !hasChoices;
    select.disabled = !hasChoices;
    select.required = hasChoices;
    const updateFields = () => {
      const enteringDetails = !pickDestination || select.value === 'new';
      detailsFields.hidden = !enteringDetails;
      name.required = enteringDetails;
      name.disabled = description.disabled = !enteringDetails;
      submit.textContent = enteringDetails && !pickDestination && !notebook ? 'Tạo sổ tay' : 'Lưu';
    };
    updateFields();
    select.onchange = updateFields;
    cancel.onclick = () => dialog.close('cancelled');
    dialog.onkeydown = event => event.stopPropagation();
    dialog.oncancel = event => {
      event.preventDefault();
      if (!saving) dialog.close('cancelled');
    };

    const previousFocus = document.activeElement;
    return new Promise(resolve => {
      form.onsubmit = async event => {
        event.preventDefault();
        if (saving) return;
        const details = { name: name.value.trim(), description: description.value.trim() };
        let destination = select.value;
        saving = submit.disabled = cancel.disabled = true;
        form.setAttribute('aria-busy', 'true');
        error.hidden = true;
        try {
          if (pickDestination && destination === 'new') {
            const created = await window.HoaNguAccount.request('/account/notebooks', 'POST', details);
            this.notebooks.push(created);
            destination = String(created.id);
            select.add(new Option(created.name, created.id), select.options.length - 1);
            select.value = destination;
            updateFields();
          }
          await action(pickDestination ? Number(destination) : details);
          dialog.close('saved');
        } catch (failure) {
          error.textContent = failure.message;
          error.hidden = false;
        } finally {
          saving = submit.disabled = cancel.disabled = false;
          form.removeAttribute('aria-busy');
        }
      };
      dialog.addEventListener('close', () => {
        if (previousFocus?.isConnected) previousFocus.focus();
        resolve(dialog.returnValue === 'saved');
      }, { once: true });
      dialog.showModal();
      (hasChoices ? select : name).focus();
    });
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
