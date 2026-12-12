/* StudySpace — shared interactions */
(function () {
    'use strict';

    var doc = document;
    var csrfMeta = doc.querySelector('meta[name="csrf-token"]');
    var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';

    var StudySpace = window.StudySpace || {};

    /* ------------------------------------------------------------------
       Toasts
    ------------------------------------------------------------------ */
    StudySpace.toast = function (message, type) {
        var container = doc.getElementById('toastStack');
        if (!container) {
            container = doc.createElement('div');
            container.id = 'toastStack';
            container.className = 'toast-stack';
            doc.body.appendChild(container);
        }
        var toast = doc.createElement('div');
        toast.className = 'app-toast toast-' + (type || 'info');
        var icon = type === 'success' ? 'bi-check-circle' : (type === 'danger' ? 'bi-exclamation-circle' : 'bi-info-circle');
        toast.innerHTML = '<i class="bi ' + icon + '"></i><span></span>';
        toast.querySelector('span').textContent = message;
        container.appendChild(toast);
        requestAnimationFrame(function () { toast.classList.add('is-visible'); });
        setTimeout(function () {
            toast.classList.remove('is-visible');
            setTimeout(function () { toast.remove(); }, 300);
        }, 4200);
    };

    /* ------------------------------------------------------------------
       Theme switching (persists to the account, falls back to localStorage)
    ------------------------------------------------------------------ */
    var root = doc.documentElement;

    function applyTheme(theme, persist) {
        root.setAttribute('data-theme', theme);
        try { localStorage.setItem('studyspace-theme', theme); } catch (e) {}
        var meta = doc.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', theme === 'dark' ? '#1f2026' : '#faf8f3');
        doc.querySelectorAll('input[name="theme"]').forEach(function (input) {
            var active = input.value === theme;
            input.checked = active;
            var option = input.closest('.theme-option');
            if (option) option.classList.toggle('active', active);
        });
        if (persist && csrf) {
            var data = new FormData();
            data.append('action', 'toggle_theme');
            data.append('theme', theme);
            data.append('csrf_token', csrf);
            fetch((window.STUDYSPACE_BASE || '') + '/actions/settings-actions.php', {
                method: 'POST',
                body: data,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            }).catch(function () { /* local preference still applies */ });
        }
    }

    var themeToggle = doc.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            applyTheme(next, true);
            StudySpace.toast(next === 'dark' ? 'Dark mode on. Easier on the eyes.' : 'Light mode on.', 'info');
        });
    }

    doc.querySelectorAll('input[name="theme"]').forEach(function (input) {
        input.addEventListener('change', function () {
            if (input.checked) applyTheme(input.value, false);
        });
    });

    /* ------------------------------------------------------------------
       Password visibility
    ------------------------------------------------------------------ */
    doc.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = doc.getElementById(button.getAttribute('data-password-toggle'));
            if (!input) return;
            var showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.innerHTML = '<i class="bi ' + (showing ? 'bi-eye' : 'bi-eye-slash') + '"></i>';
            button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        });
    });

    /* ------------------------------------------------------------------
       Confirm destructive actions
    ------------------------------------------------------------------ */
    doc.querySelectorAll('[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    /* ------------------------------------------------------------------
       Auto-dismiss flash alerts
    ------------------------------------------------------------------ */
    doc.querySelectorAll('.app-alert.alert-success, .app-alert.alert-info').forEach(function (alert) {
        setTimeout(function () {
            if (alert && alert.parentNode) {
                alert.classList.add('is-leaving');
                setTimeout(function () { alert.remove(); }, 300);
            }
        }, 6000);
    });

    /* ------------------------------------------------------------------
       Notes editor
    ------------------------------------------------------------------ */
    var noteModalEl = doc.getElementById('noteModal');
    var noteForm = doc.querySelector('[data-note-form]');
    var noteEditor = doc.querySelector('[data-note-editor]');
    var noteContent = doc.querySelector('[data-note-content]');

    if (noteEditor && noteContent) {
        if (!noteEditor.innerHTML.trim()) {
            noteEditor.innerHTML = noteContent.value;
        }

        noteForm.addEventListener('submit', function () {
            noteContent.value = noteEditor.innerHTML;
        });

        noteEditor.addEventListener('keydown', function (event) {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
                event.preventDefault();
                if (typeof noteForm.requestSubmit === 'function') noteForm.requestSubmit();
                else noteForm.submit();
            }
        });

        doc.querySelectorAll('[data-editor-command]').forEach(function (button) {
            button.addEventListener('mousedown', function (event) {
                event.preventDefault();
                noteEditor.focus();
                doc.execCommand(button.getAttribute('data-editor-command'), false, null);
            });
        });

        doc.querySelectorAll('[data-editor-block]').forEach(function (button) {
            button.addEventListener('mousedown', function (event) {
                event.preventDefault();
                noteEditor.focus();
                doc.execCommand('formatBlock', false, button.getAttribute('data-editor-block'));
            });
        });

        var clearButton = doc.querySelector('[data-editor-clear]');
        if (clearButton) {
            clearButton.addEventListener('mousedown', function (event) {
                event.preventDefault();
                noteEditor.focus();
                doc.execCommand('removeFormat', false, null);
                doc.execCommand('formatBlock', false, 'p');
            });
        }
    }

    if (noteModalEl) {
        if (window.STUDYSPACE_NOTES && window.STUDYSPACE_NOTES.open) {
            var noteModal = bootstrap.Modal.getOrCreateInstance(noteModalEl);
            noteModal.show();
        }

        doc.querySelectorAll('[data-note-new]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (!noteForm) return;
                noteForm.reset();
                var actionField = noteForm.querySelector('input[name="action"]');
                if (actionField) actionField.value = 'create';
                var idField = noteForm.querySelector('input[name="note_id"]');
                if (idField) idField.remove();
                var titleField = noteForm.querySelector('input[name="title"]');
                if (titleField) titleField.value = '';
                var tagsField = noteForm.querySelector('input[name="tags"]');
                if (tagsField) tagsField.value = '';
                var categoryField = noteForm.querySelector('select[name="category_id"]');
                if (categoryField) categoryField.value = '';
                var pinField = noteForm.querySelector('input[name="is_pinned"]');
                if (pinField) pinField.checked = false;
                if (noteEditor) noteEditor.innerHTML = '';
                if (noteContent) noteContent.value = '';
                var deleteButton = noteForm.querySelector('[form="noteDeleteForm"]');
                if (deleteButton) deleteButton.hidden = true;
                var heading = doc.getElementById('noteModalLabel');
                if (heading) heading.textContent = 'Capture a thought';
                var kicker = noteModalEl.querySelector('.section-kicker');
                if (kicker) kicker.textContent = 'New note';
            });
        });
    }

    /* ------------------------------------------------------------------
       Task modal helpers
    ------------------------------------------------------------------ */
    var taskModalEl = doc.getElementById('taskModal');
    if (taskModalEl) {
        if (window.STUDYSPACE_TASKS && window.STUDYSPACE_TASKS.open) {
            bootstrap.Modal.getOrCreateInstance(taskModalEl).show();
        }

        doc.querySelectorAll('[data-task-new]').forEach(function (button) {
            button.addEventListener('click', function () {
                var form = taskModalEl.querySelector('form');
                if (!form) return;
                form.reset();
                var actionField = form.querySelector('input[name="action"]');
                if (actionField) actionField.value = 'create';
                var idField = form.querySelector('input[name="task_id"]');
                if (idField) idField.remove();
                ['title', 'description', 'category', 'due_date'].forEach(function (name) {
                    var input = form.querySelector('[name="' + name + '"]');
                    if (input) input.value = '';
                });
                var priorityField = form.querySelector('[name="priority"]');
                if (priorityField) priorityField.value = 'Medium';
                var statusField = form.querySelector('[name="status"]');
                if (statusField) statusField.value = 'Pending';
                var deleteButton = form.querySelector('[form="taskDeleteForm"]');
                if (deleteButton) deleteButton.hidden = true;
                var heading = doc.getElementById('taskModalLabel');
                if (heading) heading.textContent = 'What needs doing?';
                var kicker = taskModalEl.querySelector('.section-kicker');
                if (kicker) kicker.textContent = 'New task';
            });
        });

        doc.querySelectorAll('[data-date-shortcut]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = taskModalEl.querySelector('[data-date-input]');
                if (!input) return;
                var mode = button.getAttribute('data-date-shortcut');
                var date = new Date();
                if (mode === 'tomorrow') date.setDate(date.getDate() + 1);
                if (mode === 'clear') {
                    input.value = '';
                } else {
                    var local = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
                    input.value = local.toISOString().slice(0, 10);
                }
            });
        });
    }

    /* ------------------------------------------------------------------
       Settings helpers
    ------------------------------------------------------------------ */
    doc.querySelectorAll('[data-goal-shortcut]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = doc.getElementById('dailyGoal');
            if (input) {
                input.value = parseFloat(button.getAttribute('data-goal-shortcut')).toFixed(1);
                input.focus();
            }
        });
    });

    /* ------------------------------------------------------------------
       Avatar preview
    ------------------------------------------------------------------ */
    var avatarInput = doc.querySelector('[data-avatar-input]');
    if (avatarInput) {
        avatarInput.addEventListener('change', function () {
            var file = avatarInput.files && avatarInput.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                StudySpace.toast('That image is larger than 2 MB.', 'danger');
                return;
            }
            var reader = new FileReader();
            reader.onload = function (event) {
                var img = doc.querySelector('[data-avatar-preview]');
                var text = doc.querySelector('[data-avatar-preview-text]');
                if (text) text.hidden = true;
                if (img) {
                    img.src = event.target.result;
                    img.hidden = false;
                }
            };
            reader.readAsDataURL(file);
        });
    }

    /* ------------------------------------------------------------------
       Daily quote refresh
    ------------------------------------------------------------------ */
    var quoteRefresh = doc.getElementById('quoteRefresh');
    if (quoteRefresh) {
        quoteRefresh.addEventListener('click', function () {
            var url = quoteRefresh.getAttribute('data-url');
            if (!url) return;
            quoteRefresh.classList.add('is-loading');
            quoteRefresh.disabled = true;
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (!data.success) throw new Error(data.message || 'Could not load a quote.');
                    var text = doc.getElementById('quoteText');
                    var author = doc.getElementById('quoteAuthor');
                    var audience = doc.getElementById('quoteAudience');
                    if (text) text.textContent = data.quote;
                    if (author) author.textContent = '— ' + data.author;
                    if (audience) audience.textContent = data.audience;
                })
                .catch(function (error) {
                    StudySpace.toast(error.message || 'Could not load another quote.', 'danger');
                })
                .finally(function () {
                    quoteRefresh.classList.remove('is-loading');
                    quoteRefresh.disabled = false;
                });
        });
    }

    /* ------------------------------------------------------------------
       Exam countdowns
    ------------------------------------------------------------------ */
    function updateCountdowns() {
        doc.querySelectorAll('[data-countdown]').forEach(function (el) {
            var date = el.getAttribute('data-countdown-date');
            var time = el.getAttribute('data-countdown-time') || '08:00:00';
            if (!date) return;
            var target = new Date(date + 'T' + time);
            var diff = target.getTime() - Date.now();
            if (isNaN(diff) || diff < 0) diff = 0;
            var days = Math.floor(diff / 86400000);
            var hours = Math.floor((diff % 86400000) / 3600000);
            var minutes = Math.floor((diff % 3600000) / 60000);
            var d = el.querySelector('[data-countdown-days]');
            var h = el.querySelector('[data-countdown-hours]');
            var m = el.querySelector('[data-countdown-minutes]');
            if (d) d.textContent = days;
            if (h) h.textContent = String(hours).padStart(2, '0');
            if (m) m.textContent = String(minutes).padStart(2, '0');
        });
    }
    updateCountdowns();
    setInterval(updateCountdowns, 60000);

    /* ------------------------------------------------------------------
       Calendar
    ------------------------------------------------------------------ */
    var eventModalEl = doc.getElementById('eventModal');
    var eventForm = doc.querySelector('[data-event-form]');
    if (eventModalEl && eventForm) {
        var config = window.STUDYSPACE_CALENDAR || { openNew: false, newDate: '', colors: {} };

        function field(name) {
            return eventForm.querySelector('[data-field="' + name + '"]');
        }

        function setMode(editing) {
            var submitLabel = eventForm.querySelector('[data-submit-label]');
            var deleteButton = eventForm.querySelector('[data-delete-event]');
            var heading = doc.getElementById('eventModalLabel');
            if (submitLabel) submitLabel.innerHTML = editing ? '<i class="bi bi-check2"></i> Save changes' : '<i class="bi bi-calendar-check"></i> Save event';
            if (deleteButton) deleteButton.hidden = !editing;
            if (heading) heading.textContent = editing ? 'Edit event' : 'Add event';
            var kicker = eventModalEl.querySelector('.section-kicker');
            if (kicker) kicker.textContent = editing ? 'Update the plan' : 'Calendar';
        }

        function fillEvent(data) {
            setMode(true);
            ['id', 'title', 'description', 'date', 'start', 'end', 'category', 'color'].forEach(function (key) {
                var input = field(key);
                if (input) input.value = data[key] || '';
            });
            var deleteForm = doc.getElementById('eventDeleteForm');
            if (deleteForm) {
                var deleteId = deleteForm.querySelector('[data-delete-id]');
                if (deleteId) deleteId.value = data.id || '';
            }
        }

        function resetEvent(dateValue) {
            eventForm.reset();
            setMode(false);
            var idField = field('id');
            if (idField) idField.value = '';
            var dateField = field('date');
            if (dateField) {
                var today = new Date();
                var localToday = new Date(today.getTime() - today.getTimezoneOffset() * 60000);
                dateField.value = dateValue || localToday.toISOString().slice(0, 10);
            }
            var categoryField = field('category');
            if (categoryField) categoryField.value = 'Personal';
            var colorField = field('color');
            if (colorField) colorField.value = config.colors['Personal'] || '#E8B08A';
        }

        doc.querySelectorAll('[data-event]').forEach(function (button) {
            button.addEventListener('click', function () {
                fillEvent(button.dataset);
                bootstrap.Modal.getOrCreateInstance(eventModalEl).show();
            });
        });

        var categoryField = field('category');
        if (categoryField) {
            categoryField.addEventListener('change', function () {
                var colorField = field('color');
                if (colorField && config.colors[categoryField.value]) {
                    colorField.value = config.colors[categoryField.value];
                }
            });
        }

        if (config.openNew) {
            resetEvent(config.newDate);
            bootstrap.Modal.getOrCreateInstance(eventModalEl).show();
        }
    }

    // Expose helpers used by page-specific scripts.
    StudySpace.applyTheme = applyTheme;
    StudySpace.csrf = csrf;
    window.StudySpace = StudySpace;
})();
