<?php

namespace App\Services\Itinerary;

use App\Models\Expense;
use App\Models\Trip;

/**
 * Catatan pengeluaran. activity_id sudah divalidasi milik trip yang sama
 * oleh FormRequest, sehingga di sini cukup disimpan.
 */
class ExpenseService
{
    /**
     * @param  array<string, mixed>  $data  data tervalidasi dari StoreExpenseRequest
     */
    public function create(Trip $trip, array $data): Expense
    {
        /** @var Expense $expense */
        $expense = $trip->expenses()->create($data);

        return $expense;
    }

    /**
     * @param  array<string, mixed>  $data  data tervalidasi dari UpdateExpenseRequest
     */
    public function update(Expense $expense, array $data): Expense
    {
        $expense->update($data);

        return $expense;
    }

    public function delete(Expense $expense): void
    {
        $expense->delete();
    }
}
