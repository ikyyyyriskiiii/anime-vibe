<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use App\Models\Rak;
use App\Models\Ulasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RakController extends Controller
{
    public function index(): View
    {
        $rak = Rak::with('user')->withCount('anime')->where('user_id', auth()->id())->latest()->get();

        return view('rak.index', compact('rak'));
    }

    public function create(): View
    {
        return view('rak.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_rak' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ], [
            'nama_rak.required' => 'Nama rak wajib diisi.',
            'nama_rak.max' => 'Nama rak maksimal 120 karakter.',
        ]);

        $request->user()->rak()->create($data);

        return redirect()->route('rak.index')->with('success', 'Rak berhasil dibuat.');
    }

    public function edit(Rak $rak): View
    {
        Gate::authorize('kelola-rak', $rak);

        return view('rak.edit', compact('rak'));
    }

    public function update(Request $request, Rak $rak): RedirectResponse
    {
        Gate::authorize('kelola-rak', $rak);

        $data = $request->validate([
            'nama_rak' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ], [
            'nama_rak.required' => 'Nama rak wajib diisi.',
        ]);

        $rak->update($data);

        return redirect()->route('rak.index')->with('success', 'Rak berhasil diperbarui.');
    }

    public function destroy(Rak $rak): RedirectResponse
    {
        Gate::authorize('kelola-rak', $rak);

        $rak->delete();

        return redirect()->route('rak.index')->with('success', 'Rak berhasil dihapus.');
    }
}
