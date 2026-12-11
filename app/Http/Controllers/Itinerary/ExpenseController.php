<?php

namespace App\Http\Controllers\Itinerary;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Itinerary\Concerns\RespondsWithTrip;
use App\Http\Requests\Itinerary\StoreExpenseRequest;
use App\Http\Requests\Itinerary\UpdateExpenseRequest;
use App\Models\Expense;
use App\Models\Trip;
use App\Services\Itinerary\ExpenseService;
use Illuminate\Http\JsonResponse;

/**
 * Catatan pengeluaran per kegiatan atau umum per trip (JSON).
 */
class ExpenseController extends Controller
{
    use RespondsWithTrip;

    public function __construct(private readonly ExpenseService $expenses) {}

    public function store(StoreExpenseRequest $request, Trip $trip): JsonResponse
    {
        $expense = $this->expenses->create($trip, $request->validated());

        return $this->tripResponse($trip, 'Pengeluaran dicatat.', 201, ['expense_id' => $expense->id]);
    }

    public function update(UpdateExpenseRequest $request, Trip $trip, Expense $expense): JsonResponse
    {
        $this->expenses->update($expense, $request->validated());

        return $this->tripResponse($trip, 'Pengeluaran diperbarui.');
    }

    public function destroy(Trip $trip, Expense $expense): JsonResponse
    {
        $this->authorize('update', $trip);

        $this->expenses->delete($expense);

        return $this->tripResponse($trip, 'Pengeluaran dihapus.');
    }
}
