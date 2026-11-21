import * as bootstrap from 'bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// <form data-confirm="Question?">: ask before sending. The Content-Security-Policy blocks inline
// onsubmit="" handlers, so every page uses this instead. It listens in the capture phase, so a
// Cancel stops the form's own submit listeners (busy buttons and the like) as well.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;

    if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);
