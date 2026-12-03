<?php

namespace App\Http\Resources;

use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HasilKalkulasiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id_hasil'      => $this->id_hasil,
            'email'         => $this->email,
            'id_perangkat'  => $this->id_perangkat,
            'periode'       => $this->periode,
            'kwh'           => (float) $this->kwh,
            'durasi'        => (float) $this->durasi,
            'biaya'         => (float) $this->biaya,
            'teks_kwh'      => Format::kwh($this->kwh),
            'teks_biaya'    => Format::rupiah($this->biaya),
            'tanggal_input' => $this->tanggal_input,
            'created_at'    => $this->created_at?->toISOString(),
            'updated_at'    => $this->updated_at?->toISOString(),
        ];
    }
}
