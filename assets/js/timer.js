/* StudySpace — Pomodoro-style study timer */
(function () {
    'use strict';

    var widget = document.querySelector('[data-timer]');
    if (!widget) return;

    var saveUrl = widget.getAttribute('data-save-url');
    var csrf = widget.getAttribute('data-csrf');
    var methodId = parseInt(widget.getAttribute('data-method-id') || '0', 10);
    var methodName = widget.getAttribute('data-method-name') || 'Free study';

    var focusInput = widget.querySelector('[data-timer-focus-input]');
    var shortInput = widget.querySelector('[data-timer-short-input]');
    var longInput = widget.querySelector('[data-timer-long-input]');
    var methodSelect = widget.querySelector('[data-timer-method-select]');
    var notesInput = widget.querySelector('[data-timer-notes]');
    var toggleButton = widget.querySelector('[data-timer-toggle]');
    var toggleLabel = toggleButton ? toggleButton.querySelector('span') : null;
    var resetButton = widget.querySelector('[data-timer-reset]');
    var skipButton = widget.querySelector('[data-timer-skip]');
    var saveButton = widget.querySelector('[data-timer-save]');
    var display = widget.querySelector('[data-timer-display]');
    var modeLabel = widget.querySelector('[data-timer-mode]');
    var roundLabel = widget.querySelector('[data-timer-round]');
    var status = widget.querySelector('[data-timer-status]');
    var ring = widget.querySelector('[data-timer-ring]');
    var dots = widget.querySelectorAll('[data-timer-dots] span');
    var methodLabels = document.querySelectorAll('[data-timer-method-name]');
    var savedBadge = document.querySelector('[data-timer-saved-badge]');
    var card = widget.closest('.timer-widget-card');

    var focusMinutes = parseInt(widget.getAttribute('data-focus') || '25', 10);
    var shortMinutes = parseInt(widget.getAttribute('data-short') || '5', 10);
    var longMinutes = parseInt(widget.getAttribute('data-long') || '15', 10);
    var CIRCUMFERENCE = 2 * Math.PI * 106;

    var mode = 'focus';
    var totalSeconds = focusMinutes * 60;
    var remainingSeconds = totalSeconds;
    var running = false;
    var endAt = null;
    var intervalId = null;
    var round = 1;
    var intervalStartedAt = null;
    var saving = false;
    var completedFocusIntervals = 0;

    if (ring) {
        ring.style.strokeDasharray = CIRCUMFERENCE;
        ring.style.strokeDashoffset = '0';
    }

    function setStatus(message, icon) {
        if (!status) return;
        status.innerHTML = '<i class="bi ' + (icon || 'bi-info-circle') + '"></i> ' + message;
    }

    function formatClock(seconds) {
        seconds = Math.max(0, Math.ceil(seconds));
        var mins = Math.floor(seconds / 60);
        var secs = seconds % 60;
        return String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
    }

    function currentModeDuration() {
        if (mode === 'focus') return focusMinutes * 60;
        if (mode === 'long') return longMinutes * 60;
        return shortMinutes * 60;
    }

    function currentModeBreak() {
        return mode === 'focus' ? 0 : (mode === 'long' ? longMinutes : shortMinutes);
    }

    function currentFocusSeconds() {
        if (mode !== 'focus') return 0;
        return Math.max(0, totalSeconds - remainingSeconds);
    }

    function updateRoundDots() {
        if (!dots.length) return;
        dots.forEach(function (dot, index) {
            dot.classList.toggle('active', index < (round - 1));
            dot.classList.toggle('current', index === round - 1);
        });
    }

    function updateDisplay() {
        if (display) display.textContent = formatClock(remainingSeconds);
        if (modeLabel) {
            modeLabel.textContent = mode === 'focus' ? 'Focus' : (mode === 'long' ? 'Long break' : 'Short break');
        }
        if (roundLabel) {
            roundLabel.textContent = mode === 'focus' ? 'Round ' + round + ' of 4' : (mode === 'long' ? 'Long reset' : 'Recover');
        }
        if (ring) {
            var progress = 1 - (remainingSeconds / Math.max(1, totalSeconds));
            ring.style.strokeDashoffset = String(CIRCUMFERENCE * progress);
        }
        if (card) card.setAttribute('data-mode', mode);
        if (toggleLabel) {
            toggleLabel.textContent = running ? 'Pause' : (mode === 'focus' ? 'Start focus' : 'Start break');
        }
        if (toggleButton) {
            var icon = toggleButton.querySelector('i');
            if (icon) icon.className = running ? 'bi bi-pause-fill' : 'bi bi-play-fill';
            toggleButton.classList.toggle('is-running', running);
        }
        updateRoundDots();
        updateInputState();
    }

    function updateInputState() {
        var started = running || remainingSeconds < totalSeconds || currentFocusSeconds() > 0;
        [focusInput, shortInput, longInput, methodSelect].forEach(function (input) {
            if (input) input.disabled = started;
        });
    }

    function stopTick() {
        if (intervalId) {
            clearInterval(intervalId);
            intervalId = null;
        }
    }

    function startTick() {
        stopTick();
        running = true;
        endAt = Date.now() + remainingSeconds * 1000;
        intervalId = setInterval(tick, 250);
        updateDisplay();
    }

    function tick() {
        var seconds = Math.ceil((endAt - Date.now()) / 1000);
        if (seconds <= 0) {
            remainingSeconds = 0;
            updateDisplay();
            completeInterval();
            return;
        }
        remainingSeconds = seconds;
        updateDisplay();
    }

    function pauseTimer() {
        if (!running) return;
        remainingSeconds = Math.max(0, Math.ceil((endAt - Date.now()) / 1000));
        running = false;
        stopTick();
        updateDisplay();
        setStatus('Paused. Your progress is held here.', 'bi-pause-circle');
    }

    function resetTimer(silent) {
        stopTick();
        running = false;
        mode = 'focus';
        round = 1;
        completedFocusIntervals = 0;
        totalSeconds = focusMinutes * 60;
        remainingSeconds = totalSeconds;
        intervalStartedAt = null;
        endAt = null;
        if (savedBadge) savedBadge.hidden = true;
        updateDisplay();
        if (!silent) setStatus('Timer reset. Pick your pace and begin when ready.', 'bi-arrow-counterclockwise');
    }

    function readConfigInputs() {
        var focus = parseInt(focusInput ? focusInput.value : focusMinutes, 10);
        var short = parseInt(shortInput ? shortInput.value : shortMinutes, 10);
        var long = parseInt(longInput ? longInput.value : longMinutes, 10);
        focusMinutes = Math.min(120, Math.max(1, isNaN(focus) ? 25 : focus));
        shortMinutes = Math.min(60, Math.max(1, isNaN(short) ? 5 : short));
        longMinutes = Math.min(120, Math.max(5, isNaN(long) ? 15 : long));
        if (focusInput) focusInput.value = focusMinutes;
        if (shortInput) shortInput.value = shortMinutes;
        if (longInput) longInput.value = longMinutes;
    }

    function setMode(nextMode) {
        mode = nextMode;
        totalSeconds = currentModeDuration();
        remainingSeconds = totalSeconds;
        intervalStartedAt = null;
        running = false;
        stopTick();
        updateDisplay();
    }

    function playChime() {
        try {
            var AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            var audio = new AudioCtx();
            var oscillator = audio.createOscillator();
            var gain = audio.createGain();
            oscillator.connect(gain);
            gain.connect(audio.destination);
            oscillator.frequency.value = 660;
            oscillator.type = 'sine';
            gain.gain.setValueAtTime(0.0001, audio.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.12, audio.currentTime + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + 0.6);
            oscillator.start();
            oscillator.stop(audio.currentTime + 0.65);
        } catch (e) { /* audio is optional */ }
    }

    function saveSession(durationMinutes, breakMinutes, startedAt, endedAt, sessionStatus) {
        if (!saveUrl || saving) return Promise.resolve(false);
        saving = true;
        if (saveButton) saveButton.disabled = true;
        var data = new FormData();
        data.append('action', 'save_session');
        data.append('csrf_token', csrf);
        data.append('method_id', methodId);
        data.append('duration_minutes', Math.max(1, Math.round(durationMinutes)));
        data.append('break_minutes', breakMinutes);
        data.append('started_at', (startedAt || new Date(Date.now() - durationMinutes * 60000)).toISOString());
        data.append('ended_at', (endedAt || new Date()).toISOString());
        data.append('notes', notesInput ? notesInput.value : '');
        data.append('status', sessionStatus || 'completed');

        return fetch(saveUrl, {
            method: 'POST',
            body: data,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.json().then(function (payload) {
                    if (!response.ok || !payload.success) throw new Error(payload.message || 'Could not save the session.');
                    return payload;
                });
            })
            .then(function (payload) {
                if (savedBadge) {
                    savedBadge.hidden = false;
                    savedBadge.textContent = 'Session saved';
                    savedBadge.innerHTML = '<i class="bi bi-check2-circle"></i> ' + payload.message;
                }
                if (window.StudySpace && window.StudySpace.toast) {
                    window.StudySpace.toast(payload.message, 'success');
                }
                return true;
            })
            .catch(function (error) {
                if (window.StudySpace && window.StudySpace.toast) {
                    window.StudySpace.toast(error.message || 'The session could not be saved.', 'danger');
                }
                setStatus('Could not save automatically. Use “Finish &amp; save” before leaving.', 'bi-exclamation-circle');
                return false;
            })
            .finally(function () {
                saving = false;
                if (saveButton) saveButton.disabled = false;
            });
    }

    function completeInterval() {
        stopTick();
        running = false;
        var finishedMode = mode;
        playChime();

        if (finishedMode === 'focus') {
            var started = intervalStartedAt || new Date(Date.now() - focusMinutes * 60000);
            var ended = new Date();
            completedFocusIntervals++;
            var longBreakDue = completedFocusIntervals % 4 === 0;
            var breakLength = longBreakDue ? longMinutes : shortMinutes;
            saveSession(focusMinutes, breakLength, started, ended, 'completed').then(function (saved) {
                if (saved) {
                    setStatus('Focus interval complete and saved. Step away for ' + breakLength + ' minutes.', 'bi-check2-circle');
                }
            });
            round = longBreakDue ? 4 : Math.min(4, round + 1);
            setMode(longBreakDue ? 'long' : 'short');
            if (savedBadge) savedBadge.hidden = false;
        } else {
            if (finishedMode === 'long') round = 1;
            setMode('focus');
            setStatus('Break complete. Ready for the next focused round?', 'bi-sun');
        }
    }

    function manualSave() {
        if (saving) return;
        if (mode !== 'focus') {
            setStatus('Breaks are not counted as study time. Finish a focus interval first.', 'bi-info-circle');
            return;
        }
        var seconds = currentFocusSeconds();
        if (seconds < 30) {
            setStatus('Give it at least 30 seconds of focus before saving.', 'bi-hourglass');
            return;
        }
        var duration = seconds / 60;
        var started = intervalStartedAt || new Date(Date.now() - seconds * 1000);
        pauseTimer();
        saveSession(duration, 0, started, new Date(), 'partial').then(function (saved) {
            if (saved) {
                setStatus('Partial session saved: ' + Math.max(1, Math.round(duration)) + ' minute(s).', 'bi-cloud-check');
                resetTimer(true);
                if (savedBadge) savedBadge.hidden = false;
            }
        });
    }

    /* Controls */
    if (toggleButton) {
        toggleButton.addEventListener('click', function () {
            if (running) {
                pauseTimer();
                return;
            }
            readConfigInputs();
            if (remainingSeconds <= 0) {
                remainingSeconds = currentModeDuration();
            }
            if (!intervalStartedAt) intervalStartedAt = new Date();
            if (savedBadge) savedBadge.hidden = true;
            startTick();
            setStatus(mode === 'focus' ? 'Focus mode. Keep this tab open and let the rest wait.' : 'Break time. Move, breathe, drink water.', 'bi-play-circle');
        });
    }

    if (resetButton) {
        resetButton.addEventListener('click', function () {
            if (running || currentFocusSeconds() > 30) {
                if (!window.confirm('Reset the timer? Unsaved focus time will be lost.')) return;
            }
            resetTimer(false);
        });
    }

    if (skipButton) {
        skipButton.addEventListener('click', function () {
            if (currentFocusSeconds() > 30 && !window.confirm('Skip this interval? Unsaved focus time will be lost.')) return;
            stopTick();
            running = false;
            if (mode === 'focus') {
                var breakLength = round >= 4 ? longMinutes : shortMinutes;
                setMode(round >= 4 ? 'long' : 'short');
                setStatus('Skipped ahead. Take a ' + breakLength + '-minute break when you are ready.', 'bi-skip-forward');
            } else {
                if (mode === 'long') round = 1;
                setMode('focus');
                setStatus('Break skipped. A fresh focus round is ready.', 'bi-skip-forward');
            }
        });
    }

    if (saveButton) {
        saveButton.addEventListener('click', manualSave);
    }

    [focusInput, shortInput, longInput].forEach(function (input) {
        if (!input) return;
        input.addEventListener('change', function () {
            if (running || remainingSeconds < totalSeconds) return;
            readConfigInputs();
            if (mode === 'focus') {
                totalSeconds = focusMinutes * 60;
                remainingSeconds = totalSeconds;
            }
            updateDisplay();
        });
    });

    if (methodSelect) {
        methodSelect.addEventListener('change', function () {
            var option = methodSelect.options[methodSelect.selectedIndex];
            methodId = parseInt(methodSelect.value, 10) || 0;
            methodName = option.getAttribute('data-name') || 'Free study';
            var focus = parseInt(option.getAttribute('data-focus') || '25', 10);
            var short = parseInt(option.getAttribute('data-short') || '5', 10);
            var long = parseInt(option.getAttribute('data-long') || '15', 10);
            focusMinutes = focus;
            shortMinutes = short;
            longMinutes = long;
            if (focusInput) focusInput.value = focus;
            if (shortInput) shortInput.value = short;
            if (longInput) longInput.value = long;
            methodLabels.forEach(function (label) { label.textContent = methodName; });
            resetTimer(true);
            setStatus('Method changed to ' + methodName + '. Your timer is ready.', 'bi-lightbulb');
        });
    }

    // Initialise from server-provided settings.
    readConfigInputs();
    resetTimer(true);
})();
