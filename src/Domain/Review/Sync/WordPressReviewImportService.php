<?php

declare(strict_types=1);

namespace App\Domain\Review\Sync;

use App\Domain\Account\Account;
use App\Domain\Review\Review;
use App\Domain\Review\ReviewRepositoryInterface;
use App\Domain\SocialConnection\SocialConnectionRepositoryInterface;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * WordPressReviewImportService.
 *
 * Imports reviews pushed from the Reviews Sorted WordPress Plugin,
 * preserving legacy Yii2 payload mapping and scoped (service_config_id + obj_id) deduplication.
 */
final class WordPressReviewImportService
{
    private LoggerInterface $logger;

    public function __construct(
        private ReviewRepositoryInterface $reviewRepo,
        private SocialConnectionRepositoryInterface $connectionRepo,
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * @param array<int, array<string, mixed>> $reviews
     * @return array{inserted: int, updated: int, unchanged: int, failed: int}
     */
    public function importReviews(array $reviews, string $site, Account $account): array
    {
        $normalizedSite = rtrim(trim($site), '/');
        if ($normalizedSite === '') {
            throw new InvalidArgumentException('site not found');
        }

        $serviceId = $this->connectionRepo->findPluginServiceId();
        if ($serviceId === null) {
            $this->logger->error('[WordPressReviewImport] Plugin service (class = "plugin") not found in service table.');
            throw new RuntimeException('plugin service not created');
        }

        $serviceConfig = $this->connectionRepo->findOrCreatePluginSiteConfig(
            $account->getId(),
            $serviceId,
            $normalizedSite
        );
        if ($serviceConfig === null) {
            $this->logger->error(sprintf(
                '[WordPressReviewImport] Failed to resolve or create ServiceConfig for Account #%d and site "%s".',
                $account->getId(),
                $normalizedSite
            ));
            throw new RuntimeException('Failed to initialize plugin site configuration.');
        }

        $serviceConfigId = $serviceConfig->getId();
        $stats = [
            'inserted' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'failed' => 0,
        ];

        foreach ($reviews as $index => $reviewData) {
            if (!is_array($reviewData)) {
                throw new InvalidArgumentException(sprintf('Invalid review payload at index %d.', $index));
            }

            $objId = trim((string) ($reviewData['id'] ?? ''));
            if ($objId === '') {
                throw new InvalidArgumentException(sprintf('Review id is missing at index %d.', $index));
            }

            $author = trim((string) ($reviewData['author'] ?? ''));
            if ($author === '') {
                $author = 'Customer';
            }

            $mapped = [
                'account_id' => $account->getId(),
                'service_config_id' => $serviceConfigId,
                'obj_id' => $objId,
                'customer_id' => $author,
                'customer_name' => $author,
                'customer_email' => isset($reviewData['email']) ? (string) $reviewData['email'] : null,
                'customer_phone' => isset($reviewData['phone']) ? (string) $reviewData['phone'] : null,
                'customer_state' => isset($reviewData['state']) ? (string) $reviewData['state'] : null,
                'review_text' => (string) ($reviewData['content'] ?? ''),
                'review_rate' => isset($reviewData['rating']) && $reviewData['rating'] !== '' ? (float) $reviewData['rating'] : null,
                'review_date' => !empty($reviewData['date']) ? (string) $reviewData['date'] : date('Y-m-d H:i:s'),
                'review_recommend' => isset($reviewData['recommend']) ? (string) $reviewData['recommend'] : null,
                'review_service' => isset($reviewData['service']) && trim((string) $reviewData['service']) !== ''
                    ? (string) $reviewData['service']
                    : 'Plugin',
                'type' => Review::TYPE_REVIEW,
            ];

            $res = $this->reviewRepo->upsertReview($mapped, $serviceConfigId);
            $action = $res['action'] ?? 'failed';

            if ($action === 'inserted') {
                $stats['inserted']++;
            } elseif ($action === 'updated') {
                $stats['updated']++;
            } elseif ($action === 'unchanged') {
                $stats['unchanged']++;
            } else {
                $stats['failed']++;
                throw new RuntimeException(sprintf('Failed to persist review "%s".', $objId));
            }
        }

        $this->logger->info(sprintf(
            '[WordPressReviewImport] Account #%d site "%s" (ServiceConfig #%d): %d inserted, %d updated, %d unchanged.',
            $account->getId(),
            $normalizedSite,
            $serviceConfigId,
            $stats['inserted'],
            $stats['updated'],
            $stats['unchanged']
        ));

        return $stats;
    }
}
