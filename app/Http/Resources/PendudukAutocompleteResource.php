<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PendudukAutocompleteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * Strictly hides sensitive fields like no_hp from public autocomplete.
     */
    public function toArray(Request $request): array
    {
        $alamat = $this->alamat_rumah ?? $this->blok_rumah;

        return [
            'id' => $this->id,
            'nama_lengkap' => $this->nama_lengkap,
            'alamat_rumah' => $alamat,
            'blok_rumah' => $alamat,
            'label' => "{$this->nama_lengkap} ({$alamat})",
        ];
    }
}
