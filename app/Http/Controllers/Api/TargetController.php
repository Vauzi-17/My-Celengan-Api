<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Target;
use App\Models\TargetEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TargetController extends Controller
{
    use Concerns;

    public function index(Request $request): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        $targets = $user->targets()
            ->latest()
            ->get()
            ->map(fn (Target $target): array => $this->targetPayload($target));

        return response()->json(['targets' => $targets]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:255'],
            'target_amount' => ['nullable', 'integer', 'min:0'],
            'targetAmount' => ['nullable', 'integer', 'min:0'],
            'per_month' => ['nullable', 'integer', 'min:0'],
            'perMonth' => ['nullable', 'integer', 'min:0'],
            'created_at_label' => ['nullable', 'string', 'max:255'],
            'createdAt' => ['nullable', 'string', 'max:255'],
        ]);

        $target = $user->targets()->create([
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? '',
            'icon' => $validated['icon'] ?? 'flight',
            'target_amount' => $validated['target_amount'] ?? $validated['targetAmount'] ?? 0,
            'current_amount' => 0,
            'per_month' => $validated['per_month'] ?? $validated['perMonth'] ?? 0,
            'created_at_label' => $validated['created_at_label'] ?? $validated['createdAt'] ?? null,
        ]);

        return response()->json(['target' => $this->targetPayload($target)], 201);
    }

    public function show(Request $request, Target $target): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($target->user_id !== $user->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        return response()->json(['target' => $this->targetPayload($target)]);
    }

    public function update(Request $request, Target $target): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($target->user_id !== $user->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'subtitle' => ['sometimes', 'nullable', 'string', 'max:255'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:255'],
            'target_amount' => ['sometimes', 'integer', 'min:0'],
            'targetAmount' => ['sometimes', 'integer', 'min:0'],
            'per_month' => ['sometimes', 'integer', 'min:0'],
            'perMonth' => ['sometimes', 'integer', 'min:0'],
        ]);

        $target->fill([
            'title' => $validated['title'] ?? $target->title,
            'subtitle' => array_key_exists('subtitle', $validated) ? $validated['subtitle'] : $target->subtitle,
            'icon' => $validated['icon'] ?? $target->icon,
            'target_amount' => $validated['target_amount'] ?? $validated['targetAmount'] ?? $target->target_amount,
            'per_month' => $validated['per_month'] ?? $validated['perMonth'] ?? $target->per_month,
        ])->save();

        return response()->json(['target' => $this->targetPayload($target->refresh())]);
    }

    public function destroy(Request $request, Target $target): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($target->user_id !== $user->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $target->delete();

        return response()->json(['message' => 'Deleted']);
    }

    public function entries(Request $request, Target $target): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($target->user_id !== $user->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $entries = $target->entries()
            ->latest()
            ->get()
            ->map(fn (TargetEntry $entry): array => $this->entryPayload($entry));

        return response()->json(['entries' => $entries, 'history' => $entries]);
    }

    public function history(Request $request, Target $target): JsonResponse
    {
        return $this->entries($request, $target);
    }

    public function storeEntry(Request $request, Target $target): JsonResponse
    {
        $user = $this->userOrFail($request);

        if ($user instanceof JsonResponse) {
            return $user;
        }

        if ($target->user_id !== $user->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $validated = $request->validate([
            'type' => ['nullable', 'in:add,remove,minus'],
            'is_add' => ['nullable', 'boolean'],
            'amount' => ['required', 'integer', 'min:1'],
            'desc' => ['nullable', 'string', 'max:255'],
        ]);

        $isAdd = array_key_exists('is_add', $validated)
            ? (bool) $validated['is_add']
            : (($validated['type'] ?? 'add') === 'add');

        $entry = DB::transaction(function () use ($target, $validated, $isAdd): TargetEntry {
            $newAmount = $isAdd
                ? $target->current_amount + $validated['amount']
                : max(0, $target->current_amount - $validated['amount']);

            $target->forceFill(['current_amount' => $newAmount])->save();

            return $target->entries()->create([
                'type' => $isAdd ? 'add' : 'remove',
                'amount' => $validated['amount'],
                'description' => $validated['desc'] ?? '',
            ]);
        });

        return response()->json([
            'target' => $this->targetPayload($target->refresh()),
            'entry' => $this->entryPayload($entry),
        ], 201);
    }

    private function targetPayload(Target $target): array
    {
        return [
            'id' => (string) $target->id,
            'title' => $target->title,
            'subtitle' => $target->subtitle ?? '',
            'icon' => $target->icon,
            'target_amount' => (int) $target->target_amount,
            'current_amount' => (int) $target->current_amount,
            'per_month' => (int) $target->per_month,
            'created_at_label' => $target->created_at_label,
            'created_at' => optional($target->created_at)->toISOString(),
        ];
    }

    private function entryPayload(TargetEntry $entry): array
    {
        return [
            'id' => (string) $entry->id,
            'amount' => (int) $entry->amount,
            'desc' => $entry->description ?? '',
            'type' => $entry->type,
            'created_at' => optional($entry->created_at)->toISOString(),
        ];
    }
}
