// A <details data-dropdown> menu (e.g. the tailored-resume download button)
// closes itself when a link inside it is clicked, when Escape is pressed, or
// when the user clicks outside it — a plain <details> only opens/closes on
// its own summary otherwise.
document.querySelectorAll('details[data-dropdown]').forEach((menu) => {
    menu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => menu.removeAttribute('open'));
    });
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('details[data-dropdown][open]').forEach((menu) => {
        if (! menu.contains(event.target)) {
            menu.removeAttribute('open');
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('details[data-dropdown][open]').forEach((menu) => menu.removeAttribute('open'));
    }
});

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

// A hidden input marked data-mirror="<selector>" takes that field's current
// value when its own form is submitted, so a second form can send text the
// user has edited but not saved (e.g. requesting cover letter changes).
document.querySelectorAll('input[data-mirror]').forEach((input) => {
    input.form?.addEventListener('submit', () => {
        input.value = document.querySelector(input.dataset.mirror)?.value ?? '';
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

// A wrapper marked data-title-editor toggles between a display block
// (data-title-display, e.g. the page heading plus a pencil button) and an
// edit form (data-title-edit-form, hidden by default) when its
// data-title-edit-trigger button is clicked. Escape or the cancel button
// reverts the input and switches back without submitting.
document.querySelectorAll('[data-title-editor]').forEach((wrapper) => {
    const display = wrapper.querySelector('[data-title-display]');
    const form = wrapper.querySelector('[data-title-edit-form]');
    const input = form?.querySelector('input[name="job_title"]');

    if (! display || ! form || ! input) {
        return;
    }

    const original = input.value;

    const showForm = () => {
        display.classList.add('hidden');
        form.classList.remove('hidden');
        input.focus();
        input.select();
    };

    const showDisplay = () => {
        input.value = original;
        form.classList.add('hidden');
        display.classList.remove('hidden');
    };

    wrapper.querySelector('[data-title-edit-trigger]')?.addEventListener('click', showForm);
    wrapper.querySelector('[data-title-edit-cancel]')?.addEventListener('click', showDisplay);

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            showDisplay();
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

// A button marked data-copy="<selector>" copies that element's text and shows
// a tick for a moment. The text is selected first and copied with execCommand
// when the Clipboard API is missing (pages served over plain HTTP).
document.querySelectorAll('button[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        const source = document.querySelector(button.dataset.copy);

        if (! source) {
            return;
        }

        window.getSelection().selectAllChildren(source);

        try {
            if (navigator.clipboard) {
                await navigator.clipboard.writeText(source.textContent.trim());
            } else if (! document.execCommand('copy')) {
                return;
            }
        } catch (e) {
            return;
        }

        const toggle = () => button.querySelectorAll('svg').forEach((icon) => icon.classList.toggle('hidden'));

        button.disabled = true;
        toggle();
        setTimeout(() => {
            toggle();
            button.disabled = false;
        }, 2000);
    });
});

import './job-search';
import './profile-form';

// The "ask about this job" chat on an analysis page: Enter sends (Shift+Enter
// adds a line), a suggestion chip fills the box, the thread opens scrolled to
// the latest answer, and the pending question is shown while the LLM replies.
document.querySelectorAll('[data-job-chat]').forEach((chat) => {
    const thread = chat.querySelector('[data-job-chat-thread]');
    const input = chat.querySelector('[data-job-chat-input]');
    const form = input?.form;

    if (! thread || ! input || ! form) {
        return;
    }

    thread.scrollTop = thread.scrollHeight;

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && ! event.shiftKey && ! event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    chat.querySelectorAll('[data-job-chat-suggestion]').forEach((chip) => {
        chip.addEventListener('click', () => {
            input.value = chip.textContent.trim();
            input.focus();
        });
    });

    form.addEventListener('submit', (event) => {
        if (input.value.trim() === '') {
            event.preventDefault();

            return;
        }

        chat.querySelector('[data-job-chat-empty]')?.remove();

        const bubble = (text, classes, alignEnd) => {
            const row = document.createElement('div');
            row.className = alignEnd ? 'flex justify-end' : 'flex';
            const p = document.createElement('p');
            p.className = `max-w-[85%] whitespace-pre-line rounded-xl px-3.5 py-2.5 text-sm ${classes}`;
            p.textContent = text;
            row.append(p);
            thread.append(row);
        };

        bubble(input.value.trim(), 'bg-primary-strong text-primary-fg', true);
        bubble('Thinking…', 'bg-surface-2 text-ink-faint animate-pulse', false);
        thread.scrollTop = thread.scrollHeight;
        input.readOnly = true;
    });
});
