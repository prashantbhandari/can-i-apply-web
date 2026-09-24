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

// The sidebar is a fixed off-canvas drawer below the sm breakpoint (opened
// with the header's menu button, closed via its own button, the backdrop,
// or Escape) and a static, collapsible column at sm and up. Collapsed state
// is a desktop-only preference and persists in localStorage; the mobile
// drawer always starts closed.
(() => {
    const sidebar = document.querySelector('[data-sidebar]');

    if (! sidebar) {
        return;
    }

    const backdrop = document.querySelector('[data-sidebar-backdrop]');

    const openSidebar = () => {
        sidebar.classList.remove('-translate-x-full');
        backdrop?.classList.remove('hidden');
    };

    const closeSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        backdrop?.classList.add('hidden');
    };

    document.querySelectorAll('[data-sidebar-open]').forEach((button) => button.addEventListener('click', openSidebar));
    document.querySelectorAll('[data-sidebar-close]').forEach((button) => button.addEventListener('click', closeSidebar));
    backdrop?.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');

            try {
                localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0');
            } catch (e) {}
        });
    });
})();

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
