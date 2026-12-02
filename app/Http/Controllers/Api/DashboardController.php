<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HasilKalkulasi;
use App\Models\Perangkat;
use App\Support\Format;
use App\Support\TrenDummy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Mengambil statistik dashboard dan data grafik tren
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $email = $user->email;

        // 1) Statistik dari tabel perangkats
        $statistik = Perangkat::statistik($email);

        // 2) Estimasi biaya bulanan dari hasil kalkulasi / perangkat
        $biayaBulanan = HasilKalkulasi::biayaPeriode($email, HasilKalkulasi::periodeBulan())
            ?? $statistik['biaya_bulanan'];

        // 3) Data grafik tren
        $tren = TrenDummy::untuk($statistik['kwh_harian'], $email);

        // 4) Ringkasan kartu
        $kartu = [
            'total_perangkat'       => $statistik['total_perangkat'],
            'kwh_harian'            => $statistik['kwh_harian'],
            'kwh_bulanan'           => $statistik['kwh_bulanan'],
            'biaya_bulanan'         => $biayaBulanan,
            'teks_total_perangkat'  => Format::angka($statistik['total_perangkat']),
            'teks_kwh_bulanan'      => Format::kwh($statistik['kwh_bulanan']),
            'teks_biaya_bulanan'    => Format::rupiah($biayaBulanan),
        ];

        return response()->json([
            'sukses' => true,
            'data'   => [
                'kartu'     => $kartu,
                'tren'      => $tren,
                'kosong'    => $statistik['total_perangkat'] === 0,
                'akun_demo' => $email === config('dashboard.email_demo'),
                'is_admin'  => $user->isAdmin(),
            ],
        ]);
    }
}
