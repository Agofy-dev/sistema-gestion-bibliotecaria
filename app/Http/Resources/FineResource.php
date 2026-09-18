<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Fine
 */
class FineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'transaction_id' => $this->transaction_id,
            'transaction_detail_id' => $this->transaction_detail_id,
            'book_copy_id' => $this->book_copy_id,
            'tipo' => $this->tipo,
            'monto' => $this->monto,
            'motivo' => $this->motivo,
            'dias_suspension' => $this->dias_suspension,
            'suspension_hasta' => $this->suspension_hasta,
            'status' => $this->status,
            'fecha_pago' => $this->fecha_pago,
            'pagada' => $this->pagada,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'user' => new UserResource($this->whenLoaded('user')),
            'transaction' => $this->whenLoaded('transaction'),
            'transaction_detail' => $this->whenLoaded('transactionDetail'),
            'book_copy' => $this->whenLoaded('bookCopy'),
            'creator' => new UserResource($this->whenLoaded('creator')),
            'loan' => $this->whenLoaded('loan'),
        ];
    }
}
