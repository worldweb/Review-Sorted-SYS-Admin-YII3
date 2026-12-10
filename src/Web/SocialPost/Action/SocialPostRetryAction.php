<?php

declare(strict_types=1);

namespace App\Web\SocialPost\Action;

use App\Domain\SocialPost\Resolver\GooglePlatformResolver;
use App\Domain\SocialPost\SocialPostDestination;
use App\Domain\SocialPost\SocialPostRepositoryInterface;
use App\Security\TenantContextProviderInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;

final class SocialPostRetryAction
{
    public function __construct(
        private SocialPostRepositoryInterface $postRepo,
        private TenantContextProviderInterface $tenantContextProvider,
        private SessionInterface $session,
        private ResponseFactoryInterface $responseFactory,
        private ?GooglePlatformResolver $googleResolver = null,
        private ?LoggerInterface $logger = null,
        private ?CsrfTokenInterface $csrfToken = null,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $context = $this->tenantContextProvider->get();
        if ($context->isGuest()) {
            return $this->redirect(\App\Environment::url('/login'));
        }

        $flash = new Flash($this->session);
        $parsedBody = (array) ($request->getParsedBody() ?? []);
        $queryParams = $request->getQueryParams();

        // 1. CSRF Validation on POST requests
        if ($request->getMethod() === 'POST' && $this->csrfToken !== null) {
            $token = (string) ($parsedBody['_csrf'] ?? '');
            if (!$this->csrfToken->validate($token)) {
                $flash->set('error', 'Invalid or expired CSRF token. Please refresh and try again.');
                $targetId = (int) ($parsedBody['id'] ?? $queryParams['id'] ?? 0);
                return $this->redirect($targetId > 0
                    ? \App\Environment::url('/social-post/view?id=' . $targetId)
                    : \App\Environment::url('/social-post'));
            }
        }

        $destinationId = (int) ($parsedBody['destination_id'] ?? $queryParams['destination_id'] ?? 0);
        $postId = (int) ($parsedBody['id'] ?? $queryParams['id'] ?? 0);
        $confirmRemoteAbsent = (string) ($parsedBody['confirm_remote_absent'] ?? '0');
        $clientIp = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? 'unknown');

