<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AdminTipsController as WebAdminTipsController;
use App\Http\Controllers\Controller;
use App\Http\Resources\TipsHematEnergiResource;
use App\Models\TipsHematEnergi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminTipsController extends Controller
{
    /**
     * Tampilkan daftar tips untuk Admin (lengkap dengan filter)
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', $request->input('q', '')));
        $selectedCategory = trim((string) $request->input('category', $request->input('kategori', '')));

        $query = TipsHematEnergi::query();

        if ($search !== '') {
            $kata = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $query->where(function ($sub) use ($kata) {
                $sub->whereRaw("judul_tips LIKE ? ESCAPE '!'", ['%' . $kata . '%'])
                    ->orWhereRaw("konten LIKE ? ESCAPE '!'", ['%' . $kata . '%']);
            });
        }

        if ($selectedCategory !== '') {
            $query->where('kategori', $selectedCategory);
        }

        $tips = $query->orderByDesc('is_featured')->orderBy('id_tips')->get();

        return response()->json([
            'sukses' => true,
            'data'   => [
                'tips'              => TipsHematEnergiResource::collection($tips),
                'kategori_list'     => WebAdminTipsController::KATEGORI,
                'search'            => $search,
                'selected_category' => $selectedCategory,
            ],
        ]);
    }

    /**
     * Simpan tips baru
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'       => ['nullable', 'string', 'max:255'],
            'judul_tips'  => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'konten'      => ['nullable', 'string'],
            'category'    => ['nullable', 'string', 'max:100'],
            'kategori'    => ['nullable', 'string', 'max:100'],
            'savings'     => ['nullable', 'string', 'max:150'],
            'penghematan' => ['nullable', 'string', 'max:150'],
            'featured'    => ['nullable'],
            'is_featured' => ['nullable'],
        ]);

        $judul  = trim($data['title'] ?? $data['judul_tips'] ?? '');
        $konten = trim($data['description'] ?? $data['konten'] ?? '');

        if ($judul === '' || $konten === '') {
            return response()->json([
                'sukses' => false,
                'pesan'  => 'Judul tips dan deskripsi wajib diisi.',
                'errors' => [
                    'judul_tips' => ['Judul tips wajib diisi.'],
                    'konten'     => ['Deskripsi tips wajib diisi.'],
                ],
            ], 422);
        }

        $kategori    = $data['category'] ?? $data['kategori'] ?? null;
        $penghematan = $data['savings'] ?? $data['penghematan'] ?? null;
        $isFeatured  = $request->boolean('featured') || $request->boolean('is_featured');

        if ($isFeatured) {
            TipsHematEnergi::where('is_featured', true)->update(['is_featured' => false]);
        }

        $tip = TipsHematEnergi::create([
            'judul_tips'  => $judul,
            'konten'      => $konten,
            'kategori'    => $kategori,
            'penghematan' => $penghematan,
            'is_featured' => $isFeatured,
            'icon'        => 'lightbulb',
        ]);

        return response()->json([
            'sukses' => true,
            'pesan'  => 'Tips hemat energi "' . $judul . '" berhasil ditambahkan.',
            'data'   => new TipsHematEnergiResource($tip),
        ], 201);
    }

    /**
     * Tampilkan satu tips
     */
    public function show(TipsHematEnergi $tip): JsonResponse
    {
        return response()->json([
            'sukses' => true,
            'data'   => new TipsHematEnergiResource($tip),
        ]);
    }

    /**
     * Perbarui tips
     */
    public function update(Request $request, TipsHematEnergi $tip): JsonResponse
    {
        $data = $request->validate([
            'title'       => ['nullable', 'string', 'max:255'],
            'judul_tips'  => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'konten'      => ['nullable', 'string'],
            'category'    => ['nullable', 'string', 'max:100'],
            'kategori'    => ['nullable', 'string', 'max:100'],
            'savings'     => ['nullable', 'string', 'max:150'],
            'penghematan' => ['nullable', 'string', 'max:150'],
            'featured'    => ['nullable'],
            'is_featured' => ['nullable'],
        ]);

        $judul  = trim($data['title'] ?? $data['judul_tips'] ?? '');
        $konten = trim($data['description'] ?? $data['konten'] ?? '');

        if ($judul === '' || $konten === '') {
            return response()->json([
                'sukses' => false,
                'pesan'  => 'Judul tips dan deskripsi wajib diisi.',
                'errors' => [
                    'judul_tips' => ['Judul tips wajib diisi.'],
                    'konten'     => ['Deskripsi tips wajib diisi.'],
                ],
            ], 422);
        }

        $kategori    = $data['category'] ?? $data['kategori'] ?? null;
        $penghematan = $data['savings'] ?? $data['penghematan'] ?? null;
        $isFeatured  = $request->boolean('featured') || $request->boolean('is_featured');

        if ($isFeatured) {
            TipsHematEnergi::where('id_tips', '!=', $tip->id_tips)
                ->where('is_featured', true)
                ->update(['is_featured' => false]);
        }

        $tip->update([
            'judul_tips'  => $judul,
            'konten'      => $konten,
            'kategori'    => $kategori,
            'penghematan' => $penghematan,
            'is_featured' => $isFeatured,
        ]);

        return response()->json([
            'sukses' => true,
            'pesan'  => 'Tips hemat energi "' . $judul . '" berhasil diperbarui.',
            'data'   => new TipsHematEnergiResource($tip->fresh()),
        ]);
    }

    /**
     * Hapus tips
     */
    public function destroy(TipsHematEnergi $tip): JsonResponse
    {
        $judul = $tip->judul_tips;
        $tip->delete();

        return response()->json([
            'sukses' => true,
            'pesan'  => 'Tips "' . $judul . '" berhasil dihapus.',
        ]);
    }
}
