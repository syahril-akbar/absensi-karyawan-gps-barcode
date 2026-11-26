<?php

namespace App\Services;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class LogbookIntegrationService
{
    public function generateSsoLaunchUrl(User $user): string
    {
        $baseUrl = rtrim((string) config('services.logbook.url'), '/');
        $secret = (string) config('services.logbook.sso_secret');

        $payload = [
            'absensi_user_id' => (string) $user->id,
            'email' => (string) $user->email,
            'name' => (string) $user->name,
            'nip' => $user->nip ? (string) $user->nip : null,
            'phone' => $user->phone ? (string) $user->phone : null,
            'unit_name' => $user->division?->name,
            'absensi_group' => (string) ($user->group ?? 'user'),
            'nonce' => Str::random(32),
            'exp' => time() + 60,
        ];

        $encodedPayload = $this->base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_SLASHES));
        $signature = $this->base64UrlEncode(hash_hmac('sha256', $encodedPayload, $secret, true));

        return "{$baseUrl}/sso/callback?token={$encodedPayload}.{$signature}";
    }

    /**
     * @return array{ok: bool, can_checkout: bool, code: string, message: string, status: string, open_time: string, bypassed: bool}
     */
    public function checkDailyLogbookStatus(User $user, ?string $date = null): array
    {
        $tz = 'Asia/Makassar';
        $now = Carbon::now($tz);
        $targetDate = $date ?? $now->toDateString();
        $openTime = (string) config('services.logbook.open_time', '15:00');

        if ($this->isBypassEnabled()) {
            return [
                'ok' => true,
                'can_checkout' => true,
                'code' => 'BYPASSED_OUTAGE',
                'message' => 'Validasi logbook dilewati sementara oleh Admin (Mode Darurat).',
                'status' => 'bypassed',
                'open_time' => $openTime,
                'bypassed' => true,
            ];
        }

        if ($targetDate === $now->toDateString() && $now->format('H:i') < $openTime) {
            return [
                'ok' => true,
                'can_checkout' => false,
                'code' => 'CHECKOUT_TOO_EARLY',
                'message' => "Pengisian logbook dan absen keluar baru dibuka mulai pukul {$openTime} WITA.",
                'status' => 'locked_before_open_time',
                'open_time' => $openTime,
                'bypassed' => false,
            ];
        }

        $publicUrl = (string) config('services.logbook.url');
        $internalUrl = rtrim((string) config('services.logbook.internal_url', 'http://127.0.0.1'), '/');
        $internalToken = (string) config('services.logbook.internal_token', '');
        $host = (string) parse_url($publicUrl, PHP_URL_HOST);

        try {
            $response = Http::withHeaders([
                'Host' => $host,
                'X-Internal-Token' => $internalToken,
                'Accept' => 'application/json',
            ])
                ->connectTimeout(2)
                ->timeout(3)
                ->retry(1, 200)
                ->get("{$internalUrl}/api/internal/logbook-status", [
                    'absensi_user_id' => (string) $user->id,
                    'email' => (string) $user->email,
                    'date' => $targetDate,
                ]);

            if (! $response->successful()) {
                return $this->handleOutage($user, 'HTTP_'.$response->status(), $openTime);
            }

            $data = $response->json();

            if (! is_array($data)) {
                return $this->handleOutage($user, 'INVALID_JSON', $openTime);
            }

            return [
                'ok' => (bool) ($data['ok'] ?? true),
                'can_checkout' => (bool) ($data['can_checkout'] ?? false),
                'code' => (string) ($data['code'] ?? 'LOGBOOK_NOT_FOUND'),
                'message' => (string) ($data['message'] ?? 'Status logbook belum memenuhi syarat.'),
                'status' => (string) ($data['status'] ?? 'none'),
                'open_time' => (string) ($data['open_time'] ?? $openTime),
                'bypassed' => false,
            ];
        } catch (Throwable $e) {
            return $this->handleOutage($user, $e->getMessage(), $openTime);
        }
    }

    /**
     * @return array{ok: bool, can_checkout: bool, code: string, message: string, status: string, open_time: string, bypassed: bool}
     */
    private function handleOutage(User $user, string $reason, string $openTime): array
    {
        Log::warning('Logbook status check failed', [
            'user_id' => $user->id,
            'reason' => $reason,
        ]);

        if ($this->isBypassEnabled()) {
            return [
                'ok' => true,
                'can_checkout' => true,
                'code' => 'BYPASSED_OUTAGE',
                'message' => 'Validasi logbook dilewati sementara karena layanan logbook sedang gangguan.',
                'status' => 'bypassed',
                'open_time' => $openTime,
                'bypassed' => true,
            ];
        }

        return [
            'ok' => false,
            'can_checkout' => false,
            'code' => 'LOGBOOK_UNREACHABLE',
            'message' => 'Layanan logbook sedang tidak merespons (Kode: LB-503). Coba beberapa saat lagi atau hubungi Admin.',
            'status' => 'unreachable',
            'open_time' => $openTime,
            'bypassed' => false,
        ];
    }

    public function syncUserToLogbook(User $user, bool $isActive = true, bool $createIfMissing = false, ?string $firstAttendanceDate = null): void
    {
        $publicUrl = (string) config('services.logbook.url');
        $internalUrl = rtrim((string) config('services.logbook.internal_url', 'http://127.0.0.1'), '/');
        $internalToken = (string) config('services.logbook.internal_token', '');
        $host = (string) parse_url($publicUrl, PHP_URL_HOST);

        if ($internalToken === '' || $host === '') {
            return;
        }

        $user->loadMissing('division');

        try {
            Http::withHeaders([
                'Host' => $host,
                'X-Internal-Token' => $internalToken,
                'Accept' => 'application/json',
            ])
                ->connectTimeout(2)
                ->timeout(2)
                ->post("{$internalUrl}/api/internal/sync-user", [
                    'absensi_user_id' => (string) $user->id,
                    'name' => (string) $user->name,
                    'email' => (string) $user->email,
                    'phone' => $user->phone,
                    'nip' => $user->nip,
                    'unit_name' => $user->division?->name,
                    'absensi_group' => (string) ($user->group ?? 'user'),
                    'first_attendance_date' => $firstAttendanceDate,
                    'is_active' => $isActive,
                    'create_if_missing' => $createIfMissing,
                ]);
        } catch (Throwable $e) {
            Log::warning('Logbook user sync failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function syncUnitToLogbook(string $name, ?string $oldName = null, string $action = 'upsert'): void
    {
        $publicUrl = (string) config('services.logbook.url');
        $internalUrl = rtrim((string) config('services.logbook.internal_url', 'http://127.0.0.1'), '/');
        $internalToken = (string) config('services.logbook.internal_token', '');
        $host = (string) parse_url($publicUrl, PHP_URL_HOST);

        if ($internalToken === '' || $host === '') {
            return;
        }

        try {
            Http::withHeaders([
                'Host' => $host,
                'X-Internal-Token' => $internalToken,
                'Accept' => 'application/json',
            ])
                ->connectTimeout(2)
                ->timeout(2)
                ->post("{$internalUrl}/api/internal/sync-unit", [
                    'name' => $name,
                    'old_name' => $oldName,
                    'action' => $action,
                ]);
        } catch (Throwable $e) {
            Log::warning('Logbook unit sync failed', [
                'name' => $name,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function syncHolidaysToLogbook(): void
    {
        $publicUrl = (string) config('services.logbook.url');
        $internalUrl = rtrim((string) config('services.logbook.internal_url', 'http://127.0.0.1'), '/');
        $internalToken = (string) config('services.logbook.internal_token', '');
        $host = (string) parse_url($publicUrl, PHP_URL_HOST);

        if ($internalToken === '' || $host === '') {
            return;
        }

        $holidays = \App\Models\Holiday::query()
            ->orderBy('date')
            ->get(['name', 'date'])
            ->map(fn ($h) => [
                'name' => (string) $h->name,
                'date' => \Illuminate\Support\Carbon::parse($h->date)->toDateString(),
            ])
            ->values()
            ->all();

        try {
            Http::withHeaders([
                'Host' => $host,
                'X-Internal-Token' => $internalToken,
                'Accept' => 'application/json',
            ])
                ->connectTimeout(2)
                ->timeout(3)
                ->post("{$internalUrl}/api/internal/sync-holidays", [
                    'holidays' => $holidays,
                ]);
        } catch (Throwable $e) {
            Log::warning('Logbook holidays sync failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function isBypassEnabled(): bool
    {
        return Settings::getBool(
            'logbook.bypass_on_outage',
            (bool) config('services.logbook.bypass_on_outage', false)
        );
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
