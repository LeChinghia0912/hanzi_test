document.querySelectorAll('[data-import-form]').forEach(form => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = button.dataset.busyLabel;
        form.setAttribute('aria-busy', 'true');
    });
});
window.addEventListener('pageshow', event => { if (event.persisted) window.location.reload(); });
const previewBody = document.getElementById('preview-rows');
if (previewBody) {
    const rows = Array.from(previewBody.rows);
    const search = document.getElementById('preview-search');
    const previous = document.getElementById('preview-prev');
    const next = document.getElementById('preview-next');
    const normalize = value => value.toLocaleLowerCase('vi').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
    const entries = rows.map(row => ({ row, text: normalize(row.textContent) }));
    let page = 0;
    const render = () => {
        const query = normalize(search.value.trim());
        const filtered = entries.filter(entry => entry.text.includes(query));
        const pages = Math.max(1, Math.ceil(filtered.length / 25));
        page = Math.min(page, pages - 1);
        rows.forEach(row => { row.hidden = true; });
        filtered.slice(page * 25, (page + 1) * 25).forEach(entry => { entry.row.hidden = false; });
        document.getElementById('preview-count').textContent = `${filtered.length} / ${rows.length} từ`;
        document.getElementById('preview-page').textContent = `Trang ${page + 1} / ${pages}`;
        document.getElementById('preview-empty').hidden = filtered.length > 0;
        document.getElementById('preview-pagination').hidden = filtered.length <= 25;
        previous.disabled = page === 0;
        next.disabled = page >= pages - 1;
    };
    search.addEventListener('input', () => { page = 0; render(); });
    previous.addEventListener('click', () => { page--; render(); });
    next.addEventListener('click', () => { page++; render(); });
    render();
}
