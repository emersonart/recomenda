<?php

namespace App\Http\Controllers\Api;

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreResponseRequest;
use App\Models\Collector;
use App\Models\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class KioskSyncController extends Controller
{
    public function __invoke(StoreResponseRequest $request, Collector $collector): JsonResponse
    {
        abort_unless($collector->active && $collector->type === CollectorType::Kiosk, 404);

        $validated = $request->validated();
        $comment = isset($validated['comment']) ? trim((string) $validated['comment']) : '';

        $attendantId = match ($collector->attendant_mode) {
            AttendantMode::None => null,
            AttendantMode::Fixed => $collector->fixed_attendant_id,
            AttendantMode::Ask, AttendantMode::Code => isset($validated['attendant_id']) ? (int) $validated['attendant_id'] : null,
        };

        $response = new Response([
            'collector_id' => $collector->id,
            'score' => (int) $validated['score'],
            'attendant_id' => $attendantId,
            'comment' => $comment !== '' ? $comment : null,
            'source' => 'kiosk',
        ]);

        if (! empty($validated['client_created_at'])) {
            $timestamp = Carbon::parse((string) $validated['client_created_at']);
            $response->created_at = $timestamp;
            $response->updated_at = $timestamp;
        }

        $response->save();

        return response()->json([
            'id' => $response->id,
        ], 201);
    }
}
