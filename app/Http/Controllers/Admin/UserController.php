<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Team;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private InvitationService $invitations)
    {
    }

    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::with('teams')->orderBy('name')->get(),
            'invitations' => Invitation::with('teams')->whereNull('accepted_at')->where('expires_at', '>', now())->latest()->get(),
            'teams' => Team::orderBy('name')->get(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function invite(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(array_map(fn ($r) => $r->value, UserRole::cases()))],
            'teams' => ['nullable', 'array'],
            'teams.*' => ['integer', Rule::exists('teams', 'id')],
        ]);

        $invitation = $this->invitations->invite(
            $data['email'],
            $data['role'],
            $data['teams'] ?? [],
            $request->user(),
        );

        return back()->with('status', "Η πρόσκληση στάλθηκε στο {$invitation->email}.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_map(fn ($r) => $r->value, UserRole::cases()))],
            'is_active' => ['nullable', 'boolean'],
            'can_self_assign' => ['nullable', 'boolean'],
            'teams' => ['nullable', 'array'],
            'teams.*' => ['integer', Rule::exists('teams', 'id')],
        ]);

        $admin = $request->user();
        $isSelf = $admin->id === $user->id;

        if ($isSelf && $data['role'] !== UserRole::Admin->value) {
            return back()->withErrors(['role' => 'Δεν μπορείτε να αφαιρέσετε τον δικό σας ρόλο διαχειριστή.']);
        }
        if ($isSelf && empty($data['is_active'])) {
            return back()->withErrors(['is_active' => 'Δεν μπορείτε να απενεργοποιήσετε τον δικό σας λογαριασμό.']);
        }

        $user->update([
            'role' => $data['role'],
            'is_active' => (bool) ($data['is_active'] ?? false),
            'can_self_assign' => (bool) ($data['can_self_assign'] ?? false),
        ]);
        $user->teams()->sync($data['teams'] ?? []);

        return back()->with('status', 'Ο χρήστης ενημερώθηκε.');
    }
}
