<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InternalProfileSyncController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $expectedToken = (string) config('services.logbook.internal_token', '');
        $providedToken = (string) $request->header('X-Internal-Token', '');

        if ($expectedToken === '' || $providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            return response()->json(['ok' => false, 'code' => 'UNAUTHORIZED'], 401);
        }

        $absensiUserId = trim((string) $request->input('absensi_user_id', ''));
        if ($absensiUserId === '') {
            return response()->json(['ok' => false, 'code' => 'MISSING_IDENTIFIER'], 422);
        }

        $user = User::query()->find($absensiUserId);
        if ($user === null) {
            return response()->json(['ok' => true, 'synced' => false, 'reason' => 'USER_NOT_FOUND']);
        }

        $name = trim((string) $request->input('name', ''));
        $email = trim((string) $request->input('email', ''));

        if ($name !== '') {
            $user->name = $name;
        }
        if ($email !== '' && ! User::query()->where('email', $email)->where('id', '!=', $user->id)->exists()) {
            $user->email = $email;
        }
        if ($request->has('phone')) {
            $phone = trim((string) ($request->input('phone') ?? ''));
            if ($phone === '' || ! User::query()->where('phone', $phone)->where('id', '!=', $user->id)->exists()) {
                $user->phone = $phone !== '' ? $phone : null;
            }
        }
        if ($request->has('nip')) {
            $nip = trim((string) ($request->input('nip') ?? ''));
            if ($nip === '' || ! User::query()->where('nip', $nip)->where('id', '!=', $user->id)->exists()) {
                $user->nip = $nip !== '' ? $nip : null;
            }
        }
        if ($request->has('gender')) {
            $user->gender = match ($request->input('gender')) {
                'L', 'male' => 'male',
                'P', 'female' => 'female',
                default => null,
            };
        }
        if ($request->has('birth_place')) {
            $birthPlace = trim((string) ($request->input('birth_place') ?? ''));
            $user->birth_place = $birthPlace !== '' ? $birthPlace : null;
        }
        if ($request->has('birth_date')) {
            $birthDate = trim((string) ($request->input('birth_date') ?? ''));
            $user->birth_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate) === 1 ? $birthDate : null;
        }
        if ($request->has('address')) {
            $address = trim((string) ($request->input('address') ?? ''));
            $user->address = $address !== '' ? $address : null;
        }

        $photoDisk = config('jetstream.profile_photo_disk', 'public');
        if ($request->boolean('remove_avatar')) {
            if ($user->profile_photo_path && Storage::disk($photoDisk)->exists($user->profile_photo_path)) {
                Storage::disk($photoDisk)->delete($user->profile_photo_path);
            }
            $user->profile_photo_path = null;
        } elseif ($request->filled('avatar_base64')) {
            $raw = base64_decode((string) $request->input('avatar_base64'), true);
            $ext = strtolower((string) $request->input('avatar_extension', 'jpg'));
            if (is_string($raw) && $raw !== '' && in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                if ($user->profile_photo_path && Storage::disk($photoDisk)->exists($user->profile_photo_path)) {
                    Storage::disk($photoDisk)->delete($user->profile_photo_path);
                }
                $path = 'profile-photos/'.Str::uuid().'.'.$ext;
                Storage::disk($photoDisk)->put($path, $raw);
                $user->profile_photo_path = $path;
            }
        }

        $user->save();

        return response()->json([
            'ok' => true,
            'synced' => true,
            'user_id' => $user->id,
        ]);
    }
}
