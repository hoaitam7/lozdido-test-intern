<?php

namespace Service;

use App\Models\Householder;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Service\Interfaces\SmartLockInterface;

class TTLockService implements SmartLockInterface
{
    protected $config;

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    public function createAccount($customer)
    {
        return [
            'provider' => 'ttlock',
            'action' => 'create_account',
            'customer' => $customer,
            'message' => 'TODO: define createAccount flow for customer later.',
        ];
    }

    public function registerHouseholder(array $data): array
    {
        $payload = $this->buildRegisterPayload($data);

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'], '/') . '/v3/user/register',
            $payload
        );

        $responseData = $response->json();

        return [
            'provider' => 'ttlock',
            'action' => 'register_householder',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $response->successful() && !empty($responseData['username']),
        ];
    }

    public function grantAccess($customer, $device)
    {
        return [
            'provider' => 'ttlock',
            'action' => 'grant_access',
            'customer' => $customer,
            'device' => $device,
            'config' => $this->resolveConfig($customer, $device),
        ];
    }

    public function revokeAccess($customer, $device)
    {
        return [
            'provider' => 'ttlock',
            'action' => 'revoke_access',
            'customer' => $customer,
            'device' => $device,
            'config' => $this->resolveConfig($customer, $device),
        ];
    }

    protected function resolveConfig(...$sources): array
    {
        $account = $this->resolveSmartLockAccount(...$sources);

        return array_merge($this->config, [
            'provider' => 'ttlock',
            'username' => $account['username'],
            'password' => $account['password'],
        ]);
    }

    protected function resolveSmartLockAccount(...$sources): array
    {
        foreach ($sources as $source) {
            $account = $this->extractAccountFromSource($source);

            if ($account) {
                return $account;
            }
        }

        throw new InvalidArgumentException('TTLock account not found on householder.');
    }

    protected function extractAccountFromSource($source): ?array
    {
        if (!$source) {
            return null;
        }

        if ($source instanceof Householder) {
            return $this->normalizeAccount($source->getSmartLockAccount('ttlock'));
        }

        if (is_array($source)) {
            return $this->extractAccountFromArray($source);
        }

        if (is_object($source)) {
            return $this->extractAccountFromObject($source);
        }

        return null;
    }

    protected function extractAccountFromArray(array $source): ?array
    {
        if (isset($source['smartlock_account'])) {
            $account = $this->normalizeAccount($source['smartlock_account']);

            if ($account) {
                return $account;
            }
        }

        foreach (['householder', 'room', 'block'] as $key) {
            if (isset($source[$key])) {
                $account = $this->extractAccountFromSource($source[$key]);

                if ($account) {
                    return $account;
                }
            }
        }

        return null;
    }

    protected function extractAccountFromObject($source): ?array
    {
        if (isset($source->smartlock_account)) {
            $account = $this->normalizeAccount($source->smartlock_account);

            if ($account) {
                return $account;
            }
        }

        foreach (['householder', 'room', 'block'] as $relation) {
            if (isset($source->{$relation})) {
                $account = $this->extractAccountFromSource($source->{$relation});

                if ($account) {
                    return $account;
                }
            }
        }

        return null;
    }

    protected function normalizeAccount($account): ?array
    {
        if (!is_array($account) || empty($account)) {
            return null;
        }

        if (isset($account['ttlock']) && is_array($account['ttlock'])) {
            $account = $account['ttlock'];
        }

        if (
            empty($account['username']) ||
            empty($account['password']) ||
            (isset($account['provider']) && $account['provider'] !== 'ttlock')
        ) {
            return null;
        }

        return [
            'username' => $account['username'],
            'password' => $account['password'],
            'provider' => $account['provider'] ?? 'ttlock',
        ];
    }

    protected function buildRegisterPayload($customer): array
    {
        if (!is_array($customer)) {
            throw new InvalidArgumentException('Customer data for TTLock register must be an array.');
        }

        if (empty($customer['username']) || empty($customer['password'])) {
            throw new InvalidArgumentException('Username and password are required to register TTLock account.');
        }

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'clientSecret' => $this->config['client_secret'] ?? null,
            'username' => $customer['username'],
            'password' => md5($customer['password']),
            'date' => round(microtime(true) * 1000),
        ];
    }
}
