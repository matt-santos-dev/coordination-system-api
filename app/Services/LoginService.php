<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\AccessLogRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class LoginService
{
    public function __construct(
        private UserRepositoryInterface $users,
        private AccessLogRepositoryInterface $accessLogs,
    ) {}

    /**
     * @return array{
     *     token: string,
     *     token_type: string,
     *     expires_in: int,
     *     user: array{id: int|string, login: string}
     * }
     */
    public function authenticate(
        string $login,
        string $password,
        ?string $clientMacAddress,
        ?string $ipAddress,
        ?string $userAgent,
    ): array {
        $user = $this->users->findByLogin($login);

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw new AuthenticationException('Usuário ou senha inválidos.');
        }

        $this->assertMacAddressIsValid($user, $clientMacAddress);

        $tokenLifetime = max(1, (int) config('auth.token_lifetime', 60));
        $expiresAt = now()->addMinutes($tokenLifetime);
        $token = $this->issueToken($user, $expiresAt->timestamp);

        $this->accessLogs->recordSuccessfulLogin($user, $ipAddress, $userAgent);

        return [
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $tokenLifetime * 60,
            'user' => [
                'id' => $user->getKey(),
                'login' => $user->login,
            ],
        ];
    }

    private function assertMacAddressIsValid(User $user, ?string $clientMacAddress): void
    {
        if (! config('auth.mac_address.enabled')) {
            return;
        }

        $storedMacAddress = $this->normalizeMacAddress($user->mac_address);
        $receivedMacAddress = $this->normalizeMacAddress($clientMacAddress);

        if (
            $storedMacAddress === null
            || $receivedMacAddress === null
            || ! hash_equals($storedMacAddress, $receivedMacAddress)
        ) {
            throw new AuthenticationException('Endereço MAC inválido ou não verificado.');
        }
    }

    private function normalizeMacAddress(?string $macAddress): ?string
    {
        if (
            $macAddress === null
            || preg_match('/^(?:[a-fA-F0-9]{2}[:-]){5}[a-fA-F0-9]{2}$/', $macAddress) !== 1
        ) {
            return null;
        }

        return strtoupper(str_replace('-', ':', $macAddress));
    }

    private function issueToken(User $user, int $expiresAt): string
    {
        $key = (string) config('app.key');

        if ($key === '') {
            throw new RuntimeException('APP_KEY precisa estar configurada para emitir tokens de login.');
        }

        $header = $this->base64UrlEncode(json_encode([
            'alg' => 'HS256',
            'typ' => 'JWT',
        ], JSON_THROW_ON_ERROR));

        $payload = $this->base64UrlEncode(json_encode([
            'sub' => (string) $user->getKey(),
            'iat' => now()->timestamp,
            'exp' => $expiresAt,
        ], JSON_THROW_ON_ERROR));

        $unsignedToken = $header.'.'.$payload;
        $signature = hash_hmac('sha256', $unsignedToken, $key, true);

        return $unsignedToken.'.'.$this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
