<?php

declare(strict_types=1);

namespace App\Web\Api\V1;

use App\Domain\Account\AccountRepositoryInterface;
use App\Domain\Review\Sync\WordPressReviewImportService;
use InvalidArgumentException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

/**
 * Legacy-compatible endpoint: POST /v1/review/import
 */
final class ReviewImportAction
{
    private LoggerInterface $logger;

    public function __construct(
        private AccountRepositoryInterface $accountRepo,
        private WordPressReviewImportService $importService,
        private ResponseFactoryInterface $responseFactory,
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $authKey = trim($request->getHeaderLine('Authorization'));
        if ($authKey === '') {
            return $this->json(['error' => 'Unauthorized', 'success' => false, 'code' => 401], 401);
        }

        $account = $this->accountRepo->findByActivationKey($authKey);
        if ($account === null || $account->getStatus() !== 1) {
            return $this->json(['error' => 'Unauthorized', 'success' => false, 'code' => 401], 401);
        }

        $rawBody = (string) $request->getBody();
        $params = json_decode($rawBody, true);
        if (!is_array($params)) {
            $parsed = $request->getParsedBody();
            $params = is_array($parsed) ? $parsed : null;
        }

        if (!is_array($params)) {
            return $this->json(['error' => 'Invalid JSON payload', 'success' => false, 'code' => 400], 400);
        }

        if (!isset($params['reviews']) || !is_array($params['reviews'])) {
            return $this->json(['error' => 'reviews field not found or not array', 'success' => false, 'code' => 400], 400);
        }

        $site = trim((string) ($params['site'] ?? ''));
        if ($site === '') {
            return $this->json(['error' => 'site not found', 'success' => false, 'code' => 400], 400);
        }

        try {
            $this->importService->importReviews($params['reviews'], $site, $account);

            return $this->json([
                'result' => 'All reviews imported successfully',
                'success' => true,
                'code' => 200,
            ]);
        } catch (InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage(), 'success' => false, 'code' => 400], 400);
        } catch (Throwable $e) {
            $this->logger->error(sprintf(
                '[WordPressReviewImport] Import failed for Account #%d: %s',
                $account->getId(),
                $e->getMessage()
            ));

            return $this->json(['error' => 'Failed to import reviews.', 'success' => false, 'code' => 500], 500);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function json(array $payload, int $status = 200): ResponseInterface
    {
        $response = $this->responseFactory->createResponse($status)
            ->withHeader('Content-Type', 'application/json');
        $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_SLASHES));

        return $response;
    }
}
