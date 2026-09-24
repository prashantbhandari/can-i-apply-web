// A form marked data-confirm asks before submitting, and blocks the
// data-loading-text handler below from running when the user backs out.
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (! confirm(form.dataset.confirm)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    });
});

// Disable a form's submit button (or loading-label trigger) while it is
// being processed. Analysis and resume parsing call an LLM and can take a
// while, so this stops accidental double submissions.
document.querySelectorAll('form[data-loading-text]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]');

        if (button) {
            button.disabled = true;
            button.textContent = form.dataset.loadingText;
        }

        const label = form.querySelector('[data-loading-label]');

        if (label) {
            label.textContent = form.dataset.loadingText;
            label.closest('label')?.classList.add('pointer-events-none', 'opacity-60');
        }
    });
});

// A file input marked data-auto-submit submits its form as soon as a file is
// chosen, so picking a resume doesn't need a separate "Upload" click.
document.querySelectorAll('input[type="file"][data-auto-submit]').forEach((input) => {
    input.addEventListener('change', () => {
        if (input.files && input.files.length > 0) {
            input.form?.requestSubmit();
        }
    });
});

// Mobile nav toggle: the panel is `hidden` (and always `sm:hidden`) by
// default; an inline `display` wins over both, so it can't fight the
// desktop breakpoint class when opened.
document.querySelectorAll('[data-nav-toggle]').forEach((button) => {
    const panel = document.getElementById(button.dataset.navToggle);
    const iconOpen = button.querySelector('[data-nav-icon-open]');
    const iconClose = button.querySelector('[data-nav-icon-close]');

    button.addEventListener('click', () => {
        const isOpen = panel.style.display === 'flex';

        panel.style.display = isOpen ? '' : 'flex';
        button.setAttribute('aria-expanded', String(!isOpen));
        iconOpen?.classList.toggle('hidden', !isOpen);
        iconClose?.classList.toggle('hidden', isOpen);
    });
});

// Picking an OpenAI-compatible preset fills in its base URL.
document.querySelectorAll('select[data-base-urls]').forEach((select) => {
    const urls = JSON.parse(select.dataset.baseUrls);

    select.addEventListener('change', () => {
        const input = document.getElementById('base_url');

        if (urls[select.value] && input) {
            input.value = urls[select.value];
        }
    });
});

import './profile-form';
