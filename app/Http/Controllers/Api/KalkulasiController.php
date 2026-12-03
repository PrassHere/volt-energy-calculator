<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\HitungKalkulasiRequest;
use App\Http\Requests\SimpanKalkulasiRequest;
use App\Models\HasilKalkulasi;
use App\Support\Format;
use App\Support\KalkulatorEnergi;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class KalkulasiController extends Controller
{
    /**
     * KF-04: Hitung konsumsi kWh dan biaya (harian, mingguan, bulanan)
     */
    public function hitung(HitungKalkulasiRequest $request): JsonResponse
    {
        $hasil = KalkulatorEnergi::hitung(
            (float) $request->validated('daya'),
            (float) $request->validated('waktu_penggunaan'),
            (float) $request->validated('tarif_listrik'),
        );

        return response()->json([
            'sukses' => true,
            'data'   => [
                'kwh'   => $hasil['kwh'],
                'biaya' => $hasil['biaya'],
                'teks'  => [
                    'kwh_harian'     => Format::kwh($hasil['kwh']['harian'], 2),
                    'kwh_mingguan'   => Format::kwh($hasil['kwh']['mingguan'], 2),
                    'kwh_bulanan'    => Format::kwh($hasil['kwh']['bulanan'], 2),
                    'biaya_harian'   => Format::rupiah($hasil['biaya']['harian']),
                    'biaya_mingguan' => Format::rupiah($hasil['biaya']['mingguan']),
                    'biaya_bulanan'  => Format::rupiah($hasil['biaya']['bulanan']),
                ],
            ],
        ]);
    }

    /**
     * KF-05: Hitung ulang dan simpan hasil kalkulasi bulan ini ke database
     */
    public function simpan(SimpanKalkulasiRequest $request): JsonResponse
    {
        $email   = $request->user()->email;
        $periode = HasilKalkulasi::periodeBulan();

        $jumlah = DB::transaction(fn () => HasilKalkulasi::hitungUlang($email, $periode));
        $total  = HasilKalkulasi::biayaPeriode($email, $periode);

        return response()->json([
            'sukses' => true,
            'pesan'  => 'Hasil kalkulasi berhasil disimpan.',
            'data'   => [
                'periode'          => $periode,
                'jumlah_perangkat' => $jumlah,
                'total_biaya'      => (float) $total,
                'teks_total_biaya' => Format::rupiah($total),
            ],
        ]);
    }
}
