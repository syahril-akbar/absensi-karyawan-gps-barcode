<?php

use App\Models\Attendance;
use App\Models\PushSubscription;
use App\Models\Shift;
use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Support\Carbon;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\postJson;

test('guest cannot manage push subscriptions', function () {
    postJson(route('push-subscriptions.store'), [])->assertUnauthorized();
    deleteJson(route('push-subscriptions.destroy'), [])->assertUnauthorized();
});

test('authenticated user can subscribe, reassign shared device, and unsubscribe', function () {
    $userA = User::factory()->create(['group' => 'user']);
    $userB = User::factory()->create(['group' => 'user']);

    $endpoint = 'https://fcm.googleapis.com/fcm/send/test-device-token-123';

    actingAs($userA);
    postJson(route('push-subscriptions.store'), [
        'endpoint' => $endpoint,
        'keys' => [
            'p256dh' => 'test-p256dh-key',
            'auth' => 'test-auth-token',
        ],
        'contentEncoding' => 'aes128gcm',
    ])->assertCreated();

    $this->assertDatabaseHas('push_subscriptions', [
        'user_id' => $userA->id,
        'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
    ]);

    // Same browser/device logged in by User B should reassign endpoint to User B
    actingAs($userB);
    postJson(route('push-subscriptions.store'), [
        'endpoint' => $endpoint,
        'keys' => [
            'p256dh' => 'test-p256dh-key',
            'auth' => 'test-auth-token',
        ],
    ])->assertCreated();

    expect(PushSubscription::where('endpoint_hash', PushSubscription::hashEndpoint($endpoint))->count())->toBe(1);
    $this->assertDatabaseHas('push_subscriptions', [
        'user_id' => $userB->id,
        'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
    ]);

    deleteJson(route('push-subscriptions.destroy'), [
        'endpoint' => $endpoint,
    ])->assertOk();

    $this->assertDatabaseMissing('push_subscriptions', [
        'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
    ]);
});

test('checkout reminder sends 10 minutes before shift end_time and is idempotent', function () {
    config([
        'webpush.vapid.public_key' => 'test-public-key',
        'webpush.vapid.private_key' => 'test-private-key',
        'webpush.reminder_minutes_before' => 10,
    ]);

    // Thursday, 15:50:00 (10 minutes before 16:00:00)
    $now = Carbon::create(2026, 12, 3, 15, 50, 0);
    Carbon::setTestNow($now);

    $shift = Shift::create([
        'name' => 'Reguler',
        'start_time' => '07:30:00',
        'end_time' => '16:00:00',
        'days' => [1, 2, 3, 4], // Senin-Kamis (Kamis = 4)
    ]);

    $userNeedsReminder = User::factory()->create(['group' => 'user']);
    $userAlreadyCheckedOut = User::factory()->create(['group' => 'user']);

    foreach ([$userNeedsReminder, $userAlreadyCheckedOut] as $idx => $u) {
        $endpoint = "https://fcm.googleapis.com/fcm/send/user-{$idx}";
        PushSubscription::create([
            'user_id' => $u->id,
            'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
            'endpoint' => $endpoint,
            'public_key' => 'pk',
            'auth_token' => 'auth',
            'content_encoding' => 'aes128gcm',
        ]);
    }

    $attendancePending = Attendance::create([
        'user_id' => $userNeedsReminder->id,
        'shift_id' => $shift->id,
        'date' => $now->toDateString(),
        'time_in' => '07:35:00',
        'time_out' => null,
        'status' => 'present',
    ]);

    Attendance::create([
        'user_id' => $userAlreadyCheckedOut->id,
        'shift_id' => $shift->id,
        'date' => $now->toDateString(),
        'time_in' => '07:32:00',
        'time_out' => '15:45:00',
        'status' => 'present',
    ]);

    $mock = Mockery::mock(WebPushService::class);
    $mock->shouldReceive('sendToSubscriptions')
        ->once()
        ->withArgs(function ($subs, $payload) use ($userNeedsReminder) {
            return $subs->count() === 1
                && $subs->first()->user_id === $userNeedsReminder->id
                && $payload['title'] === 'Pengingat Absen & Logbook'
                && str_contains($payload['body'], '10 menit lagi menuju jam pulang (16:00)')
                && str_contains($payload['body'], 'absen pulang dan isi logbook');
        })
        ->andReturn(1);

    app()->instance(WebPushService::class, $mock);

    artisan('attendance:send-checkout-reminders')->assertSuccessful();

    expect($attendancePending->fresh()->checkout_reminded_at)->not->toBeNull();

    // Running again in the same window must not send a duplicate notification
    artisan('attendance:send-checkout-reminders')->assertSuccessful();

    Carbon::setTestNow();
});

test('checkout reminder does not send too early or after shift end_time', function () {
    config([
        'webpush.vapid.public_key' => 'test-public-key',
        'webpush.vapid.private_key' => 'test-private-key',
        'webpush.reminder_minutes_before' => 10,
    ]);

    $shift = Shift::create([
        'name' => 'Reguler',
        'start_time' => '07:30:00',
        'end_time' => '16:00:00',
        'days' => [4],
    ]);

    $user = User::factory()->create(['group' => 'user']);
    $endpoint = 'https://fcm.googleapis.com/fcm/send/early-or-late';
    PushSubscription::create([
        'user_id' => $user->id,
        'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
        'endpoint' => $endpoint,
        'public_key' => 'pk',
        'auth_token' => 'auth',
        'content_encoding' => 'aes128gcm',
    ]);

    $attendance = Attendance::create([
        'user_id' => $user->id,
        'shift_id' => $shift->id,
        'date' => '2026-12-03',
        'time_in' => '07:30:00',
        'time_out' => null,
        'status' => 'present',
    ]);

    $mock = Mockery::mock(WebPushService::class);
    $mock->shouldNotReceive('sendToSubscriptions');
    app()->instance(WebPushService::class, $mock);

    // Too early: 15:49
    Carbon::setTestNow(Carbon::create(2026, 12, 3, 15, 49, 59));
    artisan('attendance:send-checkout-reminders')->assertSuccessful();

    // Past end_time: 16:00
    Carbon::setTestNow(Carbon::create(2026, 12, 3, 16, 0, 0));
    artisan('attendance:send-checkout-reminders')->assertSuccessful();

    expect($attendance->fresh()->checkout_reminded_at)->toBeNull();

    Carbon::setTestNow();
});
