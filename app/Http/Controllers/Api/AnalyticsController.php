<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AnalisisEnergi;
use App\Support\TrenDummy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    /**
     * Mengambil data analitik konsumsi energi, alokasi perangkat, dan tren
     */
    public function index(Request $request): JsonResponse
    {
        $email = $request->user()->email;

        $ringkasan = AnalisisEnergi::ringkasan($email);
        $alokasi   = AnalisisEnergi::alokasiPerangkat($email);
        $tren      = TrenDummy::untuk($ringkasan['kwh_harian'], $email);

        return response()->json([
            'sukses' => true,
            'data'   => [
                'ringkasan' => $ringkasan,
                'alokasi'   => $alokasi,
                'tren'      => $tren,
                'kosong'    => $ringkasan['total_perangkat'] === 0,
            ],
        ]);
    }
}
