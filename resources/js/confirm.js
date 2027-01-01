// Asks before something is lost: a form with data-confirm opens the dialog with
// that id, and only its submit button sends the form. Without JavaScript the
// form still works, just without the question.

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    const dialog = document.getElementById(form.dataset.confirm);
    if (!dialog?.showModal) return;

    const confirm = dialog.querySelector('[data-confirm-submit]');
    const label = confirm.textContent;

    form.addEventListener('submit', (event) => {
        if (event.submitter !== confirm) {
            event.preventDefault();
            dialog.showModal();
            return;
        }
        // On its way: say so and ignore further taps.
        confirm.disabled = true;
        confirm.textContent = confirm.dataset.sendingText;
    });

    dialog.querySelectorAll('[data-confirm-close]').forEach((button) => {
        button.addEventListener('click', () => dialog.close());
    });

    // Back from another page the browser may restore the open, locked dialog.
    window.addEventListener('pageshow', () => {
        confirm.disabled = false;
        confirm.textContent = label;
        if (dialog.open) dialog.close();
    });
});
