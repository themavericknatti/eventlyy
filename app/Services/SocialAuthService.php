<?php

namespace App\Services;

use Ace\Application;
use Ace\OAuth2Client;
use App\Models\User;
use RuntimeException;
use Throwable;

class SocialAuthService
{
    private const STATE_TTL = 600;
    private OAuth2Client $client;

    public function __construct()
    {
        $this->client = new OAuth2Client();
    }

    public function begin(string $provider, array $input): string
    {
        $config = $this->providerConfig($provider);
        $clientId = $this->environmentValue($config['client_id']);
        $this->environmentValue($config['client_secret']);
        $this->environmentValue('APP_URL');

        $state = bin2hex(random_bytes(32));
        $verifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
        $pending = Application::$app->session->get('social_auth_states');
        $pending = is_array($pending) ? $pending : [];
        foreach ($pending as $existingState => $existingData) {
            if (!is_array($existingData) || time() - (int)($existingData['created_at'] ?? 0) > self::STATE_TTL) {
                unset($pending[$existingState]);
            }
        }
        while (count($pending) >= 5) {
            array_shift($pending);
        }
        $pending[$state] = [
            'provider' => $provider,
            'verifier' => $verifier,
            'role' => in_array($input['role'] ?? '', ['user', 'event-organizer'], true)
                ? $input['role']
                : 'user',
            'created_at' => time()
        ];
        Application::$app->session->set('social_auth_states', $pending);

        $callbackUrl = $this->callbackUrl($provider);
        $parameters = [
            'client_id' => $clientId,
            'redirect_uri' => $callbackUrl,
            'response_type' => 'code',
            'scope' => implode(' ', $config['scopes']),
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256'
        ];

        return $this->client->authorizationUrl($config['authorization_endpoint'], $parameters);
    }

    public function complete(string $provider, string $state, string $code): array
    {
        $states = Application::$app->session->get('social_auth_states');
        $states = is_array($states) ? $states : [];
        $stateData = $state !== '' ? ($states[$state] ?? null) : null;
        if (is_array($stateData)) {
            unset($states[$state]);
            Application::$app->session->set('social_auth_states', $states);
        }

        if (!is_array($stateData)
            || ($stateData['provider'] ?? '') !== $provider
            || time() - (int)($stateData['created_at'] ?? 0) > self::STATE_TTL) {
            throw new RuntimeException('The social sign-in request expired or could not be verified.');
        }
        if ($code === '') {
            throw new RuntimeException('The identity provider did not return an authorization code.');
        }

        $config = $this->providerConfig($provider);
        $clientId = $this->environmentValue($config['client_id']);
        $clientSecret = $this->environmentValue($config['client_secret']);
        $tokenParameters = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->callbackUrl($provider),
            'client_id' => $clientId,
            'code_verifier' => $stateData['verifier']
        ];
        if ($provider === 'google') {
            $tokenParameters['client_secret'] = $clientSecret;
        }

        $tokens = $this->client->exchangeCode(
            $config['token_endpoint'],
            $tokenParameters,
            $provider === 'x' ? $clientId . ':' . $clientSecret : null
        );
        $accessToken = (string)($tokens['access_token'] ?? '');
        $profile = $this->client->getJson($config['profile_endpoint'], $accessToken);

        if ($provider === 'google') {
            return $this->completeGoogle($profile, $stateData);
        }

