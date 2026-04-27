<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FotoClienteResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'idFotoCliente' => $this->idFotoCliente,
            'idCliente' => $this->idCliente,
            'foto' => $this->getFotoUrl(),
            'created_at' => $this->created_at?->toJSON(),
            'updated_at' => $this->updated_at?->toJSON(),
        ];
    }

    private function getFotoUrl(): ?string
    {
        if (!$this->foto) {
            return null;
        }

        if (str_starts_with($this->foto, 'http://') || str_starts_with($this->foto, 'https://')) {
            return $this->foto;
        }

        if (str_starts_with($this->foto, '/')) {
            return rtrim(config('app.url'), '/') . $this->foto;
        }

        // Ruta específica para fotos de cliente
        return rtrim(config('app.url'), '/') . '/storage/img/fotosCliente/' . $this->foto;
    }
}