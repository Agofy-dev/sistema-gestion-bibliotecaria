<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Transaction
 */
class TransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'donor_id' => $this->donor_id,
            'type' => $this->type,
            'code' => $this->code,
            'status' => $this->status,
            'reading_desk' => $this->reading_desk,
            'transaction_date' => $this->transaction_date,
            'due_date' => $this->due_date,
            'return_date' => $this->return_date,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'user' => new UserResource($this->whenLoaded('user')),
            'donor' => $this->whenLoaded('donor'),
            'details' => $this->whenLoaded('details'),
        ];
    }
}
