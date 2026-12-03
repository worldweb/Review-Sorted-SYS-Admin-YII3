<?php

declare(strict_types=1);

namespace App\Web\User;

use App\Domain\Account\AccountRepositoryInterface;
use App\Domain\Setting\SettingRepositoryInterface;
use App\Domain\User\User;
use App\Domain\User\UserRepositoryInterface;
use App\Domain\User\UserSaveData;
use App\Security\Authorization\AccessDecisionManager;
use App\Security\TenantContextProviderInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Csrf\CsrfTokenInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * UserCreateWorkerAction.
 * Handles Team Member creation matching Yii 2 UserController::actionCreateWorker.
 */
final class UserCreateWorkerAction
{
    public function __construct(
        private UserRepositoryInterface $userRepo,
        private AccountRepositoryInterface $accountRepo,
        private TenantContextProviderInterface $tenantContextProvider,
        private AccessDecisionManager $accessDecision,
        private WebViewRenderer $viewRenderer,
        private ResponseFactoryInterface $responseFactory,
        private ?CsrfTokenInterface $csrfToken = null,
        private ?SettingRepositoryInterface $settingRepo = null,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $context = $this->tenantContextProvider->get();
        if ($context->isGuest()) {
            return $this->redirect(\App\Environment::url('/login'));
        }

        $currentUser = $this->userRepo->findById($context->getUserId(), $context);
        if ($currentUser === null || !$this->accessDecision->canCreateUserRole($context, User::ROLE_WORKER)) {
            $response = $this->responseFactory->createResponse(403);
            $response->getBody()->write('Forbidden: Only Account Administrators or Platform Administrators can create team members.');
            return $response;
        }

        $isUnrestricted = $context->isUnrestricted();
        $queryParams = $request->getQueryParams();
        $parsedBody = $request->getMethod() === 'POST' ? $request->getParsedBody() : null;
        $data = is_array($parsedBody) ? $parsedBody : [];

        $errors = [];
        $infoMessage = null;
        $accountsList = [];
        $account = null;
        $accountId = null;

        if ($isUnrestricted) {
            $accounts = $this->accountRepo->findAllActive(200, 0, $context);
            foreach ($accounts as $acc) {
                $accountsList[$acc->getId()] = $acc->getBusinessName() ?? "Account #{$acc->getId()}";
            }

            if ($request->getMethod() === 'POST' && array_key_exists('account_id', $data)) {
                $accountId = (int) $data['account_id'];
            } elseif (isset($queryParams['account_id'])) {
                $accountId = (int) $queryParams['account_id'];
            } else {
                $accountId = $context->getScopedAccountId();
            }

            if ($accountId !== null && $accountId > 0) {
                $candidate = $this->accountRepo->findById($accountId, $context);
                if ($candidate !== null && $candidate->isActive()) {
                    $account = $candidate;
                } else {
                    $errors['account_id'] = 'Selected account is invalid or inactive.';
                    $accountId = null;
                }
            } elseif ($request->getMethod() === 'POST') {
                $errors['account_id'] = 'Account cannot be blank.';
            }
        } else {
            // Strict tenant isolation: Account Administrators derive account_id solely from authenticated context
            $accountId = $context->getScopedAccountId() ?? ($context->getAccountId() ?? ($currentUser->getAccountId() ?? $currentUser->getOwnerId()));
            if ($accountId === null || $accountId <= 0) {
                $response = $this->responseFactory->createResponse(403);
                $response->getBody()->write('Forbidden: Account Administrator does not belong to a valid tenant account.');
                return $response;
            }
            $account = $this->accountRepo->findById($accountId, $context);
        }

        $totalUsers = $account !== null ? $this->userRepo->countByAccountId($account->getId(), $context) : 0;

        // Check account user limit (reproducing UserController lines 130-135)
        $limitReached = $account !== null && $account->getMaxUsers() <= $totalUsers;

        if ($limitReached) {
            $errors['limit'] = 'Account reached user limit (' . ($account?->getMaxUsers() ?? 0) . ' seats max). Please upgrade your plan to add more members.';
        }

        if ($request->getMethod() === 'POST' && !$limitReached && $account !== null && empty($errors['account_id'])) {
            $resolvedAccountId = $account->getId();

            // Force target role to ROLE_WORKER and bind to the validated account ID
            $workerPostData = $data;
            $workerPostData['account_id'] = $resolvedAccountId;
            $workerPostData['newRole'] = User::ROLE_WORKER;
            $saveData = UserSaveData::fromArray($workerPostData, User::ROLE_WORKER, $resolvedAccountId);

            // Validation rules
            if ($saveData->name === '') {
                $errors['name'] = 'Name cannot be blank.';
            }
            if ($saveData->email === '') {
                $errors['email'] = 'Email cannot be blank.';
            } elseif (!filter_var($saveData->email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Email is not a valid email address.';
            } elseif ($this->userRepo->findByEmail($saveData->email, $context) !== null) {
                $errors['email'] = 'Email already registered.';
            }
            $minPasswordLen = $this->settingRepo?->getInt('security_password_min_length', 6) ?? 6;
            if ($saveData->password === null || strlen($saveData->password) < $minPasswordLen) {
                $errors['password'] = sprintf('Password should contain at least %d characters.', $minPasswordLen);
            }
            if ($saveData->password !== $saveData->passwordConfirm) {
                $errors['password_conf'] = 'Passwords don\'t match.';
            }

            if (empty($errors)) {
                try {
                    $newUserId = $this->userRepo->createUser($saveData);
                    if ($newUserId > 0) {
                        return $this->redirect(\App\Environment::url('/user/view?id=' . $newUserId));
                    }
                    $errors['general'] = 'Failed to create team member.';
                } catch (\Throwable $e) {
                    $errors['general'] = 'Failed to create team member: ' . $e->getMessage();
                }
            }
        }

        $remainingSeats = $account !== null ? max(0, $account->getMaxUsers() - $totalUsers) : 0;

        return $this->viewRenderer
            ->render(__DIR__ . '/views/create', [
                'title' => 'Create Account User',
                'formType' => '_form_worker',
                'currentUser' => $currentUser,
                'isUnrestricted' => $isUnrestricted,
                'accountsList' => $accountsList,
                'selectedAccountId' => $account?->getId() ?? $accountId,
                'data' => $data,
                'errors' => $errors,
                'infoMessage' => $infoMessage,
                'role' => User::ROLE_WORKER,
                'limitReached' => $limitReached,
                'account' => $account,
                'totalUsers' => $totalUsers,
                'remainingSeats' => $remainingSeats,
                'maxUsers' => $account?->getMaxUsers() ?? 0,
                'csrfToken' => $this->csrfToken?->getValue(),
            ]);
    }

    private function redirect(string $url): ResponseInterface
    {
        return $this->responseFactory
            ->createResponse(302)
            ->withHeader('Location', $url);
    }
}
