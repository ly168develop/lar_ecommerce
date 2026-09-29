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

// Product page: gallery thumbnails swap the main image.
document.querySelectorAll('[data-gallery-src]').forEach((thumb) => {
    thumb.addEventListener('click', () => {
        const main = document.getElementById('gallery-main');
        if (main && main.tagName === 'IMG') {
            main.src = thumb.dataset.gallerySrc;
        }
        document.querySelectorAll('[data-gallery-src]').forEach((t) => t.setAttribute('aria-current', String(t === thumb)));
    });
});

// Product page: choosing a variant swaps price, stock message and SKU using server-rendered <template>s.
document.querySelectorAll('#variant-picker input[name="variant_id"]').forEach((radio) => {
    radio.addEventListener('change', () => {
        const price = document.querySelector(`template[data-price-for="${radio.value}"]`);
        const stock = document.querySelector(`template[data-stock-for="${radio.value}"]`);
        if (price) document.getElementById('product-price').replaceChildren(price.content.cloneNode(true));
        if (stock) document.getElementById('product-stock').replaceChildren(stock.content.cloneNode(true));
        const sku = document.getElementById('product-sku');
        if (sku && radio.dataset.sku) sku.textContent = radio.dataset.sku;
    });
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
