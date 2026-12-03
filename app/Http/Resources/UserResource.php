<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'email'     => $this->email,
            'nama'      => $this->nama,
            'inisial'   => $this->inisial,
            'foto_url'  => $this->foto_url,
            'is_admin'  => $this->isAdmin(),
        ];
    }
}
