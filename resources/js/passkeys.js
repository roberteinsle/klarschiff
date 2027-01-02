import { Passkeys } from '@laravel/passkeys';
import { lock, unlock } from './sending';

// Messages in the app's tone (docs/design.md, section 8).
const messages = {
    unsupported: 'Dieses Gerät kann keine Passkeys. Melde dich bitte per E-Mail-Link an.',
    cancelled: 'Abgebrochen. Du kannst es jederzeit noch einmal versuchen.',
    failed: 'Das hat nicht geklappt. Versuch es bitte noch einmal.',
};

function showError(target, text) {
    if (!target) return;
    target.textContent = text;
    target.hidden = false;
}

function errorText(error) {
    if (error && error.name === 'NotAllowedError') return messages.cancelled;
    return messages.failed;
}

document.querySelectorAll('[data-passkey-login]').forEach((button) => {
    const errorBox = document.querySelector(button.dataset.errorTarget);

    if (!window.PublicKeyCredential) {
        button.disabled = true;
        showError(errorBox, messages.unsupported);
        return;
    }

    button.addEventListener('click', async () => {
        lock(button);
        try {
            const response = await Passkeys.verify({ remember: true });
            window.location.href = response?.redirect ?? '/start';
        } catch (error) {
            showError(errorBox, errorText(error));
            unlock(button);
        }
    });
});

document.querySelectorAll('[data-passkey-register]').forEach((form) => {
    const errorBox = document.querySelector(form.dataset.errorTarget);

    if (!window.PublicKeyCredential) {
        form.querySelector('button').disabled = true;
        showError(errorBox, messages.unsupported);
        return;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button');
        const name = form.querySelector('input[name="name"]').value.trim() || 'Mein Gerät';
        lock(button);
        try {
            await Passkeys.register({ name });
            window.location.reload();
        } catch (error) {
            showError(errorBox, errorText(error));
            unlock(button);
        }
    });
});
