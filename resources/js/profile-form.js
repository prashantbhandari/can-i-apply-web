// Behaviour for the profile form: chip inputs, conditional sub-fields,
// add/remove rows, and the live completeness meter.
import { completeness, profileFromFormData, validateProfile } from './profile-rules';

const form = document.querySelector('[data-profile-form]');

if (form) {
    initTagInputs();
    initConditionalFields();
    initRepeatableRows();
    initLiveSummary();
}

function element(tag, className, text) {
    const node = document.createElement(tag);

    node.className = className ?? '';

    if (text !== undefined) {
        node.textContent = text;
    }

    return node;
}

function notify(node) {
    node.dispatchEvent(new Event('change', { bubbles: true }));
}

/**
 * Turn each [data-tag-input] wrapper into a chip editor. Enter or comma adds
 * the typed value, Backspace on an empty box removes the last chip, and each
 * chip is mirrored by a hidden input so the form submits `name[]` values.
 */
function initTagInputs() {
    form.querySelectorAll('[data-tag-input]').forEach((wrap) => {
        const input = wrap.querySelector('input[type="text"]');
        const chips = element('span', 'contents');
        let tags = JSON.parse(wrap.dataset.tags || '[]');

        wrap.insertBefore(chips, input);

        const render = () => {
            chips.replaceChildren(
                ...tags.flatMap((tag, index) => {
                    const remove = element('button', 'cursor-pointer border-0 bg-transparent px-0.5 text-sm leading-none text-ink-faint hover:text-danger-text', '×');
                    remove.type = 'button';
                    remove.setAttribute('aria-label', `Remove ${tag}`);
                    remove.addEventListener('click', () => {
                        tags.splice(index, 1);
                        render();
                        notify(wrap);
                    });

                    const chip = element('span', 'inline-flex items-center gap-1 rounded-full bg-surface py-0.5 pl-2.5 pr-1.5 text-[13px] text-ink', tag);
                    chip.append(remove);

                    const hidden = element('input');
                    hidden.type = 'hidden';
                    hidden.name = wrap.dataset.name;
                    hidden.value = tag;

                    return [chip, hidden];
                }),
            );
        };

        const commit = () => {
            const added = input.value
                .split(',')
                .map((piece) => piece.trim())
                .filter((piece) => piece !== '' && !tags.some((tag) => tag.toLowerCase() === piece.toLowerCase()));

            input.value = '';

            if (added.length > 0) {
                tags = [...tags, ...new Set(added)];
                render();
                notify(wrap);
            }
        };

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ',') {
                event.preventDefault();
                commit();
            } else if (event.key === 'Backspace' && input.value === '' && tags.length > 0) {
                tags.pop();
                render();
                notify(wrap);
            }
        });
        input.addEventListener('blur', commit);

        render();
    });
}

/**
 * A checkbox with data-controls="id" shows the element with that id only
 * while it is ticked.
 */
function initConditionalFields() {
    form.querySelectorAll('[data-controls]').forEach((checkbox) => {
        const target = document.getElementById(checkbox.dataset.controls);
        const sync = () => {
            target.hidden = !checkbox.checked;
        };

        checkbox.addEventListener('change', sync);
        sync();
    });
}

/**
 * "+ Add" buttons clone the group's <template>, swapping __INDEX__ for the
 * next row number; "Remove" drops its row.
 */
function initRepeatableRows() {
    form.addEventListener('click', (event) => {
        const add = event.target.closest('[data-add-row]');

        if (add) {
            const group = add.dataset.addRow;
            const container = form.querySelector(`[data-repeat="${group}"]`);
            const template = form.querySelector(`[data-repeat-template="${group}"]`);
            const index = Number(container.dataset.nextIndex);

            container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index));
            container.dataset.nextIndex = index + 1;
            container.lastElementChild.querySelector('input[type="text"]').focus();
            notify(container);

            return;
        }

        const remove = event.target.closest('[data-remove-row]');

        if (remove) {
            const container = remove.closest('[data-repeat]');

            remove.closest('[data-repeat-row]').remove();
            notify(container);
        }
    });
}

const EXCLAMATION_TRIANGLE_SVG = '<svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" /></svg>';

function renderMessages(id, heading, items) {
    const box = document.getElementById(id);

    box.replaceChildren();
    box.classList.toggle('hidden', items.length === 0);

    if (items.length > 0) {
        const icon = element('span');
        icon.innerHTML = EXCLAMATION_TRIANGLE_SVG;

        const list = element('ul', 'mt-1 list-disc pl-[18px]');
        list.append(...items.map((item) => element('li', '', item)));

        const body = element('div');
        body.append(element('strong', '', heading), list);

        box.append(icon.firstElementChild, body);
    }
}

/**
 * Keep the completeness meter and the "still needed" boxes in step with the
 * form as it is edited, and fade the save confirmation after a few seconds.
 */
function initLiveSummary() {
    const bar = document.getElementById('completeness-bar');
    const percent = document.getElementById('completeness-pct');
    const status = document.getElementById('status');
    const timezone = form.querySelector('[data-browser-timezone]');
    let timer = null;

    const recompute = () => {
        const profile = profileFromFormData(new FormData(form));
        const validation = validateProfile(profile);
        const value = completeness(profile);

        bar.style.width = `${value}%`;
        percent.textContent = `${value}%`;
        renderMessages('profile-errors', 'Still needed before analysis works:', validation.errors);
        renderMessages('profile-warnings', 'Worth filling in — these carry the most weight:', validation.warnings);
    };

    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(recompute, 120);
    };

    form.addEventListener('input', schedule);
    form.addEventListener('change', schedule);

    if (timezone && timezone.value === '') {
        timezone.value = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
    }

    recompute();

    if (status.textContent.trim() !== '') {
        setTimeout(() => {
            status.textContent = '';
        }, 4000);
    }
}
