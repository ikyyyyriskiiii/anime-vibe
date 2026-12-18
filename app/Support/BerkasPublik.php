<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Operasi file upload publik (disk "public", symlink public/storage).
 *
 * Aturan:
 * - nama file selalu hash acak dari Laravel store(), bukan nama asli pengguna;
 * - penghapusan hanya untuk file di folder milik aplikasi (posters/, ulasan/);
 * - URL remote (host lain) tidak pernah dihapus.
 */
class BerkasPublik
{
    public const DISK = 'public';

    public const FOLDER_POSTER = 'posters';

    public const FOLDER_ULASAN = 'ulasan';

    /** Simpan upload ke disk public dan kembalikan path relatifnya. */
    public static function simpan(UploadedFile $file, string $folder): string
    {
        return $file->store($folder, self::DISK);
    }

    /** URL publik absolut untuk path relatif di disk public. */
    public static function url(string $path): string
    {
        return asset('storage/'.ltrim($path, '/'));
    }

    /**
     * Path relatif disk public bila URL benar-benar milik storage aplikasi
     * (host cocok dengan APP_URL/host request dan berada di folder yang dikelola).
     */
    public static function pathDariUrl(?string $url, string $folder): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        $pathUrl = parse_url($url, PHP_URL_PATH);
        if (! is_string($pathUrl)) {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (is_string($host) && $host !== '' && ! in_array(strtolower($host), self::hostAplikasi(), true)) {
            return null;
        }

        if (! str_starts_with($pathUrl, '/storage/')) {
            return null;
        }

        return self::pathValid(rawurldecode(substr($pathUrl, strlen('/storage/'))), $folder);
    }

    /** Hapus file lama dari path relatif, hanya bila di folder milik aplikasi. */
    public static function hapusPath(?string $path, string $folder): void
    {
        $path = self::pathValid($path, $folder);
        if ($path !== null) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /** Hapus file lama dari URL absolut, hanya bila URL menunjuk storage aplikasi. */
    public static function hapusUrl(?string $url, string $folder): void
    {
        $path = self::pathDariUrl($url, $folder);
        if ($path !== null) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /** Validasi path relatif: harus di dalam folder, tanpa traversal. */
    public static function pathValid(?string $path, string $folder): ?string
    {
        $path = ltrim((string) $path, '/');
        if ($path === '' || str_contains($path, '..') || str_contains($path, '\\')) {
            return null;
        }

        if (! str_starts_with($path, $folder.'/') || str_ends_with($path, '/')) {
            return null;
        }

        return $path;
    }

    /** @return array<int, string> */
    private static function hostAplikasi(): array
    {
        $hosts = [];

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($appHost) && $appHost !== '') {
            $hosts[] = strtolower($appHost);
        }

        if (app()->bound('request')) {
            $requestHost = request()->getHost();
            if ($requestHost !== '') {
                $hosts[] = strtolower($requestHost);
            }
        }

        return array_values(array_unique($hosts));
    }
}
