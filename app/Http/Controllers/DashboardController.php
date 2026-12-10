<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Response as NpsResponse;
use App\Models\User;
use App\Reports\NpsReport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class DashboardController extends Controller
{
    public function __invoke(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Organization $organization */
        $organization = $user->organization;

        $period = in_array($request->query('period'), ['7', '30', '90'], true)
            ? (string) $request->query('period')
            : '30';

        $to = now();
        $from = now()->subDays((int) $period - 1);

        $requestedCollector = $request->integer('collector');
        $collectorId = $requestedCollector > 0
            ? $organization->collectors()->whereKey($requestedCollector)->value('id')
            : null;

        $collectorId = $collectorId !== null ? (int) $collectorId : null;
        $detractorsOnly = $request->boolean('detractors_only');
        $attendantId = $user->isAttendant() ? $user->id : null;

        $report = new NpsReport(
            organization: $organization,
            from: $from,
            to: $to,
            collectorId: $collectorId,
            attendantId: $attendantId,
        );

        $comments = NpsResponse::query()
            ->with(['collector:id,name', 'attendant:id,name,code'])
            ->whereHas('collector', fn ($query) => $query->where('organization_id', $organization->id))
            ->whereBetween('created_at', [
                $from->copy()->startOfDay(),
                $to->copy()->endOfDay(),
            ])
            ->whereNotNull('comment')
            ->when($collectorId !== null, fn ($query) => $query->where('collector_id', $collectorId))
            ->when($attendantId !== null, fn ($query) => $query->where('attendant_id', $attendantId))
            ->when($detractorsOnly, fn ($query) => $query->where('score', '<=', 6))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (NpsResponse $response): array => [
                'id' => $response->id,
                'score' => $response->score,
                'comment' => $response->comment,
                'created_at' => $response->created_at?->toIso8601String(),
                'collector_name' => $response->collector?->name,
                'attendant_name' => $response->attendant?->name,
            ]);

        return Inertia::render('Dashboard', [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
            ],
            'isAdmin' => $user->isAdmin(),
            'filters' => [
                'period' => $period,
                'collector' => $collectorId,
                'detractors_only' => $detractorsOnly,
            ],
            'collectors' => $organization->collectors()
                ->orderBy('name')
                ->get(['id', 'name']),
            'summary' => $report->summary()->toArray(),
            'series' => $report->series(),
            'byCollector' => $report->byCollector(),
            'byAttendant' => $user->isAdmin() ? $report->byAttendant() : [],
            'comments' => $comments,
        ]);
    }
}
