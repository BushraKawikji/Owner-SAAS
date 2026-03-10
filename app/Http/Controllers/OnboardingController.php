<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function show(): View
    {
        return view('owner.onboarding.select');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'business_structure' => ['required', 'in:single,multi'],
            'branch_range' => ['required_if:business_structure,multi', 'nullable', 'in:5-10,10-30,30-60,60-100,100+'],
        ]);

        $user = $request->user();
        $user->business_structure = $request->business_structure;
        $user->branch_range = $request->business_structure === 'multi' ? $request->branch_range : null;
        $user->save();

        return redirect()->route('dashboard');
    }
}
