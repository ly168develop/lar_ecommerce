import '@fontsource-variable/dm-sans';
import '@fontsource-variable/caveat';
import '../scss/app.scss';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Desktop nav: dropdowns open on hover (CSS), so a click on the parent link should just follow it.
// Below lg the same link keeps toggling the submenu inside the collapsed menu.
const desktopNav = window.matchMedia('(min-width: 992px)');
document.querySelectorAll('.site-nav .dropdown-toggle').forEach((link) => {
    link.addEventListener('click', (event) => {
        if (desktopNav.matches) {
            event.stopPropagation(); // keep Bootstrap's toggle handler out; default navigation proceeds
        }
    });
});

// Password fields: the eye button toggles between hidden and visible text.
document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        button.querySelector('i')?.classList.replace(show ? 'bi-eye' : 'bi-eye-slash', show ? 'bi-eye-slash' : 'bi-eye');
    });
});

// Controls marked data-auto-submit submit their form as soon as they change (replaces an inline onchange).
document.querySelectorAll('[data-auto-submit]').forEach((control) => {
    control.addEventListener('change', () => control.form?.submit());
});

// Checkout: show the new-address fields only when "Dùng địa chỉ mới" is chosen.
(() => {
    const panel = document.getElementById('new-address');
    const radios = document.querySelectorAll('input[name="address_id"]');
    if (!panel || !radios.length) return;
    const sync = () => { panel.hidden = !document.getElementById('addr-new')?.checked; };
    radios.forEach((radio) => radio.addEventListener('change', sync));
})();

// Admin forms: warn before leaving the page with unsaved changes.
if (document.querySelector('[data-warn-unsaved]')) {
    let dirty = false;
    document.querySelectorAll('main form[method="post" i]').forEach((form) => {
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('submit', () => { dirty = false; });
    });
    window.addEventListener('beforeunload', (event) => {
        if (dirty) {
            event.preventDefault();
        }
    });
}

// After a failed submit the page is re-rendered with errors: put the cursor on the first invalid field.
const firstInvalid = document.querySelector('.is-invalid');
if (firstInvalid && !document.activeElement?.matches('input, textarea, select')) {
    firstInvalid.focus({ preventScroll: true });
    firstInvalid.scrollIntoView({ block: 'center', behavior: 'auto' });
}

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
            main.alt = thumb.dataset.galleryAlt ?? main.alt;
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

// Charts: Chart.js is fetched only on pages that contain a <canvas data-chart>.
const chartCanvases = document.querySelectorAll('canvas[data-chart]');
if (chartCanvases.length) {
    import('chart.js/auto').then(({ default: Chart }) => {
        const palette = ['#b4472b', '#2f6f8f', '#3f7d4e', '#c98a1b', '#6b6660', '#7a4e9e', '#b3261e'];
        const formats = {
            money: (v) => new Intl.NumberFormat('vi-VN').format(v) + ' ₫',
            number: (v) => new Intl.NumberFormat('vi-VN').format(v),
        };

        chartCanvases.forEach((canvas) => {
            const cfg = JSON.parse(canvas.dataset.chart);
            const format = formats[cfg.format] ?? formats.number;
            const circular = ['doughnut', 'pie'].includes(cfg.type);
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            new Chart(canvas, {
                type: cfg.type,
                data: {
                    labels: cfg.labels,
                    datasets: cfg.datasets.map((d, i) => ({
                        borderWidth: circular ? 1 : 2,
                        tension: 0.25,
                        pointRadius: cfg.labels.length > 45 ? 0 : 2,
                        borderColor: circular ? '#fff' : palette[i % palette.length],
                        backgroundColor: circular ? palette : palette[i % palette.length] + (cfg.type === 'bar' ? '' : '22'),
                        fill: cfg.type === 'line',
                        ...d,
                    })),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: reduced ? false : undefined,
                    plugins: {
                        legend: { display: circular || cfg.datasets.length > 1, position: 'bottom' },
                        tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label ? ctx.dataset.label + ': ' : ''}${format(ctx.parsed.y ?? ctx.parsed)}` } },
                    },
                    scales: circular ? {} : {
                        x: { grid: { display: false }, ticks: { maxTicksLimit: 12 } },
                        y: { beginAtZero: true, ticks: { callback: (v) => format(v) } },
                    },
                },
            });
        });
    });
}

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
