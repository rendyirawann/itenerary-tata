<?php

namespace App\Http\Resources;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Expense
 */
class ExpenseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'activity_id' => $this->activity_id,
            'title' => $this->title,
            'amount' => $this->amount,
            'category' => $this->category->value,
            'category_label' => $this->category->label(),
            'category_emoji' => $this->category->emoji(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
