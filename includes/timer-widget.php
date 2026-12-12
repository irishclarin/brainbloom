<?php
/**
 * Shared study timer widget.
 * Expects:
 *   $timerMethodId, $timerMethodName, $timerFocus, $timerShort, $timerLong
 * Optional: $timerMethods (array), $timerShowSelect (bool), $timerTitle
 */
$timerMethodId = $timerMethodId ?? 0;
$timerMethodName = $timerMethodName ?? 'Free study';
$timerFocus = $timerFocus ?? 25;
$timerShort = $timerShort ?? 5;
$timerLong = $timerLong ?? 15;
$timerShowSelect = $timerShowSelect ?? false;
$timerTitle = $timerTitle ?? 'Focus timer';
?>
<section class="timer-widget-card" id="focusTimer">
    <div class="timer-widget-head">
        <div>
            <span class="section-kicker"><i class="bi bi-stopwatch"></i> <?= e($timerTitle) ?></span>
            <h2><span data-timer-method-name><?= e($timerMethodName) ?></span></h2>
        </div>
        <span class="timer-saved-badge" data-timer-saved-badge hidden><i class="bi bi-check2-circle"></i> Session saved</span>
    </div>

    <div class="timer-widget-body" data-timer
         data-save-url="<?= url('actions/study-actions.php') ?>"
         data-csrf="<?= e(csrf_token()) ?>"
         data-method-id="<?= (int) $timerMethodId ?>"
         data-method-name="<?= e($timerMethodName) ?>"
         data-focus="<?= (int) $timerFocus ?>"
         data-short="<?= (int) $timerShort ?>"
         data-long="<?= (int) $timerLong ?>">

        <div class="timer-ring-column">
            <div class="timer-ring">
                <svg viewBox="0 0 240 240" aria-hidden="true">
                    <circle class="timer-ring-bg" cx="120" cy="120" r="106"></circle>
                    <circle class="timer-ring-progress" cx="120" cy="120" r="106" data-timer-ring></circle>
                </svg>
                <div class="timer-ring-center">
                    <span class="timer-mode" data-timer-mode>Focus</span>
                    <strong class="timer-display" data-timer-display><?= sprintf('%02d:00', (int) $timerFocus) ?></strong>
                    <span class="timer-round" data-timer-round>Round 1 of 4</span>
                </div>
            </div>
            <div class="timer-dots" data-timer-dots>
                <span class="active"></span><span></span><span></span><span></span>
            </div>
        </div>

        <div class="timer-control-column">
            <?php if ($timerShowSelect): ?>
                <div class="timer-field">
                    <label class="form-label" for="timerMethodSelect">Study method</label>
                    <select class="form-select" id="timerMethodSelect" data-timer-method-select>
                        <option value="0" data-name="Free study" data-focus="<?= (int) $timerFocus ?>" data-short="<?= (int) $timerShort ?>" data-long="<?= (int) $timerLong ?>" <?= $timerMethodId === 0 ? 'selected' : '' ?>>Free study</option>
                        <?php foreach (($timerMethods ?? []) as $method): ?>
                            <option value="<?= (int) $method['id'] ?>"
                                    data-name="<?= e($method['name']) ?>"
                                    data-focus="<?= (int) $method['focus_minutes'] ?>"
                                    data-short="<?= (int) $method['break_minutes'] ?>"
                                    data-long="<?= (int) $settings['long_break'] ?>"
                                    <?= (int) $method['id'] === (int) $timerMethodId ? 'selected' : '' ?>>
                                <?= e($method['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="timer-input-grid">
                <div class="timer-field">
                    <label class="form-label" for="timerFocusInput">Focus (min)</label>
                    <input type="number" class="form-control" id="timerFocusInput" data-timer-focus-input min="1" max="120" value="<?= (int) $timerFocus ?>">
                </div>
                <div class="timer-field">
                    <label class="form-label" for="timerShortInput">Short break</label>
                    <input type="number" class="form-control" id="timerShortInput" data-timer-short-input min="1" max="60" value="<?= (int) $timerShort ?>">
                </div>
                <div class="timer-field">
                    <label class="form-label" for="timerLongInput">Long break</label>
                    <input type="number" class="form-control" id="timerLongInput" data-timer-long-input min="5" max="120" value="<?= (int) $timerLong ?>">
                </div>
            </div>

            <div class="timer-actions">
                <button type="button" class="btn btn-primary timer-main-btn" data-timer-toggle>
                    <i class="bi bi-play-fill"></i> <span>Start focus</span>
                </button>
                <button type="button" class="btn btn-quiet" data-timer-reset title="Reset timer"><i class="bi bi-arrow-counterclockwise"></i></button>
                <button type="button" class="btn btn-quiet" data-timer-skip title="Skip to next interval"><i class="bi bi-skip-forward"></i></button>
            </div>

            <div class="timer-field timer-notes-field">
                <label class="form-label" for="timerNotes">Session note <span>(optional)</span></label>
                <input type="text" class="form-control" id="timerNotes" data-timer-notes maxlength="255" placeholder="What are you focusing on?">
            </div>

            <div class="timer-footer-row">
                <p class="timer-status" data-timer-status><i class="bi bi-info-circle"></i> Set your pace, then press start. Completed focus time is saved to your analytics.</p>
                <button type="button" class="btn btn-soft btn-sm" data-timer-save><i class="bi bi-cloud-check"></i> Finish &amp; save</button>
            </div>
        </div>
    </div>
</section>
