// Ticks checklist points without reloading the page. Without JavaScript the
// forms still work: they post and the page comes back at the same point.

const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function updateProgress(done, total) {
    const bar = document.querySelector('[data-progress-bar]');
    const text = document.querySelector('[data-progress-text]');
    const missing = document.querySelector('[data-missing]');
    if (bar) bar.style.width = `${total > 0 ? Math.round((done / total) * 100) : 100}%`;
    if (bar?.parentElement) bar.parentElement.setAttribute('aria-valuenow', String(done));
    if (text) text.textContent = `${done} von ${total} erledigt`;
    if (missing) {
        const open = total - done;
        missing.textContent = open === 1 ? 'Noch 1 Punkt offen' : `Noch ${open} Punkte offen`;
        missing.hidden = open <= 0;
    }
}

async function send(form, body) {
    const response = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body,
        credentials: 'same-origin',
    });
    if (!response.ok) throw new Error(String(response.status));
    return response.json();
}

document.querySelectorAll('[data-check-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button');
        const input = form.querySelector('input[name="checked"]');
        button.disabled = true;
        try {
            const data = await send(form, new FormData(form));
            const box = form.querySelector('.check');
            const title = form.querySelector('[data-title]');
            box.classList.toggle('check-on', data.checked);
            title.classList.toggle('line-through', data.checked);
            title.classList.toggle('text-muted', data.checked);
            button.setAttribute('aria-pressed', data.checked ? 'true' : 'false');
            input.value = data.checked ? '0' : '1';
            updateProgress(data.done, data.total);
        } catch {
            form.submit();
        } finally {
            button.disabled = false;
        }
    });
});

// Photo points: choosing or taking a photo uploads it right away.
document.querySelectorAll('[data-photo-input]').forEach((input) => {
    input.addEventListener('change', () => {
        if (input.files && input.files.length > 0) input.form.submit();
    });
});
