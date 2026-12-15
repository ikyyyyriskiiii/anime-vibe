<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use App\Models\Ulasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UlasanController extends Controller
{
    public function store(Request $request, Anime $anime): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:10'],
            'tanggal_tonton' => ['nullable', 'date'],
            'komentar' => ['nullable', 'string', 'max:1000'],
            'foto_hasil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'rating.required' => 'Rating wajib diisi.',
            'rating.min' => 'Rating minimal 1.',
            'rating.max' => 'Rating maksimal 10.',
            'foto_hasil.image' => 'Foto harus berupa gambar.',
            'foto_hasil.mimes' => 'Format foto harus jpg, jpeg, png, atau webp.',
            'foto_hasil.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        if ($request->hasFile('foto_hasil')) {
            $data['foto_hasil'] = $request->file('foto_hasil')->store('ulasan', 'public');
        }

        $anime->ulasan()->create($data + ['user_id' => $request->user()->id]);

        return redirect()->route('anime.show', $anime)->with('success', 'Ulasan berhasil disimpan.');
    }

    public function edit(Ulasan $ulasan): View
    {
        Gate::authorize('kelola-ulasan', $ulasan);

        return view('ulasan.edit', compact('ulasan'));
    }

    public function update(Request $request, Ulasan $ulasan): RedirectResponse
    {
        Gate::authorize('kelola-ulasan', $ulasan);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:10'],
            'tanggal_tonton' => ['nullable', 'date'],
            'komentar' => ['nullable', 'string', 'max:1000'],
            'foto_hasil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'rating.required' => 'Rating wajib diisi.',
            'foto_hasil.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        if ($request->hasFile('foto_hasil')) {
            if ($ulasan->foto_hasil) {
                Storage::disk('public')->delete($ulasan->foto_hasil);
            }
            $data['foto_hasil'] = $request->file('foto_hasil')->store('ulasan', 'public');
        }

        $ulasan->update($data);

        return redirect()->route('anime.show', $ulasan->anime_id)->with('success', 'Ulasan berhasil diperbarui.');
    }

    public function destroy(Ulasan $ulasan): RedirectResponse
    {
        Gate::authorize('kelola-ulasan', $ulasan);

        $animeId = $ulasan->anime_id;
        if ($ulasan->foto_hasil) {
            Storage::disk('public')->delete($ulasan->foto_hasil);
        }
        $ulasan->delete();

        return redirect()->route('anime.show', $animeId)->with('success', 'Ulasan berhasil dihapus.');
    }
}
