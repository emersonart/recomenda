<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreAttendantRequest;
use App\Http\Requests\UpdateAttendantRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AttendantController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Organization $organization */
        $organization = $user->organization;

        $attendants = $organization->users()
            ->where('role', UserRole::Attendant)
            ->latest()
            ->get(['id', 'name', 'email', 'code', 'active', 'created_at']);

        return Inertia::render('attendants/Index', [
            'attendants' => $attendants,
        ]);
    }

    public function store(StoreAttendantRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Organization $organization */
        $organization = $user->organization;

        $organization->users()->create([
            ...$request->validated(),
            'role' => UserRole::Attendant,
            'active' => true,
            'email_verified_at' => now(),
        ]);

        return to_route('attendants.index')->with('toast', [
            'type' => 'success',
            'message' => 'Atendente cadastrado com sucesso.',
        ]);
    }

    public function update(UpdateAttendantRequest $request, User $attendant): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($attendant->organization_id !== $user->organization_id || ! $attendant->isAttendant()) {
            abort(404);
        }

        $validated = $request->validated();

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $attendant->update($validated);

        return to_route('attendants.index')->with('toast', [
            'type' => 'success',
            'message' => 'Atendente atualizado.',
        ]);
    }
}
