<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePerangkatRequest;
use App\Http\Requests\UpdatePerangkatRequest;
use App\Http\Resources\PerangkatResource;
use App\Models\HasilKalkulasi;
use App\Models\Perangkat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PerangkatController extends Controller
{
    /**
     * Menampilkan daftar perangkat milik pengguna yang sedang login
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perangkats = Perangkat::where('email', $request->user()->email)
            ->orderByDesc('id_perangkat')
            ->get();

        return PerangkatResource::collection($perangkats);
    }

    /**
     * Tambah perangkat baru
     */
    public function store(StorePerangkatRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $daya = (float) $data['daya'];
        $jam  = (float) $data['waktu_penggunaan'];

        $perangkat = DB::transaction(function () use ($user, $data, $daya, $jam) {
            $p = Perangkat::create([
                'email'            => $user->email,
                'nama_perangkat'   => $data['nama_perangkat'],
                'daya'             => $daya,
                'waktu_penggunaan' => $jam,
                'tarif_listrik'    => (float) $data['tarif_listrik'],
                'kwh'              => Perangkat::hitungKwh($daya, $jam),
                'tanggal_input'    => Carbon::today()->toDateString(),
            ]);

            HasilKalkulasi::hitungUlang($user->email);

            return $p;
        });

        return response()->json([
            'sukses' => true,
            'pesan'  => 'Perangkat "' . $perangkat->nama_perangkat . '" berhasil disimpan.',
            'data'   => new PerangkatResource($perangkat),
        ], 201);
    }

    /**
     * Ambil rincian satu perangkat
     */
    public function show(Request $request, Perangkat $perangkat): JsonResponse
    {
        if ($perangkat->email !== $request->user()->email) {
            return response()->json([
                'sukses' => false,
                'pesan'  => 'Anda tidak memiliki hak akses untuk perangkat ini.',
            ], 403);
        }

        return response()->json([
            'sukses' => true,
            'data'   => new PerangkatResource($perangkat),
        ]);
    }

    /**
     * Perbarui data perangkat
     */
    public function update(UpdatePerangkatRequest $request, Perangkat $perangkat): JsonResponse
    {
        $data = $request->validated();
        $daya = (float) $data['daya'];
        $jam  = (float) $data['waktu_penggunaan'];

        DB::transaction(function () use ($request, $perangkat, $data, $daya, $jam) {
            $perangkat->update([
                'nama_perangkat'   => $data['nama_perangkat'],
                'daya'             => $daya,
                'waktu_penggunaan' => $jam,
                'tarif_listrik'    => (float) $data['tarif_listrik'],
                'kwh'              => Perangkat::hitungKwh($daya, $jam),
            ]);

            HasilKalkulasi::hitungUlang($request->user()->email);
        });

        return response()->json([
            'sukses' => true,
            'pesan'  => 'Perangkat "' . $perangkat->nama_perangkat . '" berhasil diperbarui.',
            'data'   => new PerangkatResource($perangkat->fresh()),
        ]);
    }

    /**
     * Hapus perangkat
     */
    public function destroy(Request $request, Perangkat $perangkat): JsonResponse
    {
        if ($perangkat->email !== $request->user()->email) {
            return response()->json([
                'sukses' => false,
                'pesan'  => 'Anda tidak memiliki hak akses untuk perangkat ini.',
            ], 403);
        }

        $nama  = $perangkat->nama_perangkat;
        $email = $request->user()->email;

        DB::transaction(function () use ($perangkat, $email) {
            HasilKalkulasi::where('id_perangkat', $perangkat->id_perangkat)->delete();
            $perangkat->delete();
            HasilKalkulasi::hitungUlang($email);
        });

        return response()->json([
            'sukses' => true,
            'pesan'  => 'Perangkat "' . $nama . '" berhasil dihapus.',
        ]);
    }
}
