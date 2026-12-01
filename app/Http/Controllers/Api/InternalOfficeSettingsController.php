<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternalOfficeSettingsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $expectedToken = (string) config('services.logbook.internal_token', '');
        $providedToken = (string) $request->header('X-Internal-Token', '');

        if ($expectedToken === '' || $providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            return response()->json(['ok' => false, 'code' => 'UNAUTHORIZED'], 401);
        }

        return response()->json([
            'ok' => true,
            'office' => [
                'kementerian' => (string) Settings::get('office.kementerian', Settings::DEFAULTS['office.kementerian']),
                'eselon1' => (string) Settings::get('office.eselon1', Settings::DEFAULTS['office.eselon1']),
                'nama' => (string) Settings::get('office.nama', Settings::DEFAULTS['office.nama']),
                'alamat' => (string) Settings::get('office.alamat', Settings::DEFAULTS['office.alamat']),
                'kota' => (string) Settings::get('office.kota', Settings::DEFAULTS['office.kota']),
                'penandatangan_jabatan' => (string) Settings::get('office.penandatangan_jabatan', Settings::DEFAULTS['office.penandatangan_jabatan']),
                'penandatangan_nama' => (string) Settings::get('office.penandatangan_nama', ''),
                'penandatangan_nip' => (string) Settings::get('office.penandatangan_nip', ''),
            ],
        ]);
    }
}
