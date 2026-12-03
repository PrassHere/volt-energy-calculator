<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TipsHematEnergiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id_tips'     => $this->id_tips,
            'judul_tips'  => $this->judul_tips,
            'konten'      => $this->konten,
            'kategori'    => $this->kategori,
            'penghematan' => $this->penghematan,
            'is_featured' => (bool) $this->is_featured,
            'icon'        => $this->icon ?? 'lightbulb',
            'created_at'  => $this->created_at?->toISOString(),
            'updated_at'  => $this->updated_at?->toISOString(),
        ];
    }
}
