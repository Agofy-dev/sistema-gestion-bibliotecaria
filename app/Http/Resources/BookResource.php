<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Book
 */
class BookResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_collection_id' => $this->book_collection_id,
            'titulo' => $this->titulo,
            'isbn' => $this->isbn,
            'descripcion' => $this->descripcion,
            'imagen_portada' => $this->imagen_portada,
            'stock' => $this->stock,
            'estado' => $this->estado,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'authors' => $this->whenLoaded('authors'),
            'categories' => $this->whenLoaded('categories'),
            'collection' => $this->whenLoaded('collection'),
            'copies' => $this->whenLoaded('copies'),
            'loans' => $this->whenLoaded('loans'),
            'reservations' => $this->whenLoaded('reservations'),
        ];
    }
}
