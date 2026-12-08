document.addEventListener('DOMContentLoaded', () => {
    const parseMinutesFromInput = (raw) => {
        const clean = (raw || '').trim().toLowerCase();
        if (!clean) {
            return null;
        }
        const colonMatch = clean.match(/^(\d+)\s*:\s*(\d{1,2})$/);
        if (colonMatch) {
            const h = parseInt(colonMatch[1], 10);
            const m = parseInt(colonMatch[2], 10);
            return m < 60 ? (h * 60) + m : null;
        }
        const minMatch = clean.match(/^(\d+)\s*m(?:in)?$/);
        if (minMatch) {
            return parseInt(minMatch[1], 10);
        }
        const dec = parseFloat(clean.replace('h', '').replace(',', '.').trim());
        return !Number.isNaN(dec) && dec > 0 ? Math.round(dec * 60) : null;
    };

    const formatHHMM = (totalMinutes) => {
        const h = Math.floor(totalMinutes / 60);
        const m = totalMinutes % 60;
        return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
    };

    const updateRoundingHint = (dialog) => {
        const hintEl = dialog.querySelector('[data-rounding-hint]');
        if (!hintEl) {
            return;
        }
        const taskSelect = dialog.querySelector('[data-task-select]');
        let rounding = parseInt(dialog.getAttribute('data-default-rounding') || '1', 10);
        if (taskSelect && taskSelect.selectedIndex >= 0) {
            const opt = taskSelect.options[taskSelect.selectedIndex];
            const optRounding = opt ? opt.getAttribute('data-rounding') : null;
            if (optRounding) {
                rounding = parseInt(optRounding, 10);
            }
        }

        if (rounding > 1) {
            const template = hintEl.getAttribute('data-template') || '';
            hintEl.textContent = template.replace('%minutes%', String(rounding));
            hintEl.hidden = false;
        } else {
            hintEl.hidden = true;
        }
    };

    const filterTasksByProject = (projectSelect, taskSelect) => {
        if (!projectSelect || !taskSelect) {
            return;
        }
        const selectedProject = projectSelect.value;
        let firstVisibleValue = '';

        Array.from(taskSelect.options).forEach((opt) => {
            const optProject = opt.getAttribute('data-project-id') || '';
            const visible = !selectedProject || selectedProject === '0' || optProject === selectedProject;
            opt.hidden = !visible;
            opt.disabled = !visible;
            if (visible && firstVisibleValue === '') {
                firstVisibleValue = opt.value;
            }
        });

        const currentOpt = taskSelect.options[taskSelect.selectedIndex];
        if (!currentOpt || currentOpt.disabled) {
            taskSelect.value = firstVisibleValue;
        }
    };

    document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            fetch(window.location.href, { method: 'HEAD', redirect: 'manual', credentials: 'same-origin' })
                .then((res) => {
                    if (res.type === 'opaqueredirect' || res.status === 401 || res.status === 403 || res.status === 302) {
                        window.location.reload();
                    }
                })
                .catch(() => {});
            const modalId = trigger.getAttribute('data-open-modal');
            const dialog = modalId ? document.getElementById(modalId) : null;
            if (!dialog || typeof dialog.showModal !== 'function') {
                return;
            }

            const formAction = trigger.getAttribute('data-form-action');
            if (formAction) {
                const form = dialog.querySelector('form');
                if (form) {
                    try {
                        const parsedUrl = new URL(formAction, window.location.origin);
                        if (
                            parsedUrl.origin === window.location.origin &&
                            (parsedUrl.protocol === 'http:' || parsedUrl.protocol === 'https:')
                        ) {
                            form.setAttribute('action', parsedUrl.pathname + parsedUrl.search);
                        }
                    } catch (e) {
                        // Ungültige URL ignorieren
                    }
                }
            }
            const presetProject = trigger.getAttribute('data-preset-project');
            const presetTask = trigger.getAttribute('data-preset-task');
            const presetTitle = trigger.getAttribute('data-preset-title');

            const titleEl = dialog.querySelector('[data-modal-subtitle]');
            if (titleEl) {
                titleEl.textContent = presetTitle || '';
                titleEl.hidden = !presetTitle;
            }

            const projectSelect = dialog.querySelector('[data-project-select]');
            const taskSelect = dialog.querySelector('[data-task-select]');

            if (projectSelect && presetProject !== null) {
                projectSelect.value = presetProject;
            }
            if (projectSelect && taskSelect) {
                filterTasksByProject(projectSelect, taskSelect);
            }
            if (taskSelect && presetTask !== null) {
                taskSelect.value = presetTask;
            }

            const entryId = trigger.getAttribute('data-entry-id');
            if (entryId !== null) {
                const idInput = dialog.querySelector('[data-entry-id]');
                const dateInput = dialog.querySelector('[name="work_date"]');
                const startInput = dialog.querySelector('[name="start_time"]');
                const endInput = dialog.querySelector('[name="end_time"]');
                const durationInput = dialog.querySelector('[name="duration"]');
                const descInput = dialog.querySelector('[name="description"]');
                const billableInput = dialog.querySelector('[name="billable"]');
                const deleteIdInput = dialog.querySelector('[data-delete-entry-id]');

                if (idInput) idInput.value = entryId;
                if (deleteIdInput) deleteIdInput.value = entryId;
                if (dateInput) dateInput.value = trigger.getAttribute('data-entry-date') || '';
                if (startInput) startInput.value = trigger.getAttribute('data-entry-start') || '';
                if (endInput) endInput.value = trigger.getAttribute('data-entry-end') || '';
                if (durationInput) durationInput.value = trigger.getAttribute('data-entry-duration') || '';
                if (durationInput && !durationInput.value && startInput && endInput && startInput.value && endInput.value) {
                    const [sh, sm] = startInput.value.split(':').map(Number);
                    const [eh, em] = endInput.value.split(':').map(Number);
                    const diff = ((eh * 60) + em) - ((sh * 60) + sm);
                    if (diff > 0) {
                        durationInput.value = formatHHMM(diff);
                    }
                }
                if (descInput) descInput.value = trigger.getAttribute('data-entry-description') || '';
                if (billableInput) {
                    billableInput.checked = trigger.getAttribute('data-entry-billable') === '1';
                }
            }

            updateRoundingHint(dialog);
            dialog.showModal();
        });
    });

    document.querySelectorAll('dialog.dyddit-modal').forEach((dialog) => {
        const projectSelect = dialog.querySelector('[data-project-select]');
        const taskSelect = dialog.querySelector('[data-task-select]');

        if (projectSelect && taskSelect) {
            projectSelect.addEventListener('change', () => {
                filterTasksByProject(projectSelect, taskSelect);
                updateRoundingHint(dialog);
            });
            filterTasksByProject(projectSelect, taskSelect);
        }

        if (taskSelect) {
            taskSelect.addEventListener('change', () => updateRoundingHint(dialog));
        }

        const startInput = dialog.querySelector('[data-time-start]');
        const endInput = dialog.querySelector('[data-time-end]');
        const durationInput = dialog.querySelector('[data-time-duration]');

        if (startInput && endInput && durationInput) {
            const syncDurationFromRange = () => {
                if (!startInput.value || !endInput.value) {
                    return;
                }
                const [sh, sm] = startInput.value.split(':').map(Number);
                const [eh, em] = endInput.value.split(':').map(Number);
                const diff = ((eh * 60) + em) - ((sh * 60) + sm);
                if (diff > 0) {
                    durationInput.value = formatHHMM(diff);
                }
            };

            const syncEndFromDuration = () => {
                if (!startInput.value) {
                    return;
                }
                const mins = parseMinutesFromInput(durationInput.value);
                if (mins && mins > 0) {
                    const [sh, sm] = startInput.value.split(':').map(Number);
                    const total = ((sh * 60) + sm + mins) % 1440;
                    endInput.value = formatHHMM(total);
                }
            };

            startInput.addEventListener('change', () => {
                if (endInput.value) {
                    syncDurationFromRange();
                } else if (durationInput.value) {
                    syncEndFromDuration();
                }
            });
            endInput.addEventListener('change', syncDurationFromRange);
            durationInput.addEventListener('blur', syncEndFromDuration);
        }

        dialog.querySelectorAll('[data-close-modal]').forEach((closeBtn) => {
            closeBtn.addEventListener('click', () => dialog.close());
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });
});
