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
            'foto' => $this->getFotoUrl(),
            'created_at' => $this->created_at?->toJSON(),
            'updated_at' => $this->updated_at?->toJSON(),
        ];
    }

    /**
     * Retorna la URL completa de la foto, asegurando consistencia.
     * Si la foto es solo un nombre de archivo, construye la URL completa.
     * Si ya es una URL, la retorna tal cual.
     */
    private function getFotoUrl(): ?string
    {
        if (!$this->foto) {
            return null;
        }

        // Si ya es una URL completa (comienza con http:// o https://), retornarla tal cual
        if (str_starts_with($this->foto, 'http://') || str_starts_with($this->foto, 'https://')) {
            return $this->foto;
        }

        // Si es una ruta relativa (comienza con /), construir URL completa
        if (str_starts_with($this->foto, '/')) {
            return rtrim(config('app.url'), '/') . $this->foto;
        }

        // Si es solo un nombre de archivo, construir URL completa
        return rtrim(config('app.url'), '/') . '/storage/img/fotosFachada/' . $this->foto;
    }
}