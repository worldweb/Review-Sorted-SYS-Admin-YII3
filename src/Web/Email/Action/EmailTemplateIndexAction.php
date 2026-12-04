<?php

declare(strict_types=1);

namespace App\Web\Email\Action;

use App\Domain\Account\AccountRepositoryInterface;
use App\Domain\Email\EmailRepositoryInterface;
use App\Domain\User\UserRepositoryInterface;
use App\Security\TenantContextProviderInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Session\Flash\Flash;
use Yiisoft\Session\SessionInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * EmailTemplateIndexAction.
 * Lists available system and custom email templates for the tenant account.
 * Replicates frontend\controllers\EmailController::actionIndex in Yii 3.
 */
final class EmailTemplateIndexAction
{
    public function __construct(
        private EmailRepositoryInterface $emailRepo,
        private AccountRepositoryInterface $accountRepo,
        private UserRepositoryInterface $userRepo,
        private TenantContextProviderInterface $tenantContextProvider,
        private SessionInterface $session,
        private WebViewRenderer $viewRenderer,
        private ResponseFactoryInterface $responseFactory,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $context = $this->tenantContextProvider->get();
        if ($context->isGuest()) {
            return $this->redirect(\App\Environment::url('/login'));
        }

        $currentUser = $this->userRepo->findById($context->getUserId(), $context);
        if ($currentUser === null) {
            return $this->redirect(\App\Environment::url('/login'));
        }

        // Workers are forbidden from accessing email management
        if (!$currentUser->isAdmin() && !$currentUser->isAccountAdmin()) {
            $response = $this->responseFactory->createResponse(403);
            $response->getBody()->write('Forbidden: You are not authorized to manage email templates.');
            return $response;
        }

        $flash = new Flash($this->session);
        $queryParams = $request->getQueryParams();

        $accountId = $context->getScopedAccountId();
        if (!$context->isUnrestricted()) {
            $accountId ??= ($context->getAccountId() ?? $currentUser->getAccountId());
        } elseif (isset($queryParams['account_id']) && (int) $queryParams['account_id'] > 0) {
            $accountId = (int) $queryParams['account_id'];
        }

        $search = trim((string) ($queryParams['q'] ?? ''));
        $page = max(1, (int) ($queryParams['page'] ?? 1));
        $pageSize = 20;

        $templateRows = $this->emailRepo->findTemplatesPaginated($context, $accountId, $search, $page, $pageSize);
        $totalItems = $this->emailRepo->countTemplates($context, $accountId, $search);
        $totalPages = max(1, (int) ceil($totalItems / $pageSize));

        return $this->viewRenderer
            ->withViewPath('@src/Web/Email/views')
            ->render('template/index', [
                'templateRows' => $templateRows,
                'search' => $search,
                'page' => $page,
                'pageSize' => $pageSize,
                'totalItems' => $totalItems,
                'totalPages' => $totalPages,
                'isUnrestrictedAdmin' => $context->isUnrestricted(),
                'accountId' => $accountId,
                'currentUser' => $currentUser,
                'context' => $context,
                'flash' => $flash,
            ]);
    }

    private function redirect(string $url): ResponseInterface
    {
        return $this->responseFactory
            ->createResponse(302)
            ->withHeader('Location', $url);
    }
}
