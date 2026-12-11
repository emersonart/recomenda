<?php

namespace App\Http\Controllers;

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use App\Enums\UserRole;
use App\Http\Requests\StoreResponseRequest;
use App\Models\Collector;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class LinkCollectorController extends Controller
{
    public function show(Request $request, Collector $collector): InertiaResponse
    {
        abort_unless($collector->active && $collector->type === CollectorType::Link, 404);

        $collector->load(['organization:id,name', 'fixedAttendant:id,name,code']);

        /** @var Organization $organization */
        $organization = $collector->organization;

        $code = strtoupper(trim((string) $request->query('a', '')));

        /** @var User|null $preselectedAttendant */
        $preselectedAttendant = $code !== '' && in_array($collector->attendant_mode, [AttendantMode::Ask, AttendantMode::Code], true)
            ? $organization->users()
                ->where('role', UserRole::Attendant)
                ->where('active', true)
                ->whereRaw('UPPER(code) = ?', [$code])
                ->first(['id', 'name', 'code'])
            : null;

        $rawSource = trim((string) ($request->query('utm_source') ?? $request->query('source') ?? ''));
        $source = $rawSource !== '' ? mb_substr($rawSource, 0, 100) : 'link';

        $attendants = $collector->attendant_mode === AttendantMode::Ask && $preselectedAttendant === null
            ? $organization->users()
                ->where('role', UserRole::Attendant)
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
            : [];

        return Inertia::render('survey/Show', [
            'collector' => [
                'id' => $collector->id,
                'name' => $collector->name,
                'question' => $collector->question,
                'color' => $collector->color,
                'attendant_mode' => $collector->attendant_mode->value,
                'token' => $collector->token,
                'organization_name' => $organization->name,
            ],
            'attendants' => $attendants,
            'preselectedAttendant' => $preselectedAttendant ? [
                'id' => $preselectedAttendant->id,
                'name' => $preselectedAttendant->name,
                'code' => $preselectedAttendant->code,
            ] : null,
            'source' => $source,
        ]);
    }

    public function store(StoreResponseRequest $request, Collector $collector): RedirectResponse
    {
        abort_unless($collector->active && $collector->type === CollectorType::Link, 404);

        $validated = $request->validated();
        $comment = isset($validated['comment']) ? trim((string) $validated['comment']) : '';
        $source = isset($validated['source']) ? trim((string) $validated['source']) : '';

        $attendantId = match ($collector->attendant_mode) {
            AttendantMode::None => null,
            AttendantMode::Fixed => $collector->fixed_attendant_id,
            AttendantMode::Ask, AttendantMode::Code => $validated['attendant_id'] ?? null,
        };

        $collector->responses()->create([
            'score' => (int) $validated['score'],
            'attendant_id' => $attendantId,
            'comment' => $comment !== '' ? $comment : null,
            'source' => $source !== '' ? $source : 'link',
        ]);

        return to_route('survey.show', $collector);
    }
}
