<?php

declare(strict_types=1);

use App\Domain\SocialPost\SocialPostDestination;
use Yiisoft\Html\Html;

/**
 * @var App\Domain\SocialPost\SocialPost $model
 * @var Yiisoft\Session\Flash\Flash $flash
 * @var string $csrfToken
 * @var Yiisoft\View\WebView $this
 */

$this->setTitle('Social Post Details #' . $model->getId());

$progress = $model->getPublishingProgress();
$isFutureScheduled = $model->getDerivedStatus() === 'scheduled';
$hasActiveJobs = !$isFutureScheduled && ($progress['queued'] > 0 || $progress['processing'] > 0);
?>

<div class="rs-social-post-view">
    <div class="rs-d-flex rs-justify-content-between rs-align-items-center rs-flex-wrap rs-gap-3 rs-mb-5">
        <h2 class="rs-h1 rs-m-0"><?= Html::encode($this->getTitle()) ?></h2>
        <div class="rs-d-flex rs-gap-2">
            <?php if ($model->isEditable()): ?>
                <a href="<?= \App\Environment::url('/social-post/update?id=' . $model->getId()) ?>" class="rs-btn rs-btn--secondary">
                    <span class="glyphicon glyphicon-pencil"></span> Edit Scheduled Post
                </a>
                <form method="post" action="<?= \App\Environment::url('/social-post/cancel?id=' . $model->getId()) ?>" style="display: inline-block; margin: 0;">
                    <input type="hidden" name="_csrf" value="<?= Html::encode($csrfToken) ?>">
                    <button type="submit" class="rs-btn rs-btn--secondary" onclick="return confirm('Are you sure you want to cancel this scheduled post?');">
                        <span class="glyphicon glyphicon-remove"></span> Cancel Scheduled Post
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($model->isCancelled()): ?>
                <form method="post" action="<?= \App\Environment::url('/social-post/delete?id=' . $model->getId()) ?>" style="display: inline-block; margin: 0;">
                    <input type="hidden" name="_csrf" value="<?= Html::encode($csrfToken) ?>">
                    <button type="submit" class="rs-btn rs-btn--secondary" onclick="return confirm('Are you sure you want to permanently delete this cancelled social post? This action cannot be undone.');">
                        <span class="glyphicon glyphicon-trash"></span> Delete Cancelled Post
                    </button>
                </form>
            <?php endif; ?>

            <a href="<?= \App\Environment::url('/social-post') ?>" class="rs-btn rs-btn--secondary">Back to History</a>
        </div>
    </div>

    <?php if ($flash->has('success')): ?>
        <div class="rs-alert rs-alert--success rs-mb-4" role="alert">
            <?= Html::encode((string) $flash->get('success')) ?>
        </div>
    <?php endif; ?>
    <?php if ($flash->has('error')): ?>
        <div class="rs-alert rs-alert--danger rs-mb-4" role="alert">
            <?= Html::encode((string) $flash->get('error')) ?>
        </div>
    <?php endif; ?>

    <!-- Publishing Progress Summary Card -->
    <div class="rs-card rs-mb-4">
        <div class="rs-card__header rs-d-flex rs-justify-content-between rs-align-items-center">
            <h3 class="rs-card__title">Publishing Progress Summary</h3>
            <span id="sp-active-badge" class="rs-badge rs-badge--info" style="font-size: 12px;<?= $hasActiveJobs ? '' : ' display: none;' ?>">
                <span class="glyphicon glyphicon-refresh rs-spin" style="margin-right: 4px;"></span> Publishing in progress...
            </span>
        </div>
        <div class="rs-card__body">
            <div class="rs-d-flex rs-flex-wrap rs-gap-4 rs-align-items-center">
                <div class="rs-p-3" style="background-color: var(--rs-bg-app); border-radius: var(--rs-radius-md); min-width: 120px; text-align: center;">
                    <div id="sp-count-total" style="font-size: 24px; font-weight: 700; color: var(--rs-text-main);"><?= $progress['total'] ?></div>
                    <div class="rs-text-sm rs-text-muted">Total Jobs</div>
                </div>
                <div class="rs-p-3" style="background-color: #ecfdf5; border-radius: var(--rs-radius-md); min-width: 120px; text-align: center;">
                    <div id="sp-count-published" style="font-size: 24px; font-weight: 700; color: #047857;"><?= $progress['published'] ?></div>
                    <div class="rs-text-sm" style="color: #047857; font-weight: 500;">Published</div>
                </div>
                <div class="rs-p-3" style="background-color: #eff6ff; border-radius: var(--rs-radius-md); min-width: 120px; text-align: center;">
                    <div id="sp-count-processing" style="font-size: 24px; font-weight: 700; color: #1d4ed8;"><?= $progress['processing'] ?></div>
                    <div class="rs-text-sm" style="color: #1d4ed8; font-weight: 500;">Processing</div>
                </div>
                <div class="rs-p-3" style="background-color: #fef3c7; border-radius: var(--rs-radius-md); min-width: 120px; text-align: center;">
                    <div id="sp-count-queued" style="font-size: 24px; font-weight: 700; color: #b45309;"><?= $progress['queued'] ?></div>
                    <div class="rs-text-sm" style="color: #b45309; font-weight: 500;">Queued</div>
                </div>
                <div class="rs-p-3" style="background-color: #fef2f2; border-radius: var(--rs-radius-md); min-width: 120px; text-align: center;">
                    <div id="sp-count-failed" style="font-size: 24px; font-weight: 700; color: #b91c1c;"><?= $progress['failed'] ?></div>
                    <div class="rs-text-sm" style="color: #b91c1c; font-weight: 500;">Failed</div>
                </div>
                <?php if ($progress['cancelled'] > 0): ?>
                    <div class="rs-p-3" style="background-color: #f3f4f6; border-radius: var(--rs-radius-md); min-width: 120px; text-align: center;">
                        <div style="font-size: 24px; font-weight: 700; color: #4b5563;"><?= $progress['cancelled'] ?></div>
                        <div class="rs-text-sm" style="color: #4b5563; font-weight: 500;">Cancelled</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Master Post Information Card -->
    <div class="rs-card rs-mb-4">
        <div class="rs-card__header">
            <h3 class="rs-card__title">Master Post Information</h3>
        </div>
        <div class="rs-card__body">
            <table class="table table-striped table-bordered detail-view rs-table">
                <tbody>
                    <tr>
                        <th style="width: 200px;">ID</th>
                        <td>#<?= $model->getId() ?></td>
                    </tr>
                    <tr>
                        <th>Creator Account</th>
                        <td><?= Html::encode($model->getAccountBusinessName() ?? ('#' . $model->getAccountId())) ?></td>
                    </tr>
                    <tr>
                        <th>Author</th>
                        <td><?= Html::encode($model->getAuthorEmail() ?? ('#' . $model->getUserId())) ?></td>
                    </tr>
                    <tr>
                        <th>Content</th>
                        <td style="white-space: pre-wrap;"><?= Html::encode($model->getContent()) ?></td>
                    </tr>
                    <tr>
                        <th>Media Type</th>
                        <td><?= Html::encode(ucfirst($model->getMediaType())) ?></td>
                    </tr>
                    <tr>
                        <th>Media Attachment</th>
                        <td>
                            <?php if (!$model->hasMedia()): ?>
                                None
                            <?php elseif ($model->getMediaType() === 'image'): ?>
                                <img src="<?= Html::encode($model->getMediaUrl()) ?>" style="max-width: 200px; max-height: 150px; border-radius: var(--rs-radius-md);" class="img-thumbnail" alt="Attachment">
                            <?php else: ?>
                                <a href="<?= Html::encode($model->getMediaUrl()) ?>" target="_blank">View Media Attachment</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Post Type</th>
                        <td><?= Html::encode(ucfirst($model->getPostType())) ?></td>
                    </tr>
                    <tr>
                        <th>Scheduled Date & Time</th>
                        <td>
                            <?php if (empty($model->getScheduledAt())): ?>
                                Immediate
                            <?php else: ?>
                                <?= Html::encode($model->getScheduledAt()) ?> <span class="rs-text-sm rs-text-muted">(Australia/Perth)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Overall Status</th>
                        <td>
                            <?php
                            $status = $model->getDerivedStatus();
                            $badgeClass = 'rs-badge rs-badge--info';
                            if ($status === SocialPostDestination::STATUS_PUBLISHED) $badgeClass = 'rs-badge rs-badge--success';
                            if ($status === SocialPostDestination::STATUS_FAILED) $badgeClass = 'rs-badge rs-badge--danger';
                            if ($status === 'partially_published') $badgeClass = 'rs-badge rs-badge--warning';
                            if ($status === 'cancelled') $badgeClass = 'rs-badge rs-badge--muted';
                            if ($status === 'scheduled') $badgeClass = 'rs-badge rs-badge--primary';
                            ?>
                            <span id="sp-overall-status" class="<?= $badgeClass ?>"><?= ucfirst(str_replace('_', ' ', $status)) ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th>Created At</th>
                        <td><?= $model->getCreatedAt() ? date('M d, Y H:i:s', $model->getCreatedAt()) : '-' ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Destination Queue Jobs Card -->
    <div class="rs-card">
        <div class="rs-card__header">
            <h3 class="rs-card__title">Destination Queue Jobs (<?= count($model->getDestinations()) ?>)</h3>
        </div>
        <div class="rs-card__body">
            <div class="rs-table-wrapper">
                <table class="table table-striped table-bordered rs-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">ID</th>
                            <th>Target Location</th>
                            <th>Platform</th>
                            <th>Status</th>
                            <th>Scheduled At</th>
                            <th>Published At</th>
                            <th>Retry Engine</th>
                            <th style="max-width: 320px;">Error & Diagnostics</th>
                            <th style="width: 120px; text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($model->getDestinations())): ?>
                            <tr>
                                <td colspan="9" class="rs-text-center rs-p-5 rs-text-muted">No destination jobs recorded.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($model->getDestinations() as $d): ?>
                                <tr data-dest-id="<?= $d->getId() ?>">
                                    <td><?= $d->getId() ?></td>
                                    <td><?= Html::encode($d->getDestinationName() ?? $model->getAccountBusinessName() ?? ('#' . $d->getAccountId())) ?></td>
                                    <td data-dest-status>
                                        <?php
                                        $plat = $d->getPlatform();
                                        $platBadge = 'rs-badge rs-badge--muted';
                                        if ($plat === 'facebook') $platBadge = 'rs-badge rs-badge--primary';
                                        if ($plat === 'instagram') $platBadge = 'rs-badge rs-badge--danger';
                                        if ($plat === 'google') $platBadge = 'rs-badge rs-badge--info';
                                        ?>
                                        <span class="<?= $platBadge ?>"><?= ucfirst($plat) ?></span>
                                    </td>
                                    <td data-dest-status>
                                        <?php
                                        if ($d->getErrorMessage() === 'Cancelled by user' || $model->isCancelled()) {
                                            echo '<span class="rs-badge rs-badge--muted">Cancelled</span>';
                                        } elseif ($d->isPublished()) {
                                            echo '<span class="rs-badge rs-badge--success">Published</span>';
                                        } elseif ($d->isFailed()) {
                                            echo '<span class="rs-badge rs-badge--danger">Failed</span>';
                                        } elseif ($d->isVerifying()) {
                                            if (!empty($d->getErrorMessage())) {
                                                echo '<span class="rs-badge rs-badge--warning">Verification pending</span>';
                                            } else {
                                                echo '<span class="rs-badge rs-badge--info">Verifying with Google</span>';
                                            }
                                        } elseif ($d->isProcessing()) {
                                            echo '<span class="rs-badge rs-badge--info">Publishing</span>';
                                        } else {
                                            echo '<span class="rs-badge rs-badge--warning">Queued</span>';
                                        }
                                        ?>
                                    </td>
                                    <td><?= Html::encode($d->getScheduledAt()) ?> <span class="rs-text-sm rs-text-muted">(Perth)</span></td>
                                    <td data-dest-published-at><?= Html::encode($d->getPublishedAt() ?? '-') ?></td>
                                    <td data-dest-status>
                                        <?php
                                        $count = (int) $d->getRetryCount();
                                        $label = 'Attempt #' . ($count + 1);
                                        $isAmbiguous = str_starts_with($d->getErrorMessage() ?? '', 'Ambiguous delivery:');
                                        if ($d->isFailed() && $d->getErrorMessage() !== 'Cancelled by user') {
                                            if ($isAmbiguous) {
                                                $label .= ' <span class="rs-badge rs-badge--danger" style="font-size:10px;">Ambiguous Failure</span>';
                                            } else {
                                                $label .= ' <span class="rs-badge rs-badge--warning" style="font-size:10px;">Retry Available</span>';
                                            }
                                        } elseif ($d->isPublished()) {
                                            $label .= ' <span class="rs-badge rs-badge--success" style="font-size:10px;">Completed</span>';
                                        } elseif ($d->isVerifying()) {
                                            $label .= ' <span class="rs-badge rs-badge--info" style="font-size:10px;">Verify #' . ((int) $d->getVerificationAttempts()) . '</span>';
                                            if ($d->getLastVerifiedAt() !== null) {
                                                $label .= '<br><span class="rs-text-sm rs-text-muted">Last checked: ' . Html::encode($d->getLastVerifiedAt()) . '</span>';
                                            }
                                        }
                                        echo $label;
                                        ?>
                                    </td>
                                    <td style="word-break: break-word; overflow-wrap: anywhere; max-width: 320px;">
                                        <?php if (!empty($d->getErrorMessage())): ?>
                                            <div class="has-error"><span class="rs-help-block" title="<?= Html::encode($d->getErrorMessage()) ?>"><?= Html::encode($d->getErrorMessage()) ?></span></div>
                                        <?php elseif (!empty($d->getRemotePostId())): ?>
                                            <span class="rs-text-sm" style="font-weight: 500; word-break: break-all; overflow-wrap: anywhere;">Remote ID: <code style="word-break: break-all; overflow-wrap: anywhere; font-size: 12px; background-color: var(--rs-bg-app); padding: 2px 6px; border-radius: var(--rs-radius-sm); color: var(--rs-text-main); font-family: monospace;"><?= Html::encode($d->getRemotePostId()) ?></code></span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <?php if ($d->isVerifyGoogleStatusEligible()): ?>
                                            <form method="post" action="<?= \App\Environment::url('/social-post/retry?id=' . $model->getId()) ?>" style="display: inline-block; margin: 0;">
                                                <input type="hidden" name="_csrf" value="<?= Html::encode($csrfToken) ?>">
                                                <input type="hidden" name="destination_id" value="<?= $d->getId() ?>">
                                                <button type="submit" class="rs-btn rs-btn--warning rs-btn--sm" title="Fetch the latest Google Business Profile status for this post without creating a duplicate">
                                                    <span class="glyphicon glyphicon-refresh"></span> Verify Google Status
                                                </button>
                                            </form>
                                        <?php elseif ($d->isFailed() && $d->getErrorMessage() !== 'Cancelled by user'): ?>
                                            <?php if ($isAmbiguous): ?>
                                                <?php if ($d->isVerifyGoogleStatusEligible()): ?>
                                                    <form method="post" action="<?= \App\Environment::url('/social-post/retry?id=' . $model->getId()) ?>" style="display: inline-block; margin: 0;">
                                                        <input type="hidden" name="_csrf" value="<?= Html::encode($csrfToken) ?>">
                                                        <input type="hidden" name="destination_id" value="<?= $d->getId() ?>">
                                                        <button type="submit" class="rs-btn rs-btn--warning rs-btn--sm" title="Fetch the latest Google Business Profile status for this post without creating a duplicate">
                                                            <span class="glyphicon glyphicon-refresh"></span> Verify Google Status
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <?php
                                                    $elapsed = time() - $d->getUpdatedAt();
                                                    $remainingSeconds = max(0, 900 - $elapsed);
                                                    $isCooldownActive = $remainingSeconds > 0;
                                                    $remainingMinutes = (int) ceil($remainingSeconds / 60);
                                                    ?>
                                                    <button type="button" class="rs-btn rs-btn--warning rs-btn--sm" onclick="openAmbiguousModal(<?= $d->getId() ?>)">
                                                        <span class="glyphicon glyphicon-alert"></span> Review & Override
                                                    </button>

                                                <!-- Ambiguous Override Modal Dialog -->
                                                <div id="ambiguous-modal-<?= $d->getId() ?>" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); z-index: 9999; align-items: center; justify-content: center; padding: 1.5rem; text-align: left; white-space: normal;">
                                                    <div style="background: #ffffff; width: 100%; max-width: 580px; border-radius: 12px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); overflow: hidden; display: flex; flex-direction: column;">
                                                        <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #fef2f2;">
                                                            <h4 style="margin: 0; color: #991b1b; font-weight: 700; font-size: 1.1rem;">
                                                                <span class="glyphicon glyphicon-warning-sign"></span> Review Ambiguous Delivery — Destination #<?= $d->getId() ?>
                                                            </h4>
                                                            <button type="button" style="border: none; background: none; font-size: 1.5rem; cursor: pointer; color: #64748b; line-height: 1;" onclick="closeAmbiguousModal(<?= $d->getId() ?>)">&times;</button>
                                                        </div>
                                                        <div style="padding: 1.5rem; font-size: 14px; line-height: 1.5;">
                                                            <div style="background: #fff1f2; border: 1px solid #fecdd3; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; color: #9f1239;">
                                                                <strong>Warning:</strong> A network timeout occurred during delivery. The post may have been created on this platform even though our system never received confirmation. Please check your social feed directly. If you retry, a duplicate post may be created.
                                                            </div>

                                                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px;">
                                                                <div style="font-weight: 600; color: #334155; margin-bottom: 4px;">Destination Details:</div>
                                                                <div><strong>Platform:</strong> <?= ucfirst($plat) ?></div>
                                                                <div><strong>Target:</strong> <?= Html::encode($d->getDestinationName() ?? ('#' . $d->getAccountId())) ?></div>
                                                                <div><strong>Original Error:</strong> <code style="word-break: break-all; color: #dc2626;"><?= Html::encode($d->getErrorMessage()) ?></code></div>
                                                            </div>

                                                            <?php if ($isCooldownActive): ?>
                                                                <div style="background: #fefce8; border: 1px solid #fef08a; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; color: #854d0e;">
                                                                    <strong>Operational Settling Cooldown Active:</strong><br>
                                                                    Please wait approximately <strong><?= $remainingMinutes ?> more minute(s)</strong> (<?= $remainingSeconds ?>s) for remote processing queues and replication lag to settle before retrying. The server will reject override requests while cooldown is active.
                                                                </div>
                                                            <?php endif; ?>

                                                            <form method="post" action="<?= \App\Environment::url('/social-post/retry?id=' . $model->getId()) ?>">
                                                                <input type="hidden" name="_csrf" value="<?= Html::encode($csrfToken) ?>">
                                                                <input type="hidden" name="destination_id" value="<?= $d->getId() ?>">

                                                                <div style="background: #fafaf9; border: 1px solid #e7e5e4; border-radius: 8px; padding: 14px; margin-bottom: 20px;">
                                                                    <label style="display: flex; gap: 10px; align-items: flex-start; cursor: pointer; margin: 0; font-weight: normal; color: #1c1917;">
                                                                        <input type="checkbox" name="confirm_remote_absent" value="1" required style="margin-top: 3px;" <?= $isCooldownActive ? 'disabled' : '' ?>>
                                                                        <span>I have inspected the external <?= ucfirst($plat) ?> channel directly and confirm that this post was <strong>NOT</strong> published remotely. I accept responsibility for any duplicate posting risk.</span>
                                                                    </label>
                                                                </div>

                                                                <div style="display: flex; justify-content: flex-end; gap: 12px;">
                                                                    <button type="button" class="rs-btn rs-btn--secondary" onclick="closeAmbiguousModal(<?= $d->getId() ?>)">Cancel</button>
                                                                    <button type="submit" class="rs-btn rs-btn--danger" <?= $isCooldownActive ? 'disabled title="Cooldown active. Server will reject."' : '' ?>>
                                                                        <span class="glyphicon glyphicon-repeat"></span> Confirm & Override Retry
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <form method="post" action="<?= \App\Environment::url('/social-post/retry?id=' . $model->getId()) ?>" style="display: inline-block; margin: 0;">
                                                    <input type="hidden" name="_csrf" value="<?= Html::encode($csrfToken) ?>">
                                                    <input type="hidden" name="destination_id" value="<?= $d->getId() ?>">
                                                    <button type="submit" class="rs-btn rs-btn--secondary rs-btn--sm" onclick="return confirm('Are you sure you want to retry publishing to this destination?');">
                                                        <span class="glyphicon glyphicon-repeat"></span> Retry
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function openAmbiguousModal(id) {
    var el = document.getElementById('ambiguous-modal-' + id);
    if (el) {
        el.style.display = 'flex';
    }
}
function closeAmbiguousModal(id) {
    var el = document.getElementById('ambiguous-modal-' + id);
    if (el) {
        el.style.display = 'none';
    }
}

