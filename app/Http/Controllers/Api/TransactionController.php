<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    use Concerns;

    public function index(Request $request): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        $transactions = $user->transactions()
            ->latest()
            ->get()
            ->map(fn (Transaction $transaction): array => $this->payload($transaction));

        return response()->json(['transactions' => $transactions]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        $validated = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'integer', 'min:1'],
            'desc' => ['required', 'string', 'max:255'],
            'date' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:255'],
        ]);

        $transaction = DB::transaction(function () use ($user, $validated): Transaction {
            $transaction = $user->transactions()->create([
                'type' => $validated['type'],
                'amount' => $validated['amount'],
                'description' => $validated['desc'],
                'date' => $validated['date'],
                'icon' => $validated['icon'] ?? 'edit',
            ]);

            if ($validated['type'] === 'income') {
                $user->increment('saldo', $validated['amount']);
                $user->increment('total_income', $validated['amount']);
            } else {
                $user->decrement('saldo', $validated['amount']);
                $user->increment('total_expense', $validated['amount']);
            }

            return $transaction;
        });

        return response()->json(['transaction' => $this->payload($transaction)], 201);
    }

    public function destroy(Request $request, Transaction $transaction): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($transaction->user_id !== $user->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        DB::transaction(function () use ($user, $transaction): void {
            if ($transaction->type === 'income') {
                $user->decrement('saldo', $transaction->amount);
                $user->decrement('total_income', $transaction->amount);
            } else {
                $user->increment('saldo', $transaction->amount);
                $user->decrement('total_expense', $transaction->amount);
            }

            $transaction->delete();
        });

        return response()->json(['message' => 'Deleted']);
    }

    private function payload(Transaction $transaction): array
    {
        return [
            'id' => (string) $transaction->id,
            'type' => $transaction->type,
            'amount' => (int) $transaction->amount,
            'desc' => $transaction->description,
            'date' => $transaction->date,
            'icon' => $transaction->icon,
            'created_at' => optional($transaction->created_at)->toISOString(),
        ];
    }
}
