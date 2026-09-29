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
