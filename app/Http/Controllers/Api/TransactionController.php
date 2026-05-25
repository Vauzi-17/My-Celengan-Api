<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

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

        $validated = $this->validateTransaction($request->all());

        $transaction = DB::transaction(function () use ($user, $validated): Transaction {
            $transaction = $user->transactions()->create($this->attributesFromPayload($validated));
            $this->applyBalance($user, $validated['type'], (int) $validated['amount']);

            return $transaction;
        });

        return response()->json(['transaction' => $this->payload($transaction)], 201);
    }

    public function bulkStore(Request $request): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        $request->validate([
            'transactions' => ['required', 'array', 'min:1'],
            'transactions.*.type' => ['required', 'in:income,expense'],
            'transactions.*.amount' => ['required', 'integer', 'min:1'],
            'transactions.*.desc' => ['required', 'string', 'max:255'],
            'transactions.*.date' => ['required', 'string', 'max:255'],
            'transactions.*.icon' => ['nullable', 'string', 'max:255'],
        ]);

        $transactions = DB::transaction(function () use ($user, $request) {
            return collect($request->input('transactions'))
                ->map(function (array $payload) use ($user): Transaction {
                    $validated = $this->validateTransaction($payload);
                    $transaction = $user->transactions()->create($this->attributesFromPayload($validated));
                    $this->applyBalance($user, $validated['type'], (int) $validated['amount']);

                    return $transaction;
                })
                ->values();
        });

        return response()->json([
            'transactions' => $transactions->map(fn (Transaction $transaction): array => $this->payload($transaction)),
            'user' => $this->userPayload($user->refresh()),
        ], 201);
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

    private function validateTransaction(array $payload): array
    {
        $validator = Validator::make($payload, [
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'integer', 'min:1'],
            'desc' => ['required', 'string', 'max:255'],
            'date' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    private function attributesFromPayload(array $validated): array
    {
        return [
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'description' => $validated['desc'],
            'date' => $validated['date'],
            'icon' => $validated['icon'] ?? 'other',
        ];
    }

    private function applyBalance($user, string $type, int $amount): void
    {
        if ($type === 'income') {
            $user->increment('saldo', $amount);
            $user->increment('total_income', $amount);
        } else {
            $user->decrement('saldo', $amount);
            $user->increment('total_expense', $amount);
        }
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
