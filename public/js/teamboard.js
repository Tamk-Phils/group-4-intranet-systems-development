/**
 * TeamBoard Client-Side Validation, UI Shell Interactions & CSRF-Authenticated Fetch Helpers
 * Covers CENP6310 Week 4: Client-side form validation, JS fundamentals, and Laravel CSRF tokens in JS.
 */
(function () {
    'use strict';

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function showFieldError(input, message) {
        clearFieldError(input);
        const err = document.createElement('p');
        err.className = 'tb-field-error js-client-error';
        err.setAttribute('role', 'alert');
        err.textContent = message;
        input.setAttribute('aria-invalid', 'true');
        input.insertAdjacentElement('afterend', err);
    }

    function clearFieldError(input) {
        input.removeAttribute('aria-invalid');
        const next = input.nextElementSibling;
        if (next && next.classList.contains('js-client-error')) {
            next.remove();
        }
    }

    function showLoadingOverlay() {
        const overlay = document.getElementById('tb-loading-overlay');
        if (overlay) {
            overlay.classList.add('is-visible');
        }
    }

    function hideLoadingOverlay() {
        const overlay = document.getElementById('tb-loading-overlay');
        if (overlay) {
            overlay.classList.remove('is-visible');
        }
    }

    window.addEventListener('load', function () {
        window.setTimeout(hideLoadingOverlay, 180);
    });

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            hideLoadingOverlay();
        }
    });

    // 1. Mobile sidebar drawer toggle
    const sidebar = document.getElementById('app-sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebarBackdrop = document.getElementById('sidebar-backdrop');

    function closeSidebar() {
        if (!sidebar) {
            return;
        }
        sidebar.classList.remove('is-open');
        if (sidebarBackdrop) {
            sidebarBackdrop.classList.remove('is-open');
        }
        if (sidebarToggle) {
            sidebarToggle.setAttribute('aria-expanded', 'false');
        }
    }

    if (sidebar && sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            const isOpen = sidebar.classList.toggle('is-open');
            if (sidebarBackdrop) {
                sidebarBackdrop.classList.toggle('is-open', isOpen);
            }
            sidebarToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', closeSidebar);
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    // 2. Dismissible alert banners
    document.querySelectorAll('.tb-alert-close').forEach(function (button) {
        button.addEventListener('click', function () {
            const alert = button.closest('.tb-alert');
            if (alert) {
                alert.remove();
            }
        });
    });

    // 3. Password visibility toggle buttons
    document.querySelectorAll('.js-toggle-password').forEach(function (button) {
        button.addEventListener('click', function () {
            const targetId = button.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }
            const nextType = input.type === 'password' ? 'text' : 'password';
            input.type = nextType;
            button.textContent = nextType === 'password' ? 'Show' : 'Hide';
        });
    });

    // 4. Local demo credential quick-fill buttons
    document.querySelectorAll('.js-demo-fill').forEach(function (button) {
        button.addEventListener('click', function () {
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            if (emailInput) {
                emailInput.value = button.getAttribute('data-email') || '';
                clearFieldError(emailInput);
            }
            if (passwordInput) {
                passwordInput.value = button.getAttribute('data-password') || '';
                clearFieldError(passwordInput);
            }
        });
    });

    // 5. File picker preview on shared documents form
    const fileInput = document.getElementById('doc-file');
    const fileLabel = document.getElementById('doc-file-preview');
    if (fileInput && fileLabel) {
        fileInput.addEventListener('change', function () {
            if (fileInput.files && fileInput.files[0]) {
                const file = fileInput.files[0];
                const mb = (file.size / (1024 * 1024)).toFixed(2);
                fileLabel.textContent = file.name + ' (' + mb + ' MB)';
            } else {
                fileLabel.textContent = 'No file chosen yet (max 10 MB)';
            }
        });
    }

    // 6. Declarative client-side validation for forms marked with data-validate="true"
    document.querySelectorAll('form[data-validate="true"]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            let valid = true;

            form.querySelectorAll('[required], [data-minlength], [data-max-mb]').forEach(function (field) {
                clearFieldError(field);
                const value = field.type === 'file' ? '' : (field.value || '').trim();

                if (field.hasAttribute('required') && field.type !== 'file' && value === '') {
                    showFieldError(field, 'This field is required.');
                    valid = false;
                    return;
                }

                if (field.type === 'email' && value !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                    showFieldError(field, 'Please enter a valid work email address.');
                    valid = false;
                    return;
                }

                const minLen = parseInt(field.getAttribute('data-minlength') || '0', 10);
                if (minLen > 0 && value.length < minLen) {
                    showFieldError(field, 'Must be at least ' + minLen + ' characters.');
                    valid = false;
                    return;
                }

                if (field.type === 'file') {
                    if (field.hasAttribute('required') && (!field.files || field.files.length === 0)) {
                        showFieldError(field, 'Please choose a file to upload.');
                        valid = false;
                        return;
                    }
                    const maxMb = parseFloat(field.getAttribute('data-max-mb') || '0');
                    if (maxMb > 0 && field.files && field.files[0]) {
                        const maxBytes = maxMb * 1024 * 1024;
                        if (field.files[0].size > maxBytes) {
                            showFieldError(field, 'File size exceeds ' + maxMb + ' MB limit.');
                            valid = false;
                        }
                    }
                }
            });

            if (!valid) {
                event.preventDefault();
            } else {
                showLoadingOverlay();
                const submitButton = event.submitter;
                if (submitButton) {
                    submitButton.classList.add('is-loading');
                    submitButton.disabled = true;
                }
            }
        });
    });

    document.querySelectorAll('a[href]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || link.target === '_blank' || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                return;
            }

            const url = new URL(href, window.location.href);
            if (url.origin === window.location.origin) {
                showLoadingOverlay();
            }
        });
    });

    // 7. AJAX comment submission using Laravel X-CSRF-TOKEN header
    const ajaxCommentForm = document.getElementById('ajax-comment-form');
    if (ajaxCommentForm) {
        ajaxCommentForm.addEventListener('submit', async function (event) {
            event.preventDefault();

            const textarea = ajaxCommentForm.querySelector('textarea[name="body"]');
            const statusBox = document.getElementById('ajax-comment-status');
            const list = document.getElementById('comments-list');

            if (!textarea) {
                return;
            }

            clearFieldError(textarea);
            const body = textarea.value.trim();

            if (body.length < 2) {
                showFieldError(textarea, 'Comment must be at least 2 characters.');
                return;
            }

            try {
                const response = await fetch(ajaxCommentForm.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({ body: body }),
                });

                const data = await response.json();

                if (!response.ok) {
                    const msg = (data.errors && data.errors.body && data.errors.body[0]) || data.message || 'Could not post comment.';
                    showFieldError(textarea, msg);
                    return;
                }

                if (list && data.comment) {
                    const emptyNote = document.getElementById('comments-empty');
                    if (emptyNote) {
                        emptyNote.remove();
                    }
                    const item = document.createElement('div');
                    item.className = 'tb-card card';
                    item.style.marginBottom = '0.75rem';

                    const meta = document.createElement('div');
                    meta.className = 'tb-muted';
                    meta.style.marginBottom = '0.3rem';
                    const strong = document.createElement('strong');
                    strong.style.color = 'var(--tb-ink)';
                    strong.textContent = data.comment.author || 'Staff';
                    meta.appendChild(strong);
                    meta.appendChild(document.createTextNode(' · ' + (data.comment.created_at || 'just now')));

                    const p = document.createElement('p');
                    p.style.margin = '0';
                    p.textContent = data.comment.body;

                    item.appendChild(meta);
                    item.appendChild(p);
                    list.prepend(item);
                }

                textarea.value = '';
                if (statusBox) {
                    statusBox.textContent = 'Comment posted.';
                    statusBox.style.display = 'block';
                }
            } catch (err) {
                showFieldError(textarea, 'Network error while posting comment.');
            }
        });
    }

    // 8. Real-Time Admin Control Center (AJAX actions + 5-second live polling)
    const adminCenter = document.getElementById('admin-control-center');
    if (adminCenter) {
        const liveUrl = adminCenter.getAttribute('data-live-url');
        const csrfToken = getCsrfToken();

        function showAdminToast(message, isError) {
            const toast = document.getElementById('admin-live-toast');
            const toastText = document.getElementById('admin-live-toast-text');
            if (!toast || !toastText) {
                return;
            }
            toast.className = 'tb-alert ' + (isError ? 'tb-alert-error' : 'tb-alert-success');
            toastText.textContent = message;
            toast.style.display = 'flex';
        }

        function createEl(tag, className, text) {
            const el = document.createElement(tag);
            if (className) {
                el.className = className;
            }
            if (text !== undefined && text !== null) {
                el.textContent = text;
            }
            return el;
        }

        function createActionForm(actionUrl, method, buttonText, buttonClass) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = actionUrl;
            form.className = 'js-admin-action';

            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = csrfToken;
            form.appendChild(tokenInput);

            if (method && method !== 'POST') {
                const methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = '_method';
                methodInput.value = method;
                form.appendChild(methodInput);
            }

            const btn = createEl('button', 'tb-btn tb-btn-sm ' + buttonClass, buttonText);
            btn.type = 'submit';
            form.appendChild(btn);
            return form;
        }

        function renderSnapshot(snapshot) {
            if (!snapshot || !snapshot.counts) {
                return;
            }

            const c = snapshot.counts;
            const setText = function (id, val) {
                const el = document.getElementById(id);
                if (el) {
                    el.textContent = String(val);
                }
            };

            setText('admin-last-sync', snapshot.timestamp || '');
            setText('kpi-total-pending', c.total_pending);
            setText('kpi-active-users', c.active_users);
            setText('kpi-approved-notices', c.approved_announcements);
            setText('kpi-total-downloads', c.total_downloads);
            setText('kpi-approved-docs', c.approved_documents);
            setText('badge-pending-users', c.pending_users);
            setText('badge-pending-content', c.pending_announcements + c.pending_documents);

            const sideBadge = document.getElementById('sidebar-pending-badge');
            if (sideBadge) {
                sideBadge.textContent = String(c.total_pending);
                sideBadge.style.display = c.total_pending > 0 ? 'inline-flex' : 'none';
            }

            // Re-render pending users queue
            const usersList = document.getElementById('pending-users-list');
            if (usersList && Array.isArray(snapshot.pending_users)) {
                usersList.innerHTML = '';
                if (snapshot.pending_users.length === 0) {
                    const empty = createEl('p', 'tb-muted', 'No pending staff registrations.');
                    empty.style.margin = '0';
                    usersList.appendChild(empty);
                } else {
                    snapshot.pending_users.forEach(function (u) {
                        const row = createEl('div', 'tb-card');
                        row.style.cssText = 'padding:0.85rem; margin-bottom:0.65rem; display:flex; justify-content:space-between; align-items:center; gap:0.75rem; flex-wrap:wrap;';

                        const info = document.createElement('div');
                        info.appendChild(createEl('strong', '', u.name));
                        const meta = createEl('div', 'tb-muted', u.email + ' · ' + u.department + ' · ' + (u.created_at || ''));
                        meta.style.fontSize = '0.8rem';
                        info.appendChild(meta);

                        const actions = document.createElement('div');
                        actions.style.cssText = 'display:flex; gap:0.4rem;';
                        actions.appendChild(createActionForm('/admin/users/' + u.id + '/approve', 'POST', 'Approve', 'tb-btn-primary'));
                        actions.appendChild(createActionForm('/admin/users/' + u.id + '/reject', 'POST', 'Decline', 'tb-btn-danger'));

                        row.appendChild(info);
                        row.appendChild(actions);
                        usersList.appendChild(row);
                    });
                }
            }

            // Re-render pending announcements queue
            const noticesList = document.getElementById('pending-announcements-list');
            if (noticesList && Array.isArray(snapshot.pending_announcements)) {
                noticesList.innerHTML = '';
                snapshot.pending_announcements.forEach(function (a) {
                    const row = createEl('div', 'tb-card');
                    row.style.cssText = 'padding:0.85rem; margin-bottom:0.65rem; display:flex; justify-content:space-between; align-items:center; gap:0.75rem; flex-wrap:wrap;';

                    const info = document.createElement('div');
                    info.appendChild(createEl('span', 'tb-badge tb-badge-indigo', 'Notice'));
                    const link = createEl('a', '', ' ' + a.title);
                    link.href = a.show_url;
                    link.style.cssText = 'font-weight:700; text-decoration:none; margin-left:0.25rem;';
                    info.appendChild(link);
                    const meta = createEl('div', 'tb-muted', 'By ' + a.author + ' · ' + a.category + ' · ' + (a.created_at || ''));
                    meta.style.fontSize = '0.8rem';
                    info.appendChild(meta);

                    const actions = document.createElement('div');
                    actions.style.cssText = 'display:flex; gap:0.4rem;';
                    actions.appendChild(createActionForm('/admin/announcements/' + a.id + '/approve', 'POST', 'Approve', 'tb-btn-primary'));
                    actions.appendChild(createActionForm('/admin/announcements/' + a.id + '/reject', 'POST', 'Decline', 'tb-btn-danger'));

                    row.appendChild(info);
                    row.appendChild(actions);
                    noticesList.appendChild(row);
                });
            }

            // Re-render pending documents queue
            const docsList = document.getElementById('pending-documents-list');
            if (docsList && Array.isArray(snapshot.pending_documents)) {
                docsList.innerHTML = '';
                snapshot.pending_documents.forEach(function (d) {
                    const row = createEl('div', 'tb-card');
                    row.style.cssText = 'padding:0.85rem; margin-bottom:0.65rem; display:flex; justify-content:space-between; align-items:center; gap:0.75rem; flex-wrap:wrap;';

                    const info = document.createElement('div');
                    info.appendChild(createEl('span', 'tb-badge tb-badge-teal', 'Document'));
                    const link = createEl('a', '', ' ' + d.title);
                    link.href = d.preview_url;
                    link.target = '_blank';
                    link.rel = 'noopener';
                    link.style.cssText = 'font-weight:700; text-decoration:none; margin-left:0.25rem;';
                    info.appendChild(link);
                    const meta = createEl('div', 'tb-muted', d.filename + ' (' + d.size + ') · ' + d.uploader + ' · ' + d.access_label);
                    meta.style.fontSize = '0.8rem';
                    info.appendChild(meta);

                    const actions = document.createElement('div');
                    actions.style.cssText = 'display:flex; gap:0.4rem;';
                    actions.appendChild(createActionForm('/admin/documents/' + d.id + '/approve', 'POST', 'Approve', 'tb-btn-primary'));
                    actions.appendChild(createActionForm('/admin/documents/' + d.id + '/reject', 'POST', 'Decline', 'tb-btn-danger'));

                    row.appendChild(info);
                    row.appendChild(actions);
                    docsList.appendChild(row);
                });
            }

            const emptyContent = document.getElementById('pending-content-empty');
            if (emptyContent) {
                emptyContent.style.display = (c.pending_announcements + c.pending_documents) === 0 ? 'block' : 'none';
            }

            // Re-render backups list
            const backupsList = document.getElementById('backups-list');
            if (backupsList && Array.isArray(snapshot.backups)) {
                backupsList.innerHTML = '';
                if (snapshot.backups.length === 0) {
                    const empty = createEl('p', 'tb-muted', 'No backups generated yet.');
                    empty.style.cssText = 'margin:0; font-size:0.85rem;';
                    backupsList.appendChild(empty);
                } else {
                    snapshot.backups.forEach(function (b) {
                        const row = document.createElement('div');
                        row.style.cssText = 'padding:0.5rem 0; border-top:1px solid var(--tb-border); display:flex; justify-content:space-between; align-items:center; gap:0.5rem; font-size:0.83rem;';

                        const left = document.createElement('div');
                        left.appendChild(createEl('code', '', b.name));
                        left.appendChild(createEl('span', 'tb-muted', ' · ' + b.size + ' · ' + b.modified));

                        const dl = createEl('a', 'tb-btn tb-btn-secondary tb-btn-sm', 'Download');
                        dl.href = b.download_url;

                        row.appendChild(left);
                        row.appendChild(dl);
                        backupsList.appendChild(row);
                    });
                }
            }

            // Re-render audit log lines
            const logsList = document.getElementById('audit-logs-list');
            if (logsList && Array.isArray(snapshot.audit_logs)) {
                logsList.innerHTML = '';
                if (snapshot.audit_logs.length === 0) {
                    const empty = createEl('div', '', 'No audit events recorded yet.');
                    empty.style.color = '#94a3b8';
                    logsList.appendChild(empty);
                } else {
                    snapshot.audit_logs.forEach(function (line) {
                        const item = createEl('div', '', line);
                        item.style.cssText = 'padding: 0.2rem 0; border-bottom: 1px solid rgba(255,255,255,0.06); word-break: break-word;';
                        logsList.appendChild(item);
                    });
                }
            }
        }

        async function refreshLiveAdmin() {
            if (!liveUrl) {
                return;
            }
            try {
                const res = await fetch(liveUrl, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    renderSnapshot(data);
                }
            } catch (e) {
                // Silent retry on next poll
            }
        }

        const refreshBtn = document.getElementById('admin-refresh-btn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', function () {
                refreshLiveAdmin().then(function () {
                    showAdminToast('Live data refreshed.', false);
                });
            });
        }

        // Delegate AJAX submission for all .js-admin-action forms (including dynamically rendered ones)
        adminCenter.addEventListener('submit', async function (event) {
            const form = event.target.closest('.js-admin-action');
            if (!form) {
                return;
            }
            event.preventDefault();

            try {
                const formData = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: formData,
                });

                const data = await res.json();
                if (!res.ok) {
                    showAdminToast(data.message || 'Action failed.', true);
                    return;
                }

                showAdminToast(data.message || 'Action completed.', false);
                if (data.snapshot) {
                    renderSnapshot(data.snapshot);
                }

                // If user table status/role changed, refresh user table cleanly on toggle-active or approve
                if (form.action.includes('/toggle-active') || (form.action.includes('/users/') && form.action.includes('/approve'))) {
                    setTimeout(function () {
                        window.location.reload();
                    }, 450);
                }
            } catch (err) {
                showAdminToast('Network error while performing admin action.', true);
            }
        });

        setInterval(refreshLiveAdmin, 5000);
    }

    // 9. Command Palette (⌘K / Ctrl+K)
    const cmdBackdrop = document.getElementById('cmd-palette-backdrop');
    const cmdInput = document.getElementById('cmd-palette-input');
    const cmdOpenBtn = document.getElementById('cmd-palette-trigger');
    const cmdItems = cmdBackdrop ? Array.from(cmdBackdrop.querySelectorAll('.tb-cmd-item')) : [];

    function openCmdPalette() {
        if (!cmdBackdrop) {
            return;
        }
        cmdBackdrop.classList.add('is-open');
        if (cmdInput) {
            cmdInput.value = '';
            filterCmdItems('');
            setTimeout(function () {
                cmdInput.focus();
            }, 30);
        }
    }

    function closeCmdPalette() {
        if (cmdBackdrop) {
            cmdBackdrop.classList.remove('is-open');
        }
    }

    function filterCmdItems(query) {
        const q = (query || '').trim().toLowerCase();
        cmdItems.forEach(function (item) {
            const label = (item.textContent || '').toLowerCase();
            item.style.display = q === '' || label.includes(q) ? 'flex' : 'none';
        });
    }

    if (cmdOpenBtn) {
        cmdOpenBtn.addEventListener('click', openCmdPalette);
    }

    if (cmdBackdrop) {
        cmdBackdrop.addEventListener('click', function (event) {
            if (event.target === cmdBackdrop) {
                closeCmdPalette();
            }
        });
    }

    if (cmdInput) {
        cmdInput.addEventListener('input', function () {
            filterCmdItems(cmdInput.value);
        });
    }

    document.addEventListener('keydown', function (event) {
        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            if (cmdBackdrop && cmdBackdrop.classList.contains('is-open')) {
                closeCmdPalette();
            } else {
                openCmdPalette();
            }
        } else if (event.key === 'Escape') {
            closeCmdPalette();
        }
    });

    // 10. Shadcn-style Tabs (used in Admin Control Center)
    document.querySelectorAll('[data-tb-tabs]').forEach(function (tabsRoot) {
        const buttons = tabsRoot.querySelectorAll('[data-tab-target]');
        const panels = document.querySelectorAll('[data-tab-panel]');

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = btn.getAttribute('data-tab-target');
                buttons.forEach(function (b) { b.classList.remove('active'); });
                panels.forEach(function (p) {
                    p.classList.toggle('active', p.getAttribute('data-tab-panel') === target);
                });
                btn.classList.add('active');
            });
        });
    });

    // 11. Employee Directory Table / Grid View Switcher
    const viewTableBtn = document.getElementById('dir-view-table-btn');
    const viewGridBtn = document.getElementById('dir-view-grid-btn');
    const dirTable = document.getElementById('dir-table-view');
    const dirGrid = document.getElementById('dir-grid-view');

    if (viewTableBtn && viewGridBtn && dirTable && dirGrid) {
        viewTableBtn.addEventListener('click', function () {
            dirTable.classList.remove('is-hidden');
            dirGrid.classList.remove('is-active');
            viewTableBtn.classList.add('active');
            viewGridBtn.classList.remove('active');
        });
        viewGridBtn.addEventListener('click', function () {
            dirTable.classList.add('is-hidden');
            dirGrid.classList.add('is-active');
            viewGridBtn.classList.add('active');
            viewTableBtn.classList.remove('active');
        });
    }

    // 12. Admin Users & Roles live search filter
    const adminUserSearch = document.getElementById('admin-user-search');
    const adminUsersTbody = document.getElementById('admin-users-tbody');
    if (adminUserSearch && adminUsersTbody) {
        adminUserSearch.addEventListener('input', function () {
            const q = (adminUserSearch.value || '').trim().toLowerCase();
            adminUsersTbody.querySelectorAll('tr[data-user-search]').forEach(function (row) {
                const hay = row.getAttribute('data-user-search') || '';
                row.style.display = q === '' || hay.includes(q) ? '' : 'none';
            });
        });
    }

    // 13. WCAG High-Contrast Toggle (persisted locally)
    try {
        if (localStorage.getItem('tb_high_contrast') === '1') {
            document.body.classList.add('tb-high-contrast');
        }
        const contrastBtn = document.getElementById('tb-contrast-toggle');
        if (contrastBtn) {
            contrastBtn.addEventListener('click', function () {
                const enabled = document.body.classList.toggle('tb-high-contrast');
                localStorage.setItem('tb_high_contrast', enabled ? '1' : '0');
            });
        }
    } catch (_) {
        // Ignore storage restrictions
    }
})();
