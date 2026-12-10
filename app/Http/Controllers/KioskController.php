<?php

namespace App\Http\Controllers;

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

        $collector->load('organization:id,name');

        /** @var Organization $organization */
        $organization = $collector->organization;

        $attendants = $organization->users()
            ->where('role', UserRole::Attendant)
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return Inertia::render('kiosk/Show', [
            'collector' => [
                'id' => $collector->id,
                'name' => $collector->name,
                'question' => $collector->question,
                'color' => $collector->color,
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

        $collector->responses()->create([
            'score' => (int) $validated['score'],
            'attendant_id' => $validated['attendant_id'] ?? null,
            'comment' => $comment !== '' ? $comment : null,
        ]);

        return to_route('kiosk.show', $collector);
    }
}
