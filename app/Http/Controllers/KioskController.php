<?php

namespace App\Http\Controllers;

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use App\Enums\UserRole;
use App\Http\Requests\StoreResponseRequest;
use App\Models\Collector;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class KioskController extends Controller
{
    public function show(Collector $collector): InertiaResponse
    {
        abort_unless($collector->active && $collector->type === CollectorType::Kiosk, 404);

        $collector->load(['organization:id,name', 'fixedAttendant:id,name,code']);

        /** @var Organization $organization */
        $organization = $collector->organization;

        $attendants = in_array($collector->attendant_mode, [AttendantMode::Ask, AttendantMode::Code], true)
            ? $organization->users()
                ->where('role', UserRole::Attendant)
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
            : [];

        return Inertia::render('kiosk/Show', [
            'collector' => [
                'id' => $collector->id,
                'name' => $collector->name,
                'question' => $collector->question,
                'color' => $collector->color,
                'attendant_mode' => $collector->attendant_mode->value,
                'fixed_attendant' => $collector->fixedAttendant ? [
                    'id' => $collector->fixedAttendant->id,
                    'name' => $collector->fixedAttendant->name,
                    'code' => $collector->fixedAttendant->code,
                ] : null,
                'token' => $collector->token,
                'organization_name' => $organization->name,
            ],
            'attendants' => $attendants,
        ]);
    }

    public function store(StoreResponseRequest $request, Collector $collector): RedirectResponse
    {
        abort_unless($collector->active && $collector->type === CollectorType::Kiosk, 404);

        $validated = $request->validated();
        $comment = isset($validated['comment']) ? trim((string) $validated['comment']) : '';

        $attendantId = match ($collector->attendant_mode) {
            AttendantMode::None => null,
            AttendantMode::Fixed => $collector->fixed_attendant_id,
            AttendantMode::Ask, AttendantMode::Code => $validated['attendant_id'] ?? null,
        };

        $collector->responses()->create([
            'score' => (int) $validated['score'],
            'attendant_id' => $attendantId,
            'comment' => $comment !== '' ? $comment : null,
            'source' => 'kiosk',
        ]);

        return to_route('kiosk.show', $collector);
    }
}
