/**
 * TeamBoard Client-Side Validation & CSRF-Authenticated Fetch Helpers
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

    // 1. Declarative client-side validation for forms marked with data-validate="true"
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
            }
        });
    });

    // 2. AJAX comment submission using Laravel X-CSRF-TOKEN header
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
                    item.className = 'tb-card';
                    item.style.marginBottom = '0.75rem';

                    const meta = document.createElement('div');
                    meta.className = 'tb-muted';
                    meta.style.marginBottom = '0.25rem';
                    const strong = document.createElement('strong');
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
})();
