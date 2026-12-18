<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use App\Models\Ulasan;
use App\Support\BerkasPublik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UlasanController extends Controller
{
    public function store(Request $request, Anime $anime): RedirectResponse
    {
        if ($anime->ulasan()->where('user_id', $request->user()->id)->exists()) {
            return redirect()->route('anime.show', $anime)
                ->with('error', 'Anda sudah menulis ulasan untuk anime ini. Silakan edit ulasan yang ada.');
        }

        $data = $this->validasiUlasan($request);

        if ($request->hasFile('foto_hasil')) {
            $data['foto_hasil'] = BerkasPublik::simpan($request->file('foto_hasil'), BerkasPublik::FOLDER_ULASAN);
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

        $data = $this->validasiUlasan($request);

        $fotoLama = $ulasan->foto_hasil;
        $fotoBaru = null;
        if ($request->hasFile('foto_hasil')) {
            // Simpan file baru dulu; file lama baru dihapus setelah update sukses.
            $fotoBaru = BerkasPublik::simpan($request->file('foto_hasil'), BerkasPublik::FOLDER_ULASAN);
            $data['foto_hasil'] = $fotoBaru;
        }

        $ulasan->update($data);
        if ($fotoBaru !== null) {
            BerkasPublik::hapusPath($fotoLama, BerkasPublik::FOLDER_ULASAN);
        }

        return redirect()->route('anime.show', $ulasan->anime_id)->with('success', 'Ulasan berhasil diperbarui.');
    }

    /** Validasi dan sanitasi input ulasan untuk store dan update. */
    private function validasiUlasan(Request $request): array
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:10'],
            'tanggal_tonton' => ['nullable', 'date'],
            'komentar' => ['nullable', 'string', 'max:1000'],
            'foto_hasil' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', $this->fileTidakKosong('File foto kosong atau tidak terbaca.')],
        ], [
            'rating.required' => 'Rating wajib diisi.',
            'rating.integer' => 'Rating harus berupa angka.',
            'rating.min' => 'Rating minimal 1.',
            'rating.max' => 'Rating maksimal 10.',
            'tanggal_tonton.date' => 'Format tanggal tonton tidak valid.',
            'komentar.max' => 'Komentar maksimal 1000 karakter.',
            'foto_hasil.file' => 'Foto harus berupa file yang valid.',
            'foto_hasil.image' => 'Foto harus berupa gambar.',
            'foto_hasil.mimes' => 'Format foto harus jpg, jpeg, png, atau webp.',
            'foto_hasil.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        if (isset($data['komentar'])) {
            $data['komentar'] = trim(strip_tags($data['komentar']));
        }

        return $data;
    }

    public function destroy(Ulasan $ulasan): RedirectResponse
    {
        Gate::authorize('kelola-ulasan', $ulasan);

        $animeId = $ulasan->anime_id;
        BerkasPublik::hapusPath($ulasan->foto_hasil, BerkasPublik::FOLDER_ULASAN);
        $ulasan->delete();

        return redirect()->route('anime.show', $animeId)->with('success', 'Ulasan berhasil dihapus.');
    }

    /** Tolak file kosong (0 byte) walau ekstensi/MIME-nya tampak sesuai. */
    private function fileTidakKosong(string $pesan): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($pesan): void {
            if ($value instanceof UploadedFile && $value->getSize() === 0) {
                $fail($pesan);
            }
        };
    }
}
