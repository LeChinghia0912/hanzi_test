// Shared, styled dialogs. Serialize requests so confirmations never overlap.
(() => {
  let queue = Promise.resolve();
  const open = (message, options = {}) => {
    const task = queue.then(() => new Promise(resolve => {
      const previousFocus = document.activeElement;
      const previousOverflow = document.body.style.overflow;
      const dialog = document.createElement('dialog');
      dialog.className = 'app-dialog';
      dialog.setAttribute('aria-labelledby', 'app-dialog-title');
      dialog.setAttribute('aria-describedby', 'app-dialog-message');
      const title = document.createElement('h2');
      title.id = 'app-dialog-title';
      title.textContent = options.title || (options.confirmation ? 'Xác nhận thao tác' : 'Thông báo');
      const content = document.createElement('p');
      content.id = 'app-dialog-message';
      content.textContent = String(message);
      const actions = document.createElement('div');
      actions.className = 'app-dialog-actions';
      const accept = document.createElement('button');
      accept.type = 'button';
      accept.className = 'app-dialog-button app-dialog-accept';
      accept.textContent = options.acceptLabel || (options.confirmation ? 'Đồng ý' : 'Đã hiểu');
      accept.addEventListener('click', () => dialog.close('accepted'));
      let cancel;
      if (options.confirmation) {
        cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'app-dialog-button';
        cancel.textContent = 'Hủy';
        cancel.addEventListener('click', () => dialog.close('cancelled'));
        actions.appendChild(cancel);
      }
      actions.appendChild(accept);
      dialog.append(title, content, actions);
      // Do not let Space, arrows or Enter trigger the page behind the popup.
      dialog.addEventListener('keydown', event => event.stopPropagation());
      dialog.addEventListener('cancel', event => {
        event.preventDefault();
        dialog.close('cancelled');
      });
      dialog.addEventListener('close', () => {
        const accepted = dialog.returnValue === 'accepted';
        dialog.remove();
        document.body.style.overflow = previousOverflow;
        if (previousFocus && previousFocus.isConnected) previousFocus.focus();
        resolve(accepted);
      }, { once: true });
      document.body.appendChild(dialog);
      dialog.showModal();
      document.body.style.overflow = 'hidden';
      (cancel || accept).focus();
    }));
    queue = task.catch(() => {});
    return task;
  };
  window.HoaNguDialog = {
    notify: (message, options = {}) => open(message, { ...options, confirmation: false }),
    confirm: (message, options = {}) => open(message, { ...options, confirmation: true }),
  };
})();
