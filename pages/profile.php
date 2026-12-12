<?php
require_once __DIR__ . '/../includes/app.php';
$user = require_login($pdo);
$settings = get_user_settings($pdo, (int) $user['id']);
$userId = (int) $user['id'];

$activePage = 'profile';
$pageTitle = 'Profile';

$totalMinutesStmt = $pdo->prepare("SELECT COALESCE(SUM(duration_minutes), 0) FROM study_sessions WHERE user_id = ? AND status = 'completed'");
$totalMinutesStmt->execute([$userId]);
$totalMinutes = (int) $totalMinutesStmt->fetchColumn();

$sessionsStmt = $pdo->prepare("SELECT COUNT(*) FROM study_sessions WHERE user_id = ? AND status = 'completed'");
$sessionsStmt->execute([$userId]);
$sessionCount = (int) $sessionsStmt->fetchColumn();

$tasksStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND status = 'Completed'");
$tasksStmt->execute([$userId]);
$completedTasks = (int) $tasksStmt->fetchColumn();

$methodStmt = $pdo->prepare("SELECT method_name, COUNT(*) uses, SUM(duration_minutes) mins FROM study_sessions
    WHERE user_id = ? AND status = 'completed' GROUP BY method_name ORDER BY uses DESC, mins DESC LIMIT 1");
$methodStmt->execute([$userId]);
$favMethod = $methodStmt->fetch();
$streaks = study_streaks($pdo, $userId);
$avatarUrl = avatar_url($user['avatar']);
$joined = date('F j, Y', strtotime($user['created_at']));

include __DIR__ . '/../includes/header.php';
?>

<section class="page-heading">
    <div>
        <span class="section-kicker"><i class="bi bi-person-circle"></i> Your space</span>
        <h1>Profile</h1>
        <p>The person behind the progress. Keep your details current and your goals visible.</p>
    </div>
    <div class="heading-actions">
        <a href="<?= url('pages/settings.php') ?>" class="btn btn-soft"><i class="bi bi-sliders"></i> Open settings</a>
    </div>
</section>

<section class="profile-hero">
    <div class="profile-hero-avatar">
        <?php if ($avatarUrl): ?>
            <img src="<?= e($avatarUrl) ?>" alt="Profile picture of <?= e($user['full_name']) ?>" class="avatar avatar-xl">
        <?php else: ?>
            <span class="avatar avatar-xl avatar-fallback"><?= e(initials($user['full_name'])) ?></span>
        <?php endif; ?>
        <button type="button" class="avatar-camera" data-bs-toggle="modal" data-bs-target="#avatarModal" aria-label="Change profile picture"><i class="bi bi-camera"></i></button>
    </div>
    <div class="profile-hero-copy">
        <h2><?= e($user['full_name']) ?></h2>
        <span class="profile-handle">@<?= e($user['username']) ?> · <?= e($user['email']) ?></span>
        <p><?= e($user['bio'] ?: 'Add a short description about what you are studying and what you are working toward.') ?></p>
        <div class="profile-hero-meta">
            <span><i class="bi bi-calendar3"></i> Joined <?= e($joined) ?></span>
            <span><i class="bi bi-fire"></i> <?= (int) $streaks['current'] ?>-day streak</span>
            <span><i class="bi bi-bullseye"></i> <?= e(number_format((float) $settings['daily_goal_hours'], 1)) ?>h daily goal</span>
        </div>
    </div>
    <div class="profile-hero-actions">
        <button type="button" class="btn btn-soft" data-bs-toggle="modal" data-bs-target="#avatarModal"><i class="bi bi-image"></i> Change photo</button>
    </div>
</section>

<div class="row g-4 mt-1">
    <div class="col-lg-8">
        <section class="surface-card">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Personal information</span>
                    <h2>Edit your details</h2>
                </div>
            </div>
            <form method="post" action="<?= url('actions/profile-actions.php') ?>" class="app-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="fullName">Full name</label>
                        <input type="text" class="form-control" id="fullName" name="full_name" maxlength="120" value="<?= e($user['full_name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="username">Username</label>
                        <div class="input-icon-wrap compact-input">
                            <i class="bi bi-at"></i>
                            <input type="text" class="form-control" id="username" name="username" maxlength="30" value="<?= e($user['username']) ?>" required>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Email address</label>
                    <div class="input-icon-wrap compact-input">
                        <i class="bi bi-envelope"></i>
                        <input type="email" class="form-control" id="email" name="email" maxlength="190" value="<?= e($user['email']) ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="bio">Short personal description</label>
                    <textarea class="form-control" id="bio" name="bio" rows="4" maxlength="1000" placeholder="What are you studying? What are you working toward?"><?= e($user['bio'] ?? '') ?></textarea>
                    <span class="form-hint">A sentence or two is plenty.</span>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Save profile</button>
                </div>
            </form>
        </section>

        <section class="surface-card mt-4">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Security</span>
                    <h2>Change password</h2>
                </div>
                <span class="soft-pill"><i class="bi bi-shield-lock"></i> Private</span>
            </div>
            <form method="post" action="<?= url('actions/profile-actions.php') ?>" class="app-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <input type="hidden" name="return_to" value="profile">
                <div class="form-group">
                    <label class="form-label" for="currentPassword">Current password</label>
                    <div class="input-icon-wrap compact-input">
                        <i class="bi bi-lock"></i>
                        <input type="password" class="form-control" id="currentPassword" name="current_password" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="currentPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="newPassword">New password</label>
                        <div class="input-icon-wrap compact-input">
                            <i class="bi bi-shield-lock"></i>
                            <input type="password" class="form-control" id="newPassword" name="new_password" minlength="8" autocomplete="new-password" placeholder="At least 8 characters" required>
                            <button type="button" class="password-toggle" data-password-toggle="newPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="confirmNewPassword">Confirm new password</label>
                        <div class="input-icon-wrap compact-input">
                            <i class="bi bi-shield-check"></i>
                            <input type="password" class="form-control" id="confirmNewPassword" name="confirm_password" autocomplete="new-password" required>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-soft"><i class="bi bi-shield-check"></i> Update password</button>
                </div>
            </form>
        </section>
    </div>

    <div class="col-lg-4">
        <section class="surface-card profile-summary-card">
            <div class="card-heading">
                <div>
                    <span class="section-kicker">Study summary</span>
                    <h2>Your learning footprint</h2>
                </div>
            </div>
            <div class="profile-stat-list">
                <div><span><i class="bi bi-hourglass-split"></i> Total study time</span><strong><?= e(format_minutes($totalMinutes)) ?></strong></div>
                <div><span><i class="bi bi-collection-play"></i> Study sessions</span><strong><?= $sessionCount ?></strong></div>
                <div><span><i class="bi bi-check2-circle"></i> Tasks completed</span><strong><?= $completedTasks ?></strong></div>
                <div><span><i class="bi bi-lightbulb"></i> Favorite method</span><strong class="small-value"><?= e($favMethod['method_name'] ?? 'Not yet') ?></strong></div>
                <div><span><i class="bi bi-fire"></i> Current streak</span><strong><?= (int) $streaks['current'] ?> days</strong></div>
                <div><span><i class="bi bi-trophy"></i> Longest streak</span><strong><?= (int) $streaks['longest'] ?> days</strong></div>
                <div><span><i class="bi bi-bullseye"></i> Daily goal</span><strong><?= e(number_format((float) $settings['daily_goal_hours'], 1)) ?> hours</strong></div>
            </div>
            <div class="profile-goal-note">
                <i class="bi bi-quote"></i>
                <p>Your pace is valid. Keep showing up for the person you are becoming.</p>
            </div>
        </section>

        <section class="surface-card mt-4">
            <div class="card-heading compact-heading">
                <div>
                    <span class="section-kicker">Account</span>
                    <h2>Details</h2>
                </div>
            </div>
            <dl class="aside-facts">
                <div><dt>Username</dt><dd>@<?= e($user['username']) ?></dd></div>
                <div><dt>Member since</dt><dd><?= e($joined) ?></dd></div>
                <div><dt>Last sign-in</dt><dd><?= $user['last_login_at'] ? e(date('M j, g:i A', strtotime($user['last_login_at']))) : 'This session' ?></dd></div>
                <div><dt>Account ID</dt><dd>#<?= str_pad((string) $userId, 4, '0', STR_PAD_LEFT) ?></dd></div>
            </dl>
        </section>
    </div>
</div>

<!-- Avatar modal -->
<div class="modal fade" id="avatarModal" tabindex="-1" aria-labelledby="avatarModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content app-modal">
            <div class="modal-header">
                <div>
                    <span class="section-kicker">Profile picture</span>
                    <h2 class="modal-title" id="avatarModalLabel">A face for your space</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="avatar-preview-wrap">
                    <?php if ($avatarUrl): ?>
                        <img src="<?= e($avatarUrl) ?>" alt="" class="avatar avatar-xl" data-avatar-preview>
                    <?php else: ?>
                        <span class="avatar avatar-xl avatar-fallback" data-avatar-preview-text><?= e(initials($user['full_name'])) ?></span>
                        <img src="" alt="" class="avatar avatar-xl" data-avatar-preview hidden>
                    <?php endif; ?>
                </div>
                <form method="post" action="<?= url('actions/profile-actions.php') ?>" enctype="multipart/form-data" class="app-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload_avatar">
                    <div class="form-group">
                        <label class="form-label" for="avatarFile">Upload a new image</label>
                        <input type="file" class="form-control" id="avatarFile" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" required data-avatar-input>
                        <span class="form-hint">JPG, PNG, WEBP, or GIF · maximum 2 MB.</span>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-upload"></i> Upload picture</button>
                    </div>
                </form>
                <?php if ($avatarUrl): ?>
                    <form method="post" action="<?= url('actions/profile-actions.php') ?>" class="mt-2" data-confirm="Remove your profile picture?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove_avatar">
                        <button type="submit" class="btn btn-danger-soft btn-sm"><i class="bi bi-trash3"></i> Remove current picture</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
