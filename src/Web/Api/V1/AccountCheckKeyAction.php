<?php

declare(strict_types=1);

namespace App\Web\Api\V1;

use App\Domain\Account\AccountRepositoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Legacy-compatible endpoint: POST /v1/account/check-key
 */
final class AccountCheckKeyAction
{
    public function __construct(
        private AccountRepositoryInterface $accountRepo,
        private ResponseFactoryInterface $responseFactory,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $parsedBody = $request->getParsedBody();
        if (!is_array($parsedBody) || empty($parsedBody)) {
            $raw = (string) $request->getBody();
            $decoded = json_decode($raw, true);
            $parsedBody = is_array($decoded) ? $decoded : [];
        }

        $activationKey = trim((string) ($parsedBody['activation_key'] ?? ''));
        if ($activationKey === '') {
            return $this->json(['error' => 'activation_key missing', 'success' => false]);
        }

        $account = $this->accountRepo->findByActivationKey($activationKey);
        if ($account === null) {
            return $this->json(['error' => 'account not found', 'success' => false]);
        }

        if ($account->getStatus() !== 1) {
            return $this->json(['error' => 'account inactive', 'success' => false]);
        }

        return $this->json(['account' => ['active' => 'active']]);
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