(function() {
    var hasActiveJobs = <?= $hasActiveJobs ? 'true' : 'false' ?>;
    if (!hasActiveJobs) {
        return;
    }

    var statusUrl = <?= json_encode(\App\Environment::url('/social-post/status?id=' . $model->getId())) ?>;
    var pollIntervalMs = 5000;
    var pollTimer = null;
    var inFlight = false;
    var stopped = false;
    var requestSeq = 0;
    var lastAppliedSeq = 0;
    var hasTriggeredReload = false;

    function statusBadgeHtml(dest) {
        if (dest.is_cancelled) {
            return '<span class="rs-badge rs-badge--muted">Cancelled</span>';
        }
        if (dest.status === 'published') {
            return '<span class="rs-badge rs-badge--success">Published</span>';
        }
        if (dest.status === 'failed') {
            return '<span class="rs-badge rs-badge--danger">Failed</span>';
        }
        if (dest.status === 'verifying') {
            return dest.error_message
                ? '<span class="rs-badge rs-badge--warning">Verification pending</span>'
                : '<span class="rs-badge rs-badge--info">Verifying with Google</span>';
        }
        if (dest.status === 'processing') {
            return '<span class="rs-badge rs-badge--info">Publishing</span>';
        }
        if (dest.status === 'queued' && dest.retry_count > 0) {
            var retryLabel = 'Retrying (attempt ' + Number(dest.retry_count) + ')';
            if (dest.next_retry_at) {
                retryLabel += ' at ' + String(dest.next_retry_at).replace(/[<>&"']/g, '');
            }
            return '<span class="rs-badge rs-badge--warning">' + retryLabel + '</span>';
        }
        return '<span class="rs-badge rs-badge--warning">Queued</span>';
    }

    function overallBadgeClass(status) {
        if (status === 'published') return 'rs-badge rs-badge--success';
        if (status === 'failed') return 'rs-badge rs-badge--danger';
        if (status === 'partially_published') return 'rs-badge rs-badge--warning';
        if (status === 'cancelled') return 'rs-badge rs-badge--muted';
        if (status === 'scheduled') return 'rs-badge rs-badge--primary';
        return 'rs-badge rs-badge--info';
    }

    function formatOverallStatus(status) {
        var text = (status || '').replace(/_/g, ' ');
        return text.charAt(0).toUpperCase() + text.slice(1);
    }

    function applyStatusUpdate(data, seq) {
        if (typeof seq === 'number') {
            if (seq < lastAppliedSeq) {
                return;
            }
            lastAppliedSeq = seq;
        }
        if (!data || !data.progress) {
            return;
        }

        var map = {
            'sp-count-total': data.progress.total,
            'sp-count-published': data.progress.published,
            'sp-count-processing': data.progress.processing,
            'sp-count-queued': data.progress.queued,
            'sp-count-failed': data.progress.failed
        };
        Object.keys(map).forEach(function(id) {
            var el = document.getElementById(id);
            if (el && typeof map[id] !== 'undefined') {
                el.textContent = String(map[id]);
            }
        });

        var overallEl = document.getElementById('sp-overall-status');
        if (overallEl && data.post_status) {
            overallEl.className = overallBadgeClass(data.post_status);
            overallEl.textContent = formatOverallStatus(data.post_status);
        }

        var activeBadge = document.getElementById('sp-active-badge');
        if (activeBadge) {
            activeBadge.style.display = data.has_active_jobs ? '' : 'none';
        }

        if (Array.isArray(data.destinations)) {
            data.destinations.forEach(function(dest) {
                var row = document.querySelector('tr[data-dest-id="' + dest.id + '"]');
                if (!row) return;

                var statusCell = row.querySelector('[data-dest-status]');
                if (statusCell) {
                    statusCell.innerHTML = statusBadgeHtml(dest);
                }

                var pubCell = row.querySelector('[data-dest-published-at]');
                if (pubCell) {
                    pubCell.textContent = dest.published_at || '-';
                }
            });
        }

        var allPublished = Array.isArray(data.destinations)
            && data.destinations.length > 0
            && data.destinations.length === Number(data.progress.total)
            && data.destinations.every(function(d) { return d.status === 'published'; });

        if (!data.has_active_jobs) {
            stopPolling();
            if (allPublished && !hasTriggeredReload) {
                hasTriggeredReload = true;
                window.location.reload();
            }
        }
    }

    function stopPolling() {
        stopped = true;
        if (pollTimer !== null) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function pollOnce() {
        if (stopped || inFlight || document.hidden) {
            return;
        }
        inFlight = true;
        var currentSeq = ++requestSeq;
        fetch(statusUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
        .then(function(res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(function(data) {
            applyStatusUpdate(data, currentSeq);
        })
        .catch(function() {
            // Silently ignore transient network errors and retry on next tick
        })
        .finally(function() {
            inFlight = false;
        });
    }

    function startPolling() {
        if (stopped || pollTimer !== null) {
            return;
        }
        pollTimer = setInterval(pollOnce, pollIntervalMs);
    }

    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            if (pollTimer !== null) {
                clearInterval(pollTimer);
                pollTimer = null;
            }
        } else if (!stopped) {
            pollOnce();
            startPolling();
        }
    });

    startPolling();
})();
</script>
