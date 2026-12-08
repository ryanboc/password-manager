<?php

namespace App\Http\Controllers;

use App\Models\Password;
use Illuminate\Http\Request;

class PasswordController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $passwords = Password::ownedBy(auth()->id())->latest()->get(['id', 'site_name', 'username']);

        return view('passwords.index', compact('passwords'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('passwords.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:4096'],
        ]);

        $request->user()->passwords()->create([
            'site_name' => $request->string('site_name')->toString(),
            'username' => $request->string('username')->toString(),
            'password' => $request->string('password')->toString(),
        ]);

        return redirect()->route('passwords.index')->with('success', 'Password saved securely.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $password = $this->ownedPassword($id);

        return view('passwords.edit', compact('password'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'max:4096'],
        ]);

        $password = $this->ownedPassword($id);
        $attributes = ['site_name' => $validated['site_name'], 'username' => $validated['username']];
        if (filled($validated['password'] ?? null)) {
            $attributes['password'] = $validated['password'];
        }
        $password->update($attributes);

        return redirect()->route('passwords.index')->with('success', 'Password updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $password = $this->ownedPassword($id);
        $password->delete();

        return redirect()->route('passwords.index')->with('success', 'Password deleted successfully.');
    }

    public function reveal(Request $request, string $id)
    {
        $passwordEntry = $this->ownedPassword($id);

        return response()->json([
            'password' => $passwordEntry->password,
        ])->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function ownedPassword(string $id): Password
    {
        return Password::ownedBy(auth()->id())->findOrFail($id);
    }
}