        return $this->completeX($profile, $stateData);
    }

    private function completeGoogle(array $profile, array $stateData): array
    {
        $providerId = is_string($profile['sub'] ?? null) ? trim($profile['sub']) : '';
        $email = is_string($profile['email'] ?? null) ? strtolower(trim($profile['email'])) : '';
        $emailVerified = in_array($profile['email_verified'] ?? false, [true, 1, '1', 'true'], true);
        if ($providerId === '' || strlen($providerId) > 180 || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$emailVerified) {
            throw new RuntimeException('Google did not provide a verified email address.');
        }

        $user = $this->findUserByIdentity('google', $providerId);
        if (!$user) {
            $user = $this->findUserByEmail($email);
            if ($user) {
                $this->insertIdentitySafely((int)$user->id, 'google', $providerId);
            } else {
                $name = is_string($profile['name'] ?? null) ? $profile['name'] : '';
                $userId = $this->createAccount($name, $email, $stateData['role'], true, 'google', $providerId);
                $user = User::findOne(['id' => $userId]);
            }
        }

        if (!$user) {
            throw new RuntimeException('The Eventlyy account could not be loaded.');
        }
        $this->markVerifiedEmail($user);
        return ['user' => $user];
    }

    private function completeX(array $profile, array $stateData): array
    {
        $profile = is_array($profile['data'] ?? null) ? $profile['data'] : [];
        $providerId = is_string($profile['id'] ?? null) ? trim($profile['id']) : '';
        $email = is_string($profile['confirmed_email'] ?? null) ? strtolower(trim($profile['confirmed_email'])) : '';
        if ($providerId === '' || strlen($providerId) > 180 || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('X did not provide an account identity and confirmed email. Ensure the users.email permission is enabled for the app.');
        }

        $user = $this->findUserByIdentity('x', $providerId);
        if (!$user) {
            $user = $this->findUserByEmail($email);
            if ($user) {
                $this->insertIdentitySafely((int)$user->id, 'x', $providerId);
            } else {
                $name = is_string($profile['name'] ?? null) ? $profile['name'] : '';
                $userId = $this->createAccount($name, $email, $stateData['role'], true, 'x', $providerId);
                $user = User::findOne(['id' => $userId]);
            }
        }

        if (!$user) {
            throw new RuntimeException('The Eventlyy account could not be loaded.');
        }
        $this->markVerifiedEmail($user);
        return ['user' => $user];
    }

    private function markVerifiedEmail(User $user): void
    {
        if (!$user->isVerified() && !$user->markEmailAsVerified()) {
            throw new RuntimeException('Unable to verify the existing account email.');
        }
    }

    private function createAccount(string $name, string $email, string $role, bool $verified, string $provider, string $providerId): int
    {
        $db = Application::$app->db->pdo;
        try {
            $db->beginTransaction();
            $userId = $this->insertSocialUser($name, $email, $role, $verified);
            $this->insertIdentity($userId, $provider, $providerId);
            $db->commit();
            return $userId;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $linkedUser = $this->findUserByIdentity($provider, $providerId);
            if ($linkedUser) {
                return (int)$linkedUser->id;
            }
            throw $e;
        }
    }

    private function insertSocialUser(string $name, string $email, string $role, bool $verified): int
    {
        $db = Application::$app->db->pdo;
        $name = trim($name);
        if (function_exists('mb_substr')) {
            $name = mb_substr($name, 0, 255, 'UTF-8');
        } else {
            $name = substr($name, 0, 255);
        }
        $password = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        $stmt = $db->prepare("
            INSERT INTO users (name, email, password, status, email_verified_at, created_at)
            VALUES (:name, :email, :password, 'active', :verified_at, NOW())
        ");
        $stmt->execute([
            'name' => $name !== '' ? $name : 'Eventlyy user',
            'email' => $email,
            'password' => $password,
            'verified_at' => $verified ? date('Y-m-d H:i:s') : null
        ]);
        $userId = (int)$db->lastInsertId();

        $roleSlug = $role === 'event-organizer' ? 'event-organizer' : 'user';
        $roleStmt = $db->prepare('SELECT id FROM roles WHERE slug = :slug LIMIT 1');
        $roleStmt->execute(['slug' => $roleSlug]);
        $roleId = $roleStmt->fetchColumn();
        if (!$roleId) {
            throw new RuntimeException('The default account role is not configured.');
        }
        $assign = $db->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
        $assign->execute(['user_id' => $userId, 'role_id' => $roleId]);

        return $userId;
    }

    private function insertIdentity(int $userId, string $provider, string $providerId): void
    {
        $stmt = Application::$app->db->pdo->prepare("
            INSERT INTO user_social_accounts (user_id, provider, provider_user_id, created_at)
            VALUES (:user_id, :provider, :provider_user_id, NOW())
        ");
        $stmt->execute([
            'user_id' => $userId,
            'provider' => $provider,
            'provider_user_id' => $providerId
        ]);
    }

    private function insertIdentitySafely(int $userId, string $provider, string $providerId): void
    {
        try {
            $this->insertIdentity($userId, $provider, $providerId);
        } catch (Throwable $e) {
            $linkedUser = $this->findUserByIdentity($provider, $providerId);
            if (!$linkedUser || (int)$linkedUser->id !== $userId) {
                throw $e;
            }
        }
    }

    private function findUserByIdentity(string $provider, string $providerId): ?User
    {
        $stmt = Application::$app->db->pdo->prepare("
            SELECT u.id
            FROM user_social_accounts sa
            INNER JOIN users u ON u.id = sa.user_id
            WHERE sa.provider = :provider AND sa.provider_user_id = :provider_user_id
            LIMIT 1
        ");
        $stmt->execute(['provider' => $provider, 'provider_user_id' => $providerId]);
        $userId = $stmt->fetchColumn();
        return $userId ? User::findOne(['id' => $userId]) : null;
    }

    private function findUserByEmail(string $email): ?User
    {
        $stmt = Application::$app->db->pdo->prepare('SELECT id FROM users WHERE LOWER(email) = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $userId = $stmt->fetchColumn();
        return $userId ? User::findOne(['id' => $userId]) : null;
    }

    private function providerConfig(string $provider): array
    {
        if ($provider === 'google') {
            return [
                'client_id' => 'GOOGLE_OAUTH_CLIENT_ID',
                'client_secret' => 'GOOGLE_OAUTH_CLIENT_SECRET',
                'authorization_endpoint' => 'https://accounts.google.com/o/oauth2/v2/auth',
                'token_endpoint' => 'https://oauth2.googleapis.com/token',
                'profile_endpoint' => 'https://openidconnect.googleapis.com/v1/userinfo',
                'scopes' => ['openid', 'email', 'profile']
            ];
        }
        if ($provider === 'x') {
            return [
                'client_id' => 'X_OAUTH_CLIENT_ID',
                'client_secret' => 'X_OAUTH_CLIENT_SECRET',
                'authorization_endpoint' => 'https://x.com/i/oauth2/authorize',
                'token_endpoint' => 'https://api.x.com/2/oauth2/token',
                'profile_endpoint' => 'https://api.x.com/2/users/me?user.fields=name,username,confirmed_email',
                'scopes' => ['users.read', 'users.email']
            ];
        }
        throw new RuntimeException('Unsupported social sign-in provider.');
    }

    private function callbackUrl(string $provider): string
    {
        $appUrl = rtrim($this->environmentValue('APP_URL'), '/');
        $parts = parse_url($appUrl);
        if (!is_array($parts)
            || !in_array($parts['scheme'] ?? '', ['https', 'http'], true)
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])) {
            throw new RuntimeException('APP_URL must be a canonical HTTP or HTTPS origin/path.');
        }
        return $appUrl . '/auth/social/' . $provider . '/callback';
    }

    private function environmentValue(string $key): string
    {
        $value = trim((string)($_ENV[$key] ?? ''));
        if ($value === '') {
            throw new RuntimeException('Missing OAuth configuration: ' . $key);
        }
        return $value;
    }
}
