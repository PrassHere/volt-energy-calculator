<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RiwayatRequest;
use App\Http\Resources\PerangkatResource;
use App\Models\Perangkat;
use App\Support\RekapPerangkat;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RiwayatController extends Controller
{
    /**
     * Menampilkan daftar rekap riwayat perangkat & hasil kalkulasi
     */
    public function index(RiwayatRequest $request): JsonResponse
    {
        $email  = $request->user()->email;
        $filter = $request->filter();

        $daftar = RekapPerangkat::daftar($email, $filter);
        $total  = RekapPerangkat::total($email, $filter);

        return response()->json([
            'sukses' => true,
            'data'   => [
                'items'      => PerangkatResource::collection($daftar->items()),
                'pagination' => [
                    'current_page' => $daftar->currentPage(),
                    'last_page'    => $daftar->lastPage(),
                    'per_page'     => $daftar->perPage(),
                    'total'        => $daftar->total(),
                    'from'         => $daftar->firstItem(),
                    'to'           => $daftar->lastItem(),
                ],
                'total'      => $total,
                'filter'     => $filter,
            ],
        ]);
    }

    /**
     * Ekspor data riwayat ke file CSV
     */
    public function ekspor(RiwayatRequest $request): StreamedResponse
    {
        $email  = $request->user()->email;
        $filter = $request->filter();

        $query = Perangkat::query()->where('email', $email);
        if (! empty($filter['q'])) {
            $kata = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filter['q']);
            $query->whereRaw("nama_perangkat LIKE ? ESCAPE '!'", ['%' . $kata . '%']);
        }
        if (! empty($filter['dari'])) {
            $query->where('tanggal_input', '>=', $filter['dari']);
        }
        if (! empty($filter['sampai'])) {
            $query->where('tanggal_input', '<=', $filter['sampai']);
        }

        $arah = $filter['arah'] === 'asc' ? 'asc' : 'desc';
        if ($filter['urut'] === 'biaya') {
            $query->orderByRaw("kwh * tarif_listrik {$arah}");
        } else {
            $query->orderBy(RekapPerangkat::URUTAN[$filter['urut']] ?? 'tanggal_input', $arah);
        }
        $perangkats = $query->orderByDesc('id_perangkat')->get();

        $namaFile = 'riwayat_perangkat_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$namaFile}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($perangkats) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'No',
                'Nama Perangkat',
                'Daya (Watt)',
                'Durasi Pemakaian (Jam/Hari)',
                'Konsumsi Harian (kWh)',
                'Konsumsi Bulanan (kWh)',
                'Tarif Listrik (Rp/kWh)',
                'Estimasi Biaya Bulanan (Rp)',
                'Tanggal Input',
            ], ';');

            foreach ($perangkats as $index => $item) {
                fputcsv($handle, [
                    $index + 1,
                    $item->nama_perangkat,
                    $item->daya,
                    $item->waktu_penggunaan,
                    $item->kwh,
                    $item->kwh_bulanan,
                    $item->tarif_listrik,
                    $item->biaya_bulanan,
                    $item->tanggal_input,
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
