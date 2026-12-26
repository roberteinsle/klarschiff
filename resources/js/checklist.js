// Ticks checklist points without reloading the page. Without JavaScript the
// forms still work: they post and the page comes back at the same point.

const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function firstOpen() {
    return document.querySelector('[data-checklist-item][data-open="1"]');
}

function updateProgress(done, total, open) {
    const bar = document.querySelector('[data-progress-bar]');
    const text = document.querySelector('[data-progress-text]');
    const missing = document.querySelector('[data-missing]');
    const missingText = document.querySelector('[data-missing-text]');
    const button = document.querySelector('[data-open-count]');
    const next = document.querySelector('[data-next-open]');
    if (bar) bar.style.width = `${total > 0 ? Math.round((done / total) * 100) : 100}%`;
    if (bar?.parentElement) bar.parentElement.setAttribute('aria-valuenow', String(done));
    if (text) text.textContent = `${done} von ${total} erledigt`;
    if (button) button.dataset.openCount = String(open);
    if (missing && missingText) {
        missingText.textContent = `${open === 1 ? 'Noch 1 Punkt offen' : `Noch ${open} Punkte offen`}. Abschließen geht erst, wenn alles erledigt ist.`;
        missing.hidden = open <= 0;
    }
    if (next) {
        const row = firstOpen();
        next.hidden = !row;
        if (row) next.setAttribute('href', `#${row.id}`);
    }
}

// Reminders: "Wäsche in den Trockner" a set time after a point was ticked.
// Shown at the top of the list; when due, the phone vibrates and, if the
// cleaner allowed it, shows a notification. Only while the page is open.
const timers = new Map();

function timeLabel(date) {
    return `um ${date.toLocaleTimeString('de-DE', { hour: '2-digit', minute: '2-digit', timeZone: 'Europe/Berlin' })} Uhr`;
}

function fire(banner) {
    banner.classList.add('text-danger');
    banner.querySelector('[data-reminder-time]').textContent = 'jetzt fällig';
    navigator.vibrate?.([300, 150, 300]);
    const text = banner.querySelector('.font-semibold')?.textContent ?? 'Erinnerung';
    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification(text);
    }
}

function schedule(banner) {
    clearTimeout(timers.get(banner));
    const due = banner.dataset.due ? new Date(banner.dataset.due) : null;
    if (!due) return;
    const wait = due.getTime() - Date.now();
    if (wait <= 0) {
        banner.classList.add('text-danger');
        banner.querySelector('[data-reminder-time]').textContent = 'jetzt fällig';
        return;
    }
    banner.classList.remove('text-danger');
    banner.querySelector('[data-reminder-time]').textContent = timeLabel(due);
    // Browsers cap timers at about 24 days; reminders are at most 10 hours.
    timers.set(banner, setTimeout(() => fire(banner), wait));
}

function toggleReminder(itemId, checked) {
    const banner = document.querySelector(`[data-reminder][data-item="${itemId}"]`);
    if (!banner) return;
    if (checked) {
        banner.dataset.due = new Date(Date.now() + Number(banner.dataset.minutes) * 60000).toISOString();
        banner.hidden = false;
        if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission();
        schedule(banner);
    } else {
        clearTimeout(timers.get(banner));
        banner.dataset.due = '';
        banner.hidden = true;
    }
}

document.querySelectorAll('[data-reminder]').forEach((banner) => schedule(banner));
// Shows the first open point instead of sending a completion that cannot work.
function showFirstOpen() {
    const row = firstOpen();
    if (!row) return;
    row.scrollIntoView({ behavior: 'smooth', block: 'center' });
    row.classList.add('checklist-highlight');
    setTimeout(() => row.classList.remove('checklist-highlight'), 2500);
}

document.querySelector('[data-complete-form]')?.addEventListener('submit', (event) => {
    // "Speichern" of the report shares this form and always works.
    if (event.submitter?.hasAttribute('data-save-report')) return;
    const button = event.currentTarget.querySelector('[data-open-count]');
    if (Number(button?.dataset.openCount ?? 0) > 0) {
        event.preventDefault();
        const missing = document.querySelector('[data-missing]');
        missing?.classList.remove('animate-pulse');
        void missing?.offsetWidth;
        missing?.classList.add('animate-pulse');
        showFirstOpen();
    }
});

document.querySelector('[data-next-open]')?.addEventListener('click', (event) => {
    event.preventDefault();
    showFirstOpen();
});

async function send(form, body) {
    const response = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body,
        credentials: 'same-origin',
    });
    if (!response.ok) {
        const error = new Error(String(response.status));
        error.status = response.status;
        if (response.status === 422) error.errors = (await response.json().catch(() => ({}))).errors;
        throw error;
    }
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
            if (data.reload) {
                window.location.reload();
                return;
            }
            const box = form.querySelector('.check');
            const title = form.querySelector('[data-title]');
            box.classList.toggle('check-on', data.checked);
            title.classList.toggle('line-through', data.checked);
            title.classList.toggle('text-muted', data.checked);
            button.setAttribute('aria-pressed', data.checked ? 'true' : 'false');
            input.value = data.checked ? '0' : '1';
            updateProgress(data.done, data.total);
            toggleReminder(form.closest('[data-checklist-item]')?.dataset.item, data.checked);
            form.closest('[data-checklist-item]').dataset.open = data.checked ? '0' : '1';
            updateProgress(data.done, data.total, data.open);
        } catch {
            form.submit();
        } finally {
            button.disabled = false;
        }
    });
});

// Photo points: choosing or taking a photo uploads it right away. The row says
// so and ignores taps until the answer is there.
document.querySelectorAll('[data-photo-form]').forEach((form) => {
    const input = form.querySelector('[data-photo-input]');
    const hint = form.querySelector('[data-photo-hint]');
    const status = form.querySelector('[data-photo-status]');
    const problem = form.querySelector('[data-photo-error]');

    const setSending = (sending) => {
        form.toggleAttribute('data-sending', sending);
        form.setAttribute('aria-busy', String(sending));
        hint.hidden = sending;
        status.textContent = sending ? status.dataset.text : '';
    };

    form.addEventListener('click', (event) => {
        if (form.hasAttribute('data-sending')) event.preventDefault();
    });

    input.addEventListener('change', async () => {
        if (!input.files || input.files.length === 0 || form.hasAttribute('data-sending')) return;
        const body = new FormData(form);
        problem.textContent = '';
        setSending(true);
        try {
            await send(form, body);
            window.location.hash = form.closest('[data-checklist-item]').id;
            window.location.reload();
        } catch (error) {
            // Signed out or session expired: the page itself leads to the login.
            if (error.status === 401 || error.status === 419) {
                window.location.reload();
                return;
            }
            problem.textContent = Object.values(error.errors ?? {}).flat()[0] ?? problem.dataset.text;
            input.value = '';
            setSending(false);
        }
    });
});

// A defect may carry a photo, too: lock the button while it is on its way.
document.querySelectorAll('[data-defect-form]').forEach((form) => {
    const button = form.querySelector('[data-sending-text]');
    const label = button.textContent;
    form.addEventListener('submit', () => {
        button.disabled = true;
        button.textContent = button.dataset.sendingText;
    });
    // Back from an error page the browser may restore the locked button.
    window.addEventListener('pageshow', () => {
        button.disabled = false;
        button.textContent = label;
    });
});

// Unsaved text in "Mängel und Hinweise" survives reloads (photo, "zuerst
// erledigen"). Kept in this tab only, and only until the server has a newer text.
const reportKey = `klarschiff.report.${window.location.pathname}`;
const report = document.querySelector('#report');

function storeDraft(draft) {
    try {
        if (draft) sessionStorage.setItem(reportKey, JSON.stringify(draft));
        else sessionStorage.removeItem(reportKey);
    } catch {
        // Storage blocked: the text is still saved by both buttons.
    }
}

function readDraft() {
    try {
        return JSON.parse(sessionStorage.getItem(reportKey) ?? 'null');
    } catch {
        return null;
    }
}

if (report) {
    const saved = report.defaultValue;
    const draft = readDraft();
    if (draft && draft.saved === saved) report.value = draft.text;
    else storeDraft(null);
    report.addEventListener('input', () => storeDraft(report.value === saved ? null : { saved, text: report.value }));
} else {
    storeDraft(null);
}
