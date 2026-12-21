(function () {
    'use strict';

    const BASE_PATH = (document.querySelector('meta[name="app-base"]')?.content || '').replace(/\/+$/, '');

    function resolveUrl(url) {
        if (!url) return '';
        if (BASE_PATH && url.startsWith('/') && !url.startsWith('//') && !url.startsWith(BASE_PATH + '/') && url !== BASE_PATH) {
            return BASE_PATH + url;
        }
        return url;
    }

    function formatBytes(bytes) {
        if (!bytes || bytes <= 0) {
            return '0 B';
        }
        const units = ['B', 'KB', 'MB', 'GB'];
        const pow = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
        const value = bytes / Math.pow(1024, pow);
        return (pow === 0 ? String(bytes) : value.toFixed(1).replace('.', ',')) + ' ' + units[pow];
    }

    function parseMinutesFromInput(raw) {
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
    }

    function formatHHMM(totalMinutes) {
        const h = Math.floor(totalMinutes / 60);
        const m = totalMinutes % 60;
        return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
    }

    function calcDurationFromRange(startVal, endVal) {
        if (!startVal || !endVal) {
            return null;
        }
        const [sh, sm] = startVal.split(':').map(Number);
        const [eh, em] = endVal.split(':').map(Number);
        if (!Number.isFinite(sh) || !Number.isFinite(sm) || !Number.isFinite(eh) || !Number.isFinite(em)) {
            return null;
        }
        const diff = ((eh * 60) + em) - ((sh * 60) + sm);
        return diff > 0 ? formatHHMM(diff) : null;
    }

    /* 1. Theme Toggle */
    function initThemeToggle() {
        const btn = document.getElementById('theme-toggle');
        if (!btn) return;

        const icon = btn.querySelector('[data-theme-icon]');
        const updateIcon = () => {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            if (icon) icon.textContent = isDark ? '☀️' : '🌙';
        };

        updateIcon();

        btn.addEventListener('click', () => {
            const root = document.documentElement;
            const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            localStorage.setItem('dyddit-theme', next);
            updateIcon();
        });
    }

    /* 2. Assets Dropzone & File Uploader */
    function initAssetsUploader() {
        const container = document.querySelector('[data-assets-uploader]');
        if (!container) return;

        const dropzone = container.querySelector('[data-dropzone]');
        const input = container.querySelector('[data-file-input]');
        const list = container.querySelector('[data-selected-list]');
        const warning = container.querySelector('[data-size-warning]');
        const maxBytes = parseInt(container.getAttribute('data-max-bytes') || '0', 10);
        const maxFiles = parseInt(container.getAttribute('data-max-files') || '20', 10);

        if (!dropzone || !input || !list) return;

        const renderSelectedFiles = () => {
            const files = Array.from(input.files || []);
            list.innerHTML = '';

            if (warning) {
                warning.hidden = true;
                warning.textContent = '';
            }

            if (files.length === 0) {
                list.hidden = true;
                return;
            }

            let hasOversize = false;
            files.forEach((file) => {
                const li = document.createElement('li');
                const oversize = maxBytes > 0 && file.size > maxBytes;
                if (oversize) {
                    hasOversize = true;
                    li.classList.add('is-oversize');
                }

                const nameSpan = document.createElement('span');
                nameSpan.textContent = file.name;

                const sizeSpan = document.createElement('span');
                sizeSpan.textContent = formatBytes(file.size);

                li.appendChild(nameSpan);
                li.appendChild(sizeSpan);
                list.appendChild(li);
            });

            list.hidden = false;

            if (warning && (hasOversize || files.length > maxFiles)) {
                const messages = [];
                if (hasOversize) {
                    messages.push('Mindestens eine Datei überschreitet das Server-Limit (' + formatBytes(maxBytes) + ').');
                }
                if (files.length > maxFiles) {
                    messages.push('Maximal ' + maxFiles + ' Dateien gleichzeitig möglich.');
                }
                warning.textContent = messages.join(' ');
                warning.hidden = false;
            }
        };

        input.addEventListener('change', renderSelectedFiles);

        ['dragenter', 'dragover'].forEach((evtName) => {
            dropzone.addEventListener(evtName, (e) => {
                e.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach((evtName) => {
            dropzone.addEventListener(evtName, () => {
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                e.preventDefault();
                input.files = e.dataTransfer.files;
                renderSelectedFiles();
            }
        });
    }
    /* 3. WebAuthn / Passkey Auth */
    function initAuth() {
        const container = document.getElementById('auth-container');
        const errorBox = document.getElementById('error-box');
        if (!container || !errorBox) return;

        const config = {
            creationOptionsUrl: resolveUrl(container.dataset.creationOptionsUrl),
            creationResultUrl: resolveUrl(container.dataset.creationResultUrl),
            requestOptionsUrl: resolveUrl(container.dataset.requestOptionsUrl),
            requestResultUrl: resolveUrl(container.dataset.requestResultUrl),
            dashboardUrl: resolveUrl(container.dataset.dashboardUrl),
            userEmail: container.dataset.userEmail || '',
            userDisplayName: container.dataset.userDisplayName || '',
            messages: {
                optionsFailed: container.dataset.msgOptionsFailed || 'Error preparing passkey.',
                registerFailed: container.dataset.msgRegisterFailed || 'Failed to save passkey.',
                registerAborted: container.dataset.msgRegisterAborted || 'Passkey creation aborted.',
                loginOptionsFailed: container.dataset.msgLoginOptionsFailed || 'Could not load login options.',
                loginFailed: container.dataset.msgLoginFailed || 'Login failed.',
                loginAborted: container.dataset.msgLoginAborted || 'Login aborted.'
            }
        };

        const showError = (msg) => {
            errorBox.textContent = msg;
            errorBox.classList.add('is-visible');
        };

        const clearError = () => {
            errorBox.classList.remove('is-visible');
        };

        async function registerPasskey(username, displayName) {
            const optRes = await fetch(config.creationOptionsUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username, displayName })
            });
            if (!optRes.ok) {
                throw new Error(config.messages.optionsFailed);
            }
            const optionsJSON = await optRes.json();

            const publicKey = PublicKeyCredential.parseCreationOptionsFromJSON(optionsJSON);
            const credential = await navigator.credentials.create({ publicKey });

            const regRes = await fetch(config.creationResultUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(credential.toJSON())
            });
            if (!regRes.ok) {
                throw new Error(config.messages.registerFailed);
            }

            window.location.href = config.dashboardUrl;
        }

        const setupForm = document.getElementById('setup-form');
        if (setupForm) {
            setupForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearError();
                const name = document.getElementById('name').value.trim();
                const email = document.getElementById('email').value.trim();
                try {
                    await registerPasskey(email, name);
                } catch (err) {
                    showError(err && err.message ? err.message : config.messages.registerAborted);
                }
            });
        }

        const recoveryForm = document.getElementById('recovery-form');
        if (recoveryForm) {
            recoveryForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearError();
                const email = document.getElementById('recovery_email').value.trim();
                try {
                    await registerPasskey(email, config.userDisplayName);
                } catch (err) {
                    showError(err && err.message ? err.message : config.messages.registerAborted);
                }
            });
        }

        const inviteForm = document.getElementById('invite-form');
        const inviteNameInput = document.getElementById('invite_name');
        const invitePasswordNameInput = document.getElementById('invite_password_name');

        if (inviteNameInput && invitePasswordNameInput) {
            inviteNameInput.addEventListener('input', () => {
                invitePasswordNameInput.value = inviteNameInput.value;
            });
        }

        if (inviteForm) {
            inviteForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearError();
                const name = inviteNameInput ? inviteNameInput.value.trim() : '';
                try {
                    await registerPasskey(config.userEmail, name || config.userDisplayName);
                } catch (err) {
                    showError(err && err.message ? err.message : config.messages.registerAborted);
                }
            });
        }

        const loginBtn = document.getElementById('login-btn');
        if (loginBtn) {
            loginBtn.addEventListener('click', async () => {
                clearError();
                try {
                    const optRes = await fetch(config.requestOptionsUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({})
                    });
                    if (!optRes.ok) {
                        throw new Error(config.messages.loginOptionsFailed);
                    }
                    const optionsJSON = await optRes.json();

                    const publicKey = PublicKeyCredential.parseRequestOptionsFromJSON(optionsJSON);
                    const assertion = await navigator.credentials.get({ publicKey });

                    const loginRes = await fetch(config.requestResultUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(assertion.toJSON())
                    });
                    if (!loginRes.ok) {
                        throw new Error(config.messages.loginFailed);
                    }

                    window.location.href = config.dashboardUrl;
                } catch (err) {
                    showError(err && err.message ? err.message : config.messages.loginAborted);
                }
            });
        }
    }

    /* 4. Entity List Filter & Sort */
    function initEntityListFilter() {
        const list = document.querySelector('.entity-list');
        const items = Array.from(document.querySelectorAll('[data-filter-item]'));
        if (!list || items.length === 0) return;

        const tabButtons = Array.from(document.querySelectorAll('[data-filter-tab]'));
        const searchInput = document.getElementById('entity-search-input');
        const sortSelect = document.getElementById('entity-sort-select');
        const countActiveEl = document.querySelector('[data-count-active]');
        const countArchiveEl = document.querySelector('[data-count-archive]');

        let currentTab = 'active';

        const updateCounts = () => {
            const activeCount = items.filter((el) => el.dataset.archived !== '1').length;
            const archiveCount = items.filter((el) => el.dataset.archived === '1').length;
            if (countActiveEl) countActiveEl.textContent = String(activeCount);
            if (countArchiveEl) countArchiveEl.textContent = String(archiveCount);
        };

        const applyFilterAndSort = () => {
            const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
            const sortBy = sortSelect ? sortSelect.value : 'newest';

            const sorted = [...items].sort((a, b) => {
                if (sortBy === 'oldest') {
                    return Number(a.dataset.created || 0) - Number(b.dataset.created || 0);
                }
                if (sortBy === 'name_asc') {
                    return (a.dataset.name || '').localeCompare(b.dataset.name || '');
                }
                if (sortBy === 'name_desc') {
                    return (b.dataset.name || '').localeCompare(a.dataset.name || '');
                }
                return Number(b.dataset.created || 0) - Number(a.dataset.created || 0);
            });

            sorted.forEach((el) => {
                list.appendChild(el);
                const isArchived = el.dataset.archived === '1';
                const matchesTab = currentTab === 'archive' ? isArchived : !isArchived;
                const matchesSearch = query === '' || (el.dataset.search || '').includes(query);
                el.style.display = (matchesTab && matchesSearch) ? '' : 'none';
            });
        };

        tabButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                currentTab = btn.dataset.filterTab || 'active';
                tabButtons.forEach((b) => {
                    b.classList.toggle('btn--secondary', b !== btn);
                });
                applyFilterAndSort();
            });
        });

        if (searchInput) searchInput.addEventListener('input', applyFilterAndSort);
        if (sortSelect) sortSelect.addEventListener('change', applyFilterAndSort);

        updateCounts();
        applyFilterAndSort();
    }
    /* 5. Modals & Time Entry Calculation */
    function initModals() {
        const updateRoundingHint = (dialog) => {
            const hintEl = dialog.querySelector('[data-rounding-hint]');
            if (!hintEl) return;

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
            if (!projectSelect || !taskSelect) return;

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
                if (!dialog || typeof dialog.showModal !== 'function') return;

                const formAction = trigger.getAttribute('data-form-action');
                if (formAction && /^\/[a-zA-Z0-9\-_\/.?=&%]+$/.test(formAction) && !formAction.startsWith('//')) {
                    const form = dialog.querySelector('form');
                    if (form) {
                        form.setAttribute('action', resolveUrl(formAction));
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
                    const deleteIdInput = dialog.querySelector('[data-delete-entry-id]');
                    const dateInput = dialog.querySelector('[name="work_date"]');
                    const startInput = dialog.querySelector('[data-time-start], [name="start_time"]');
                    const endInput = dialog.querySelector('[data-time-end], [name="end_time"]');
                    const durationInput = dialog.querySelector('[data-time-duration], [name="duration"]');
                    const descInput = dialog.querySelector('[name="description"]');
                    const billableInput = dialog.querySelector('[name="billable"]');

                    if (idInput) idInput.value = entryId;
                    if (deleteIdInput) deleteIdInput.value = entryId;
                    if (dateInput) dateInput.value = trigger.getAttribute('data-entry-date') || '';
                    if (startInput) startInput.value = trigger.getAttribute('data-entry-start') || '';
                    if (endInput) endInput.value = trigger.getAttribute('data-entry-end') || '';
                    if (durationInput) {
                        const rawDuration = trigger.getAttribute('data-entry-duration') || '';
                        durationInput.value = rawDuration || (startInput && endInput ? calcDurationFromRange(startInput.value, endInput.value) || '' : '');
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

            const startInput = dialog.querySelector('[data-time-start], [name="start_time"]');
            const endInput = dialog.querySelector('[data-time-end], [name="end_time"]');
            const durationInput = dialog.querySelector('[data-time-duration], [name="duration"]');

            if (startInput && endInput && durationInput) {
                const syncDurationFromRange = () => {
                    const formatted = calcDurationFromRange(startInput.value, endInput.value);
                    if (formatted) {
                        durationInput.value = formatted;
                    }
                };

                const syncEndFromDuration = () => {
                    if (!startInput.value) return;
                    const mins = parseMinutesFromInput(durationInput.value);
                    if (mins && mins > 0) {
                        const [sh, sm] = startInput.value.split(':').map(Number);
                        if (Number.isFinite(sh) && Number.isFinite(sm)) {
                            const total = ((sh * 60) + sm + mins) % 1440;
                            endInput.value = formatHHMM(total);
                        }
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
    }

    document.addEventListener('DOMContentLoaded', () => {
        initThemeToggle();
        initAssetsUploader();
        initAuth();
        initEntityListFilter();
        initModals();
    });
})();
