<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/UserService.php';
require_once __DIR__ . '/../middleware/AppLogger.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthService
{
    const TOKEN_TTL_SECONDS = 7200;
    const TOKEN_ISSUER = 'tripmate';
    const TOKEN_AUDIENCE = 'tripmate-api';

    private $userService;
    private $logger;

    public function __construct()
    {
        $this->userService = new UserService();
        $this->logger = new AppLogger();
    }

    public function login($payload)
    {
        $credentials = $this->validateLoginPayload($payload);
        $user = $this->userService->authenticateCredentials(
            $credentials['email'],
            $credentials['password']
        );

        if ($user === null) {
            $this->logger->error('login_failed', ['failure_type' => 'invalid_credentials']);
            return null;
        }

        $issuedAt = time();
        $expiresAt = $issuedAt + self::TOKEN_TTL_SECONDS;
        $token = JWT::encode([
            'iss' => self::TOKEN_ISSUER,
            'aud' => self::TOKEN_AUDIENCE,
            'sub' => (string) $user['id'],
            'iat' => $issuedAt,
            'nbf' => $issuedAt,
            'exp' => $expiresAt
        ], $this->jwtSecret(), 'HS256');

        $this->logger->info('login_succeeded', [
            'user_id' => (int) $user['id'],
            'user_role' => $user['role']
        ]);

        return [
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => self::TOKEN_TTL_SECONDS,
            'user' => $user
        ];
    }

    public function authenticateToken($token)
    {
        if (!is_string($token) || $token === '') {
            return null;
        }

        $claims = null;
        try {
            $claims = JWT::decode($token, new Key($this->jwtSecret(), 'HS256'));
        } catch (UnexpectedValueException $exception) {
            return null;
        } catch (DomainException $exception) {
            return null;
        } catch (InvalidArgumentException $exception) {
            return null;
        }

        if (!isset($claims->iss, $claims->aud, $claims->sub, $claims->iat, $claims->nbf, $claims->exp)
            || $claims->iss !== self::TOKEN_ISSUER
            || $claims->aud !== self::TOKEN_AUDIENCE
            || !is_string($claims->sub)
            || !ctype_digit($claims->sub)
            || !is_numeric($claims->iat)
            || !is_numeric($claims->nbf)
            || !is_numeric($claims->exp)
        ) {
            return null;
        }

        $userId = filter_var($claims->sub, FILTER_VALIDATE_INT);
        if ($userId === false || $userId < 1) {
            return null;
        }

        return $this->userService->getByIdForAuthentication($userId);
    }

    private function jwtSecret()
    {
        $secret = Config::JWT_SECRET();
        if (!is_string($secret) || strlen($secret) < 32) {
            throw new RuntimeException('JWT_SECRET must be configured with at least 32 characters.');
        }

        return $secret;
    }

    private function validateLoginPayload($payload)
    {
        if (!is_array($payload)) {
            throw new InvalidArgumentException('Request body must be a JSON object.');
        }

        $unknown = array_diff(array_keys($payload), ['email', 'password']);
        if ($unknown) {
            throw new InvalidArgumentException('Unknown field: ' . reset($unknown));
        }
        foreach (['email', 'password'] as $field) {
            if (!array_key_exists($field, $payload) || $payload[$field] === null) {
                throw new InvalidArgumentException($field . ' is required.');
            }
        }

        return $payload;
    }
}
