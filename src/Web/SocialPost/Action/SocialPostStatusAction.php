<?php

declare(strict_types=1);

namespace App\Web\SocialPost\Action;

use App\Domain\SocialPost\SocialPostDestination;
use App\Domain\SocialPost\SocialPostRepositoryInterface;
use App\Security\TenantContextProviderInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class SocialPostStatusAction
{
    public function __construct(
        private SocialPostRepositoryInterface $postRepo,
        private TenantContextProviderInterface $tenantContextProvider,
        private ResponseFactoryInterface $responseFactory,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $context = $this->tenantContextProvider->get();
        if ($context->isGuest()) {
            return $this->jsonResponse(['error' => 'Unauthorized'], 401);
        }

        $id = (int) ($request->getQueryParams()['id'] ?? $request->getAttribute('id') ?? 0);
        if ($id <= 0) {
            return $this->jsonResponse(['error' => 'Invalid post ID'], 400);
        }

        $post = $this->postRepo->findById($id, $context);
        if ($post === null) {
            return $this->jsonResponse(['error' => 'Post not found'], 404);
        }

        $progress = $post->getPublishingProgress();
        $derivedStatus = $post->getDerivedStatus();
        $isFutureScheduled = $derivedStatus === 'scheduled';
        $hasActiveJobs = !$isFutureScheduled && ($progress['queued'] > 0 || $progress['processing'] > 0 || ($progress['verifying'] ?? 0) > 0);

        $destinations = [];
        foreach ($post->getDestinations() as $dest) {
            $isRetryWaiting = $dest->getStatus() === SocialPostDestination::STATUS_QUEUED && $dest->getRetryCount() > 0;
            $destinations[] = [
                'id' => $dest->getId(),
                'platform' => $dest->getPlatform(),
                'status' => $dest->getStatus(),
                'retry_count' => $dest->getRetryCount(),
                'next_retry_at' => $isRetryWaiting ? $dest->getScheduledAt() : null,
                'is_cancelled' => $dest->getErrorMessage() === 'Cancelled by user' || $post->isCancelled(),
                'published_at' => $dest->getPublishedAt(),
                'error_message' => $this->sanitizeErrorMessage($dest),
            ];
        }

        return $this->jsonResponse([
            'id' => $post->getId(),
            'post_status' => $derivedStatus,
            'progress' => $progress,
            'has_active_jobs' => $hasActiveJobs,
            'destinations' => $destinations,
        ], 200);
    }

    private function sanitizeErrorMessage(SocialPostDestination $dest): ?string
    {
        $msg = $dest->getErrorMessage();
        if ($msg === null || trim($msg) === '') {
            return null;
        }
        return mb_substr(trim($msg), 0, 500);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function jsonResponse(array $payload, int $status): ResponseInterface
    {
        $response = $this->responseFactory->createResponse($status);
        $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        return $response
            ->withHeader('Content-Type', 'application/json; charset=UTF-8')
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
