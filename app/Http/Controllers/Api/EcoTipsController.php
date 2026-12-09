<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TipsHematEnergiResource;
use App\Models\TipsHematEnergi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EcoTipsController extends Controller
{
    /**
     * Mengambil daftar tips hemat energi (dengan fitur pencarian)
     */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $kategori = trim((string) $request->input('kategori', ''));

        $query = TipsHematEnergi::query();

        if ($q !== '') {
            $kata = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
            $query->where(function ($sub) use ($kata) {
                $sub->whereRaw("judul_tips LIKE ? ESCAPE '!'", ['%' . $kata . '%'])
                    ->orWhereRaw("konten LIKE ? ESCAPE '!'", ['%' . $kata . '%'])
                    ->orWhereRaw("kategori LIKE ? ESCAPE '!'", ['%' . $kata . '%']);
            });
        }

        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }

        $tips = $query->orderByDesc('is_featured')->orderBy('id_tips')->get();

        $featured = $tips->firstWhere('is_featured', true) ?? $tips->first();

        return response()->json([
            'sukses' => true,
            'data'   => [
                'featured' => $featured ? new TipsHematEnergiResource($featured) : null,
                'tips'     => TipsHematEnergiResource::collection($tips),
            ],
        ]);
    }
}
