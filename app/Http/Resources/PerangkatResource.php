<?php

namespace App\Http\Resources;

use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PerangkatResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id_perangkat'       => $this->id_perangkat,
            'email'              => $this->email,
            'nama_perangkat'     => $this->nama_perangkat,
            'daya'               => (float) $this->daya,
            'waktu_penggunaan'   => (float) $this->waktu_penggunaan,
            'tarif_listrik'      => (float) $this->tarif_listrik,
            'kwh_harian'         => (float) $this->kwh,
            'kwh_bulanan'        => (float) $this->kwh_bulanan,
            'biaya_harian'       => (float) $this->biaya_harian,
            'biaya_mingguan'     => (float) $this->biaya_mingguan,
            'biaya_bulanan'      => (float) $this->biaya_bulanan,
            'teks_kwh_harian'    => Format::kwh($this->kwh),
            'teks_kwh_bulanan'   => Format::kwh($this->kwh_bulanan),
            'teks_biaya_bulanan' => Format::rupiah($this->biaya_bulanan),
            'tanggal_input'      => $this->tanggal_input,
            'created_at'         => $this->created_at?->toISOString(),
            'updated_at'         => $this->updated_at?->toISOString(),
        ];
    }
}
