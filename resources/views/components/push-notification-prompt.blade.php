@if (\App\Support\Settings::getBool('pwa.enabled') && ! empty(config('webpush.vapid.public_key')))
  <div
    id="push-notification-card"
    class="hidden rounded-xl border border-indigo-200 bg-indigo-50/70 p-4 dark:border-indigo-800/60 dark:bg-indigo-950/30"
  >
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0 flex-1">
        <p class="text-sm font-semibold text-gray-900 dark:text-white">
          Pengingat Absen & Logbook
        </p>
        <p id="push-status-text" class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">
          Dapatkan notifikasi {{ config('webpush.reminder_minutes_before', 10) }} menit sebelum jam pulang untuk absen pulang dan mengisi logbook.
        </p>
      </div>
      <div class="shrink-0">
        <button
          id="push-toggle-btn"
          type="button"
          class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
        >
          Aktifkan
        </button>
      </div>
    </div>
  </div>

  @pushOnce('scripts')
    <script>
      (function () {
        const card = document.getElementById('push-notification-card');
        const btn = document.getElementById('push-toggle-btn');
        const statusText = document.getElementById('push-status-text');
        if (!card || !btn || !statusText) return;

        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
          return;
        }

        const vapidPublicKey = @json(config('webpush.vapid.public_key'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const storeUrl = @json(route('push-subscriptions.store'));
        const destroyUrl = @json(route('push-subscriptions.destroy'));
        const minutesBefore = @json((int) config('webpush.reminder_minutes_before', 10));

        function urlBase64ToUint8Array(base64String) {
          const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
          const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
          const rawData = window.atob(base64);
          const outputArray = new Uint8Array(rawData.length);
          for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
          }
          return outputArray;
        }

        async function syncUi() {
          card.classList.remove('hidden');

          if (Notification.permission === 'denied') {
            statusText.textContent = 'Izin notifikasi diblokir browser. Aktifkan izin notifikasi di pengaturan browser Anda.';
            btn.textContent = 'Diblokir';
            btn.disabled = true;
            return;
          }

          const reg = await navigator.serviceWorker.ready;
          const sub = await reg.pushManager.getSubscription();

          if (sub) {
            statusText.textContent = `Pengingat aktif: notifikasi absen pulang & logbook dikirim ${minutesBefore} menit sebelum jam pulang.`;
            btn.textContent = 'Nonaktifkan';
            btn.classList.remove('bg-indigo-600', 'hover:bg-indigo-700');
            btn.classList.add('bg-gray-600', 'hover:bg-gray-700');
          } else {
            statusText.textContent = `Dapatkan notifikasi ${minutesBefore} menit sebelum jam pulang untuk absen pulang dan mengisi logbook.`;
            btn.textContent = 'Aktifkan';
            btn.classList.remove('bg-gray-600', 'hover:bg-gray-700');
            btn.classList.add('bg-indigo-600', 'hover:bg-indigo-700');
          }
          btn.disabled = false;
        }

        btn.addEventListener('click', async () => {
          btn.disabled = true;
          try {
            const reg = await navigator.serviceWorker.ready;
            const existing = await reg.pushManager.getSubscription();

            if (existing) {
              await fetch(destroyUrl, {
                method: 'DELETE',
                headers: {
                  'Content-Type': 'application/json',
                  'X-CSRF-TOKEN': csrfToken,
                  'Accept': 'application/json',
                },
                body: JSON.stringify({ endpoint: existing.endpoint }),
              });
              await existing.unsubscribe();
            } else {
              const permission = await Notification.requestPermission();
              if (permission !== 'granted') {
                await syncUi();
                return;
              }

              const sub = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
              });

              const json = sub.toJSON();
              const encoding = (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings[0]) || 'aes128gcm';

              const res = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                  'Content-Type': 'application/json',
                  'X-CSRF-TOKEN': csrfToken,
                  'Accept': 'application/json',
                },
                body: JSON.stringify({
                  endpoint: json.endpoint,
                  keys: json.keys,
                  contentEncoding: encoding,
                }),
              });

              if (!res.ok) {
                await sub.unsubscribe();
                throw new Error('Gagal menyimpan langganan notifikasi.');
              }
            }
          } catch (err) {
            statusText.textContent = err?.message || 'Terjadi kesalahan saat mengatur notifikasi.';
          } finally {
            await syncUi();
          }
        });

        syncUi();
      })();
    </script>
  @endPushOnce
@endif
