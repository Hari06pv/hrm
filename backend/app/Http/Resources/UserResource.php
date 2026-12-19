<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'team_id' => $this->team_id,
            'team' => $this->team?->name,
            'manager_id' => $this->manager_id,
            'manager' => $this->manager?->name,
            'is_active' => $this->is_active,
            'identities' => $this->whenLoaded('identities', fn () => $this->identities->map(fn ($identity) => [
                'provider' => $identity->provider,
                'email' => $identity->email,
            ])),
        ];
    }
}