        // 2. Destination-Specific Retry Workflow
        if ($destinationId > 0) {
            $destination = $this->postRepo->findDestinationById($destinationId, $context);
            if ($destination === null) {
                $this->logger?->error('[SocialPostAudit] Ambiguous delivery override rejected/failed', [
                    'outcome' => 'REJECTED_OR_FAILED',
                    'reason' => 'destination_not_found_or_unauthorized',
                    'destination_id' => $destinationId,
                    'operator_id' => $context->getUserId(),
                    'client_ip' => $clientIp,
                    'timestamp' => date('Y-m-d H:i:s'),
                ]);
                $flash->set('error', 'Social post destination not found or access denied.');
                return $this->redirect(\App\Environment::url('/social-post'));
            }

            $redirectPostId = $destination->getSocialPostId() > 0 ? $destination->getSocialPostId() : $postId;
            $redirectUrl = \App\Environment::url('/social-post/view?id=' . $redirectPostId);

            if ($destination->isVerifying()) {
                if ($destination->getPlatform() === SocialPostDestination::PLATFORM_GOOGLE && $this->googleResolver !== null) {
                    $existingRemoteId = $this->googleResolver->extractRecoverableRemoteId($destination);
                    if ($existingRemoteId === '') {
                        $flash->set('error', 'Destination is missing a recoverable Google Remote ID.');
                        return $this->redirect($redirectUrl);
                    }

                    $lockTime = date('Y-m-d H:i:s');
                    if (!$this->postRepo->claimVerifyingDestination($destinationId, $lockTime)) {
                        $flash->set('info', 'Automatic verification is currently in progress for this destination. Please check again shortly.');
                        return $this->redirect($redirectUrl);
                    }

                    $result = $this->googleResolver->reconcileRemotePost($destination, $existingRemoteId);
                    if ($result->isSuccess()) {
                        $this->postRepo->markDestinationPublished($destinationId, $existingRemoteId, $lockTime);
                        $flash->set('success', 'Google Business Profile confirmed the post is LIVE. Destination marked as Published.');
                    } elseif ($result->isPendingVerification()) {
                        $nextAttempts = $destination->getVerificationAttempts() + 1;
                        $delaySeconds = max(60, $result->getRetryAfterSeconds() ?? 60);
                        $this->postRepo->rescheduleToVerifying(
                            $destinationId,
                            $existingRemoteId,
                            $nextAttempts,
                            $delaySeconds,
                            $lockTime,
                            $result->isVerifiedWithResponse(),
                            $result->isVerifiedWithResponse() ? null : $result->getErrorMessage(),
                        );
                        $flash->set('info', $result->getErrorMessage() ?? 'Google is still processing the post. Scheduled for automatic verification.');
                    } else {
                        $this->postRepo->markDestinationFailed(
                            $destinationId,
                            $result->getErrorMessage() ?? 'Google status verification failed.',
                            $lockTime,
                            isAmbiguous: $result->isAmbiguous(),
                            remotePostId: $existingRemoteId
                        );
                        $flash->set('error', $result->getErrorMessage() ?? 'Google status verification did not confirm publication.');
                    }

                    return $this->redirect($redirectUrl);
                }

                $flash->set('info', 'Destination is currently verifying.');
                return $this->redirect($redirectUrl);
            }

            if (!$destination->isFailed()) {
                $flash->set('error', 'Destination is not in a failed state.');
                return $this->redirect($redirectUrl);
            }

            // Smart Google status reconciliation when a remote resource ID is already known
            if ($destination->getPlatform() === SocialPostDestination::PLATFORM_GOOGLE && $this->googleResolver !== null) {
                $existingRemoteId = $this->googleResolver->extractRecoverableRemoteId($destination);
                if ($existingRemoteId !== '') {
                    $result = $this->googleResolver->reconcileRemotePost($destination, $existingRemoteId);
                    $this->postRepo->applyReconciliationResult($destinationId, $result, $context);

                    $this->logger?->info('[SocialPostAudit] Google destination status verified', [
                        'destination_id' => $destinationId,
                        'social_post_id' => $redirectPostId,
                        'remote_post_id' => $existingRemoteId,
                        'outcome' => $result->getOutcome()->value,
                        'operator_id' => $context->getUserId(),
                        'client_ip' => $clientIp,
                    ]);

                    if ($result->isSuccess()) {
                        $flash->set('success', 'Google Business Profile confirmed the post is LIVE. Destination marked as Published.');
                    } elseif ($result->isRetryable()) {
                        $flash->set('info', $result->getErrorMessage() ?? 'Google is still processing the post. Scheduled for automatic verification in 5 minutes.');
                    } else {
                        $flash->set('error', $result->getErrorMessage() ?? 'Google status verification did not confirm publication.');
                    }

                    return $this->redirect($redirectUrl);
                }
            }

            $isAmbiguous = str_starts_with($destination->getErrorMessage() ?? '', 'Ambiguous delivery:');

            if ($isAmbiguous) {
                // Check 15-minute operational settling cooldown
                $elapsed = time() - $destination->getUpdatedAt();
                if ($elapsed < 900) {
                    $remainingMinutes = (int) ceil((900 - $elapsed) / 60);
                    $this->logger?->error('[SocialPostAudit] Ambiguous delivery override rejected/failed', [
                        'outcome' => 'REJECTED_OR_FAILED',
                        'reason' => 'cooldown_active',
                        'destination_id' => $destinationId,
                        'remaining_seconds' => 900 - $elapsed,
                        'operator_id' => $context->getUserId(),
                        'client_ip' => $clientIp,
                        'timestamp' => date('Y-m-d H:i:s'),
                    ]);
                    $flash->set('error', sprintf(
                        'Cooldown active: You must wait %d more minute(s) to allow remote platform queues to settle before overriding this ambiguous delivery.',
                        $remainingMinutes
                    ));
                    return $this->redirect($redirectUrl);
                }

                // Check explicit operator confirmation
                if ($confirmRemoteAbsent !== '1') {
                    $this->logger?->error('[SocialPostAudit] Ambiguous delivery override rejected/failed', [
                        'outcome' => 'REJECTED_OR_FAILED',
                        'reason' => 'confirmation_missing',
                        'destination_id' => $destinationId,
                        'operator_id' => $context->getUserId(),
                        'client_ip' => $clientIp,
                        'timestamp' => date('Y-m-d H:i:s'),
                    ]);
                    $flash->set('error', 'Confirmation required: You must explicitly verify your social channel and confirm the post is absent before overriding an ambiguous delivery.');
                    return $this->redirect($redirectUrl);
                }

                // Capture pre-override state for operational audit logging
                $originalError = $destination->getErrorMessage();
                $originalLockedAt = $destination->getLockedAt();
                $platform = $destination->getPlatform();

                // Execute fenced ambiguous override retry
                $success = $this->postRepo->retryDestination($destinationId, $context, isAmbiguousOverride: true);

                if ($success) {
                    $this->logger?->warning('[SocialPostAudit] Ambiguous delivery override succeeded', [
                        'outcome' => 'SUCCESS',
                        'destination_id' => $destinationId,
                        'social_post_id' => $redirectPostId,
                        'platform' => $platform,
                        'original_error' => $originalError,
                        'original_locked_at' => $originalLockedAt,
                        'operator_id' => $context->getUserId(),
                        'operator_account_id' => $context->getAccountId(),
                        'client_ip' => $clientIp,
                        'timestamp' => date('Y-m-d H:i:s'),
                    ]);
                    $flash->set('success', 'Ambiguous delivery verified and re-queued for delivery.');
                } else {
                    $this->logger?->error('[SocialPostAudit] Ambiguous delivery override rejected/failed', [
                        'outcome' => 'REJECTED_OR_FAILED',
                        'reason' => 'concurrency_fencing_failed_or_cooldown_invalid',
                        'destination_id' => $destinationId,
                        'operator_id' => $context->getUserId(),
                        'client_ip' => $clientIp,
                        'timestamp' => date('Y-m-d H:i:s'),
                    ]);
                    $flash->set('error', 'Unable to override destination. It may have been modified concurrently or the cooldown requirement was not met.');
                }

                return $this->redirect($redirectUrl);
            }

            // Standard (unambiguous) single destination retry
            $success = $this->postRepo->retryDestination($destinationId, $context, isAmbiguousOverride: false);
            if ($success) {
                $flash->set('info', 'Retry accepted. Waiting for the publishing worker.');
            } else {
                $flash->set('error', 'Unable to retry destination. It may not be eligible or was modified concurrently.');
            }

            return $this->redirect($redirectUrl);
        }

        // 3. Post-Level Retry Workflow (Strictly retries non-ambiguous destinations)
        if ($postId > 0) {
            $this->postRepo->retryPost($postId, $context);
            $flash->set('success', 'Eligible failed destinations re-queued for delivery retry. Any ambiguous deliveries remain quarantined.');
            return $this->redirect(\App\Environment::url('/social-post/view?id=' . $postId));
        }

        $flash->set('error', 'Invalid retry request.');
        return $this->redirect(\App\Environment::url('/social-post'));
    }

    private function redirect(string $url): ResponseInterface
    {
        return $this->responseFactory->createResponse(302)->withHeader('Location', $url);
    }
}
