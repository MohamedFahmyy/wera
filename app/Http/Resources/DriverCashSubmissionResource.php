<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DriverCashSubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'deposit_no' => '#'.str_pad($this->id, 6, '0', STR_PAD_LEFT),
            'amount' => (float) $this->amount,
            'bank_name' => $this->bank_name,
            'transaction_id' => $this->transaction_id,
            'receipt_url' => $this->receipt_url,
            'note' => $this->note,
            'status' => $this->status,
            // Why the admin rejected it (or a remark on approval).
            'reason' => $this->reason,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
