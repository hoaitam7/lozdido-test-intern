<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SmartLockConnectionResource extends JsonResource
{
    public function toArray($request)
    {
        $connection = $this['connection'];
        $providerResponse = $this['provider_response'];

        return [
            'provider' => $this['provider'],
            'token' => [
                'access_token' => $connection->access_token,
                'refresh_token' => $connection->refresh_token,
                'expires_at' => $connection->expires_at,
                'expires_in' => $providerResponse['expires_in'] ?? null,
                'token_type' => $providerResponse['token_type'] ?? null,
                'scope' => $providerResponse['scope'] ?? null,
                'uid' => $providerResponse['uid'] ?? null,
                'openid' => $providerResponse['openid'] ?? null,
            ],
        ];
    }
}
