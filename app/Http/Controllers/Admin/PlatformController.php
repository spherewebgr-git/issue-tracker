<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Platform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformController extends Controller
{
    public function index(): View
    {
        return view('admin.platforms.index', ['platforms' => Platform::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:platforms,name']]);
        Platform::create($data + ['is_active' => true]);

        return back()->with('status', 'Η πλατφόρμα προστέθηκε.');
    }

    public function toggle(Platform $platform): RedirectResponse
    {
        if ($platform->is_active && Platform::where('is_active', true)->count() === 1) {
            return back()->withErrors(['platform' => 'Πρέπει να μένει τουλάχιστον μία ενεργή πλατφόρμα.']);
        }

        $platform->update(['is_active' => ! $platform->is_active]);

        return back()->with('status', 'Η κατάσταση της πλατφόρμας άλλαξε.');
    }
}
