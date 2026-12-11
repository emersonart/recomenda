<?php

namespace App\Http\Controllers\Api;

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreResponseRequest;
use App\Models\Collector;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;

class WidgetController extends Controller
{
    public function show(Collector $collector): JsonResponse
    {
        abort_unless($collector->active && $collector->type === CollectorType::Widget, 404);

        $collector->load('organization:id,name');

        /** @var Organization $organization */
        $organization = $collector->organization;

        $attendants = $collector->attendant_mode === AttendantMode::Ask
            ? $organization->users()
                ->where('role', UserRole::Attendant)
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
            : [];

        return response()->json([
            'organization_name' => $organization->name,
            'name' => $collector->name,
            'question' => $collector->question,
            'color' => $collector->color,
            'attendant_mode' => $collector->attendant_mode->value,
            'attendants' => $attendants,
        ]);
    }

    public function store(StoreResponseRequest $request, Collector $collector): JsonResponse
    {
        abort_unless($collector->active && $collector->type === CollectorType::Widget, 404);

        $validated = $request->validated();
        $comment = isset($validated['comment']) ? trim((string) $validated['comment']) : '';
        $source = isset($validated['source']) ? trim((string) $validated['source']) : '';

        $attendantId = match ($collector->attendant_mode) {
            AttendantMode::None => null,
            AttendantMode::Fixed => $collector->fixed_attendant_id,
            AttendantMode::Ask, AttendantMode::Code => $this->resolveAttendantId($collector, $validated),
        };

        $response = $collector->responses()->create([
            'score' => (int) $validated['score'],
            'attendant_id' => $attendantId,
            'comment' => $comment !== '' ? $comment : null,
            'source' => $source !== '' ? $source : 'widget',
        ]);

        return response()->json([
            'id' => $response->id,
        ], 201);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveAttendantId(Collector $collector, array $validated): ?int
    {
        if (! empty($validated['attendant_id'])) {
            return (int) $validated['attendant_id'];
        }

        $code = isset($validated['attendant_code'])
            ? strtoupper(trim((string) $validated['attendant_code']))
            : '';

        if ($code === '') {
            return null;
        }

        /** @var Organization $organization */
        $organization = $collector->organization;

        $id = $organization->users()
            ->where('role', UserRole::Attendant)
            ->where('active', true)
            ->whereRaw('UPPER(code) = ?', [$code])
            ->value('id');

        return $id !== null ? (int) $id : null;
    }
}
