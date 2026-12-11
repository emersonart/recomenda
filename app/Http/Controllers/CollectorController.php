<?php

namespace App\Http\Controllers;

use App\Enums\CollectorType;
use App\Enums\UserRole;
use App\Http\Requests\StoreCollectorRequest;
use App\Http\Requests\UpdateCollectorRequest;
use App\Models\Collector;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CollectorController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Organization $organization */
        $organization = $user->organization;

        $collectors = $organization->collectors()
            ->with('fixedAttendant:id,name,code')
            ->withCount('responses')
            ->latest()
            ->get()
            ->map(fn (Collector $collector): array => [
                'id' => $collector->id,
                'name' => $collector->name,
                'type' => $collector->type->value,
                'question' => $collector->question,
                'color' => $collector->color,
                'attendant_mode' => $collector->attendant_mode->value,
                'fixed_attendant_id' => $collector->fixed_attendant_id,
                'fixed_attendant_name' => $collector->fixedAttendant?->name,
                'token' => $collector->token,
                'public_url' => match ($collector->type) {
                    CollectorType::Link => url("/c/{$collector->token}"),
                    CollectorType::Kiosk => url("/t/{$collector->token}"),
                    CollectorType::Widget => null,
                },
                'script_url' => url('/widget/recomenda.js'),
                'active' => $collector->active,
                'responses_count' => $collector->responses_count,
            ]);

        $attendants = $organization->users()
            ->where('role', UserRole::Attendant)
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return Inertia::render('collectors/Index', [
            'collectors' => $collectors,
            'attendants' => $attendants,
        ]);
    }

    public function store(StoreCollectorRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Organization $organization */
        $organization = $user->organization;

        $organization->collectors()->create([
            ...$request->validated(),
            'active' => true,
        ]);

        return to_route('collectors.index')->with('toast', [
            'type' => 'success',
            'message' => 'Coletor criado com sucesso.',
        ]);
    }

    public function update(UpdateCollectorRequest $request, Collector $collector): RedirectResponse
    {
        $this->ensureBelongsToOrganization($request, $collector);

        $collector->update($request->validated());

        return to_route('collectors.index')->with('toast', [
            'type' => 'success',
            'message' => 'Coletor atualizado.',
        ]);
    }

    public function regenerateToken(Request $request, Collector $collector): RedirectResponse
    {
        $this->ensureBelongsToOrganization($request, $collector);

        $collector->update([
            'token' => Str::random(32),
        ]);

        return to_route('collectors.index')->with('toast', [
            'type' => 'success',
            'message' => 'Novo link do totem gerado.',
        ]);
    }

    private function ensureBelongsToOrganization(Request $request, Collector $collector): void
    {
        /** @var User $user */
        $user = $request->user();

        if ($collector->organization_id !== $user->organization_id) {
            abort(404);
        }
    }
}
