import '@fontsource-variable/dm-sans';
import '@fontsource-variable/fraunces';
import '../scss/app.scss';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Prevent double submits: disable the submit button and show a busy state.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.dataset.noLoading !== undefined) {
        return;
    }
    const button = form.querySelector('button[type="submit"]');
    if (button && !button.disabled) {
        // Defer so the form's own submission still carries the button's value.
        setTimeout(() => {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        }, 0);
    }
});

// Flash toasts rendered by <x-ui.toast-container>.
document.querySelectorAll('.toast').forEach((el) => bootstrap.Toast.getOrCreateInstance(el).show());

// Shared confirmation dialog: <button data-confirm data-action data-method data-message [data-status] [data-confirm-label]>.
const confirmModal = document.getElementById('confirmModal');
if (confirmModal) {
    const modal = bootstrap.Modal.getOrCreateInstance(confirmModal);
    const form = document.getElementById('confirmModalForm');
    const statusInput = document.getElementById('confirmModalStatus');

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-confirm]');
        if (!trigger) {
            return;
        }
        form.action = trigger.dataset.action;
        document.getElementById('confirmModalMethod').value = trigger.dataset.method ?? 'POST';
        document.getElementById('confirmModalMessage').textContent = trigger.dataset.message ?? 'Bạn có chắc chắn?';
        document.getElementById('confirmModalSubmit').textContent = trigger.dataset.confirmLabel ?? 'Xác nhận';
        statusInput.disabled = trigger.dataset.status === undefined;
        statusInput.value = trigger.dataset.status ?? '';
        modal.show();
    });
}
