<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DocumentResource;
use App\Support\ExpiryStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentSummaryController extends Controller
{
    /**
     * Ringkasan dokumen aktif untuk dashboard.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = today()->toDateString();
        $soonLimit = today()->addDays(ExpiryStatus::EXPIRING_SOON_DAYS)->toDateString();

        // date() membandingkan bagian tanggalnya saja, sehingga nilai tersimpan
        // yang masih membawa jam tidak membuat batas rentang meleset satu hari.
        $row = $user->documents()
            ->where('status', 'active')
            ->selectRaw(
                'COUNT(*) AS total,
                 SUM(CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END) AS no_expiry,
                 SUM(CASE WHEN date(expiry_date) < ? THEN 1 ELSE 0 END) AS expired,
                 SUM(CASE WHEN date(expiry_date) BETWEEN ? AND ? THEN 1 ELSE 0 END) AS expiring_soon,
                 SUM(CASE WHEN date(expiry_date) > ? THEN 1 ELSE 0 END) AS valid',
                [$today, $today, $soonLimit, $soonLimit]
            )
            ->first();

        // Dokumen yang sudah lewat dan yang segera habis, yang paling mendesak lebih dulu
        $upcoming = $user->documents()
            ->with('category')
            ->where('status', 'active')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', $soonLimit)
            ->orderBy('expiry_date')
            ->limit(10)
            ->get();

        return response()->json([
            'data' => [
                'expiring_soon_days' => ExpiryStatus::EXPIRING_SOON_DAYS,
                'counts' => [
                    'total' => (int) ($row->total ?? 0),
                    'expired' => (int) ($row->expired ?? 0),
                    'expiring_soon' => (int) ($row->expiring_soon ?? 0),
                    'valid' => (int) ($row->valid ?? 0),
                    'no_expiry' => (int) ($row->no_expiry ?? 0),
                ],
                'upcoming' => DocumentResource::collection($upcoming),
            ],
        ]);
    }
}