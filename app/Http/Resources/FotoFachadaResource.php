<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FotoFachadaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'idFotoFachada' => $this->idFotoFachada,
            'idCliente' => $this->idCliente,
            // Guardamos URL en BD; para cumplir requerimiento devolvemos solo el nombre de archivo
            'foto' => $this->foto ? basename($this->foto) : null,
            'created_at' => $this->created_at?->toJSON(),
            'updated_at' => $this->updated_at?->toJSON(),
        ];
    }
}