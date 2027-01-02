// Says that a tap has arrived: the submit button is locked and shows its
// data-sending-text until the next page is there. Also keeps a second tap from
// sending the form twice. Without JavaScript the forms work as usual.

const labels = new Map();

export function lock(button) {
    if (!button?.dataset.sendingText || labels.has(button)) return;
    labels.set(button, button.textContent);
    button.disabled = true;
    button.textContent = button.dataset.sendingText;
}

export function unlock(button) {
    if (!labels.has(button)) return;
    button.textContent = labels.get(button);
    button.disabled = false;
    labels.delete(button);
}

// On the document, so a page's own handlers run first and can hold the form back.
document.addEventListener('submit', (event) => {
    const form = event.target;
    // Forms with a question before sending: confirm.js takes care of the button.
    if (event.defaultPrevented || form.hasAttribute('data-confirm')) return;
    if (form.hasAttribute('data-submitted')) {
        event.preventDefault();
        return;
    }
    if (!event.submitter?.dataset.sendingText) return;
    form.setAttribute('data-submitted', '');
    lock(event.submitter);
});

// Back from another page the browser may restore the locked button.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-submitted]').forEach((form) => form.removeAttribute('data-submitted'));
    [...labels.keys()].forEach(unlock);
});
