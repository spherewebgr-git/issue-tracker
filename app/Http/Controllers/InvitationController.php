<?php

namespace App\Http\Controllers;

use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(private InvitationService $invitations)
    {
    }

    public function show(string $token): View
    {
        $invitation = $this->invitations->findByToken($token);
        abort_if($invitation === null, 404);

        if (! $invitation->isUsable()) {
            return view('public.message', [
                'title' => 'Η πρόσκληση δεν είναι διαθέσιμη',
                'message' => 'Η πρόσκληση έχει λήξει ή έχει ήδη χρησιμοποιηθεί. Ζητήστε νέα πρόσκληση από τον διαχειριστή.',
            ]);
        }

        return view('auth.accept-invitation', ['invitation' => $invitation, 'token' => $token]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'confirmed', 'min:10'],
        ]);

        $user = $this->invitations->accept($token, $data);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('issues.index')->with('status', 'Ο λογαριασμός σας δημιουργήθηκε.');
    }
}
