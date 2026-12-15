<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RakResource;
use App\Models\Rak;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RakApiController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return RakResource::collection(
            Rak::with('user')->withCount('anime')->orderBy('nama_rak')->get()
        );
    }

    public function show(Rak $rak): RakResource
    {
        $rak->load(['user', 'anime'])->loadCount('anime');

        return new RakResource($rak);
    }
}
