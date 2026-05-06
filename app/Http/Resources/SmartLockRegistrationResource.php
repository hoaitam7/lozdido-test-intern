<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SmartLockRegistrationResource extends JsonResource
{
    public function toArray($request)
    {
        $connection = $this['connection'];

        return [
            'provider' => $this['provider'],
            'account' => [
                'username' => $this['username'],
                'password' => $this['password'],
            ],
            'token' => [
                'access_token' => $connection->access_token,
                'refresh_token' => $connection->refresh_token,
                'expires_at' => $connection->expires_at,
                'expires_in' => $this['token_response']['expires_in'] ?? null,
                'token_type' => $this['token_response']['token_type'] ?? null,
                'scope' => $this['token_response']['scope'] ?? null,
                'uid' => $this['token_response']['uid'] ?? null,
                'openid' => $this['token_response']['openid'] ?? null,
            ],
        ];
    }
}
