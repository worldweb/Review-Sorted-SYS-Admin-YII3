<?php

declare(strict_types=1);

use App\Domain\SocialConnection\Api;
use Yiisoft\Html\Html;

/**
 * @var array<string, ?string> $settings
 * @var array<int, Api> $facebookApis
 * @var array<int, Api> $googleApis
 */
$appName = $settings['branding_app_name'] ?? $settings['general.platform_name'] ?? 'Reviews Sorted';
$supportEmail = $settings['branding_support_email'] ?? $settings['general.support_email'] ?? 'support@sortedreviews.com';
$fromEmail = $settings['email_system_from_email'] ?? 'leaveareview@reviewssorted.com';

$facebookApis = $facebookApis ?? [];
$googleApis = $googleApis ?? [];

$selectedFacebookApiId = trim((string) ($settings[Api::SETTING_DEFAULT_FACEBOOK_API_ID] ?? ''));
$selectedGoogleApiId = trim((string) ($settings[Api::SETTING_DEFAULT_GOOGLE_API_ID] ?? ''));

$facebookIds = array_map(static fn (Api $a): string => (string) $a->getId(), $facebookApis);
$googleIds = array_map(static fn (Api $a): string => (string) $a->getId(), $googleApis);

$isFacebookStale = $selectedFacebookApiId !== '' && !in_array($selectedFacebookApiId, $facebookIds, true);
$isGoogleStale = $selectedGoogleApiId !== '' && !in_array($selectedGoogleApiId, $googleIds, true);
?>

<div class="rs-form-group rs-mb-4">
    <label for="branding_app_name" class="rs-label">Platform Application Name *</label>
    <input type="text" class="rs-input" id="branding_app_name" name="settings[branding_app_name]" value="<?= Html::encode($appName) ?>" required maxlength="64">
    <div class="rs-text-sm rs-text-muted rs-mt-1">Display branding name shown across platform headers, emails, and customer-facing interfaces.</div>
</div>

<div class="rs-form-group rs-mb-4">
    <label for="branding_support_email" class="rs-label">System Support Email *</label>
    <input type="email" class="rs-input" id="branding_support_email" name="settings[branding_support_email]" value="<?= Html::encode($supportEmail) ?>" required>
    <div class="rs-text-sm rs-text-muted rs-mt-1">Primary email address displayed for user help and customer inquiries.</div>
</div>

<div class="rs-form-group rs-mb-4">
    <label for="email_system_from_email" class="rs-label">System From Email *</label>
    <input type="email" class="rs-input" id="email_system_from_email" name="settings[email_system_from_email]" value="<?= Html::encode($fromEmail) ?>" required>
    <div class="rs-text-sm rs-text-muted rs-mt-1">Default sender address used for automated transactional emails and notifications.</div>
</div>

<div class="rs-mt-6 rs-pt-6 rs-border-top" style="border-top: 1px solid var(--rs-border, #E2E8F0); margin-top: 24px; padding-top: 24px;">
    <h4 class="rs-m-0 rs-mb-1" style="font-size: 1rem; font-weight: 700; color: var(--rs-text-main, #0F172A);">Default OAuth Applications</h4>
    <p class="rs-text-sm rs-text-muted rs-mb-4" style="margin-top: 4px;">
        Choose which configured Facebook App and Google Project are used for new OAuth connections. Existing connected pages and locations continue using their original application.
    </p>

    <div class="rs-form-group rs-mb-4">
        <label for="social_default_facebook_api_id" class="rs-label">Default Facebook Application</label>
        <?php if (!empty($facebookApis)): ?>
            <?php if ($isFacebookStale): ?>
                <div class="rs-alert rs-alert--warning rs-mb-2" role="alert" style="padding: 8px 12px; font-size: 0.85rem;">
                    The previously selected Facebook Application (ID: <?= Html::encode($selectedFacebookApiId) ?>) is no longer available. Please select a valid default application below.
                </div>
            <?php endif; ?>
            <select class="rs-input rs-select" id="social_default_facebook_api_id" name="settings[<?= Api::SETTING_DEFAULT_FACEBOOK_API_ID ?>]">
                <option value="">-- Select Default Facebook App (Fallback) --</option>
                <?php foreach ($facebookApis as $fbApp): ?>
                    <?php $fbIdStr = (string) $fbApp->getId(); ?>
                    <option value="<?= Html::encode($fbIdStr) ?>" <?= ($selectedFacebookApiId === $fbIdStr) ? 'selected' : '' ?>>
                        <?= Html::encode($fbApp->getLabel()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="rs-text-sm rs-text-muted rs-mt-1">
                Used when initiating new Facebook Page &amp; Instagram OAuth connections.
                <a href="<?= \App\Environment::url('/settings/facebook-api') ?>" style="color: var(--rs-primary);">Manage Facebook Apps</a>
            </div>
        <?php else: ?>
            <div class="rs-alert rs-alert--info" style="padding: 10px 14px; font-size: 0.875rem;">
                No Facebook Applications configured yet.
                <a href="<?= \App\Environment::url('/settings/facebook-api/create') ?>" style="font-weight: 600; color: var(--rs-primary); margin-left: 6px;">Add Facebook App</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="rs-form-group rs-mb-4">
        <label for="social_default_google_api_id" class="rs-label">Default Google Application</label>
        <?php if (!empty($googleApis)): ?>
            <?php if ($isGoogleStale): ?>
                <div class="rs-alert rs-alert--warning rs-mb-2" role="alert" style="padding: 8px 12px; font-size: 0.85rem;">
                    The previously selected Google Application (ID: <?= Html::encode($selectedGoogleApiId) ?>) is no longer available. Please select a valid default application below.
                </div>
            <?php endif; ?>
            <select class="rs-input rs-select" id="social_default_google_api_id" name="settings[<?= Api::SETTING_DEFAULT_GOOGLE_API_ID ?>]">
                <option value="">-- Select Default Google App (Fallback) --</option>
                <?php foreach ($googleApis as $gApp): ?>
                    <?php $gIdStr = (string) $gApp->getId(); ?>
                    <option value="<?= Html::encode($gIdStr) ?>" <?= ($selectedGoogleApiId === $gIdStr) ? 'selected' : '' ?>>
                        <?= Html::encode($gApp->getLabel()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="rs-text-sm rs-text-muted rs-mt-1">
                Used when initiating new Google Business Profile OAuth connections.
                <a href="<?= \App\Environment::url('/settings/google-api') ?>" style="color: var(--rs-primary);">Manage Google Projects</a>
            </div>
        <?php else: ?>
            <div class="rs-alert rs-alert--info" style="padding: 10px 14px; font-size: 0.875rem;">
                No Google Applications configured yet.
                <a href="<?= \App\Environment::url('/settings/google-api/create') ?>" style="font-weight: 600; color: var(--rs-primary); margin-left: 6px;">Add Google Project</a>
            </div>
        <?php endif; ?>
    </div>
</div>
