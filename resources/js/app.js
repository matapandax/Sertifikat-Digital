document.addEventListener('DOMContentLoaded', () => {
    const bulkForm = document.querySelector('[data-bulk-form]');
    const selectAll = document.querySelector('[data-select-all]');
    const rowChecks = [...document.querySelectorAll('[data-select-row]')];
    const selectedCount = document.querySelector('[data-selected-count]');

    const updateSelectedCount = () => {
        const count = rowChecks.filter((check) => check.checked).length;

        if (selectedCount) {
            selectedCount.textContent = String(count);
        }

        if (selectAll) {
            selectAll.checked = count > 0 && count === rowChecks.length;
            selectAll.indeterminate = count > 0 && count < rowChecks.length;
        }
    };

    selectAll?.addEventListener('change', () => {
        rowChecks.forEach((check) => {
            check.checked = selectAll.checked;
        });
        updateSelectedCount();
    });

    rowChecks.forEach((check) => check.addEventListener('change', updateSelectedCount));
    updateSelectedCount();

    bulkForm?.addEventListener('submit', (event) => {
        const submitter = event.submitter;
        const selectedByCheckbox = rowChecks.some((check) => check.checked);
        const selectedByButton = submitter?.name === 'selected[]';

        if (submitter?.dataset.actionValue) {
            bulkForm.querySelector('[data-dynamic-action]')?.remove();

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = submitter.dataset.actionValue;
            actionInput.dataset.dynamicAction = 'true';
            bulkForm.appendChild(actionInput);
        }

        if (!selectedByCheckbox && !selectedByButton) {
            event.preventDefault();
            window.alert('Select at least one credential first.');
            return;
        }

        if (submitter?.dataset.confirm && !window.confirm(submitter.dataset.confirm)) {
            event.preventDefault();
        }
    });

    document.querySelectorAll('[data-modal-open]').forEach((button) => {
        button.addEventListener('click', () => {
            const modal = document.getElementById(button.dataset.modalOpen);

            if (!modal) {
                return;
            }

            modal.classList.remove('is-closing');
            modal.removeAttribute('hidden');
            window.requestAnimationFrame(() => {
                modal.classList.add('is-open');
                modal.querySelector('input')?.focus();
            });
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => {
            const modal = button.closest('.floating-modal');

            if (!modal) {
                return;
            }

            modal.classList.remove('is-open');
            modal.classList.add('is-closing');
            window.setTimeout(() => {
                modal.classList.remove('is-closing');
                modal.setAttribute('hidden', '');
            }, 260);
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        document.querySelectorAll('.floating-modal.is-open').forEach((modal) => {
            modal.classList.remove('is-open');
            modal.classList.add('is-closing');
            window.setTimeout(() => {
                modal.classList.remove('is-closing');
                modal.setAttribute('hidden', '');
            }, 260);
        });
    });

    document.querySelectorAll('[data-focus]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.querySelector(button.dataset.focus);
            target?.focus();
            target?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        });
    });

    document.querySelectorAll('[data-auto-submit]').forEach((input) => {
        input.addEventListener('change', () => {
            if (input.files.length > 0) {
                input.closest('form')?.submit();
            }
        });
    });

    document.querySelectorAll('[data-copy-value]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copyValue);
                button.dataset.copied = 'true';
                window.setTimeout(() => {
                    delete button.dataset.copied;
                }, 1200);
            } catch {
                window.prompt('Copy this value', button.dataset.copyValue);
            }
        });
    });

    const groupSearch = document.querySelector('[data-group-search]');
    const groupRows = [...document.querySelectorAll('[data-group-row]')];

    groupSearch?.addEventListener('input', () => {
        const keyword = groupSearch.value.toLowerCase();

        groupRows.forEach((row) => {
            row.hidden = !row.textContent.toLowerCase().includes(keyword);
        });
    });
});
