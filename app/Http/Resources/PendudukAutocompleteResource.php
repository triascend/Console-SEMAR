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
        return [
            'id' => $this->id,
            'nama_lengkap' => $this->nama_lengkap,
            'blok_rumah' => $this->blok_rumah,
            'label' => "{$this->nama_lengkap} ({$this->blok_rumah})",
        ];
    }
}
