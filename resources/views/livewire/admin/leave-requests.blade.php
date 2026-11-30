@php
  $hasActiveFilters =
      $filter !== 'pending' ||
      filled($type) ||
      filled($month) ||
      filled($week) ||
      filled($date) ||
      filled($division) ||
      filled($jobTitle) ||
      filled($search);

  $reportParams = array_filter([
      'status' => $filter,
      'type' => $type,
      'month' => $month,
      'week' => $week,
      'date' => $date,
      'division' => $division,
      'jobTitle' => $jobTitle,
      'search' => $search,
  ], fn ($v) => $v !== null && $v !== '');
@endphp
<div x-data="{ previewImage: null }">
  {{-- Filter Card --}}
  <div class="rounded-3xl bg-white p-5 shadow-sm dark:bg-gray-800 sm:p-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
      <div class="flex items-center gap-3">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white">Filter Pengajuan Izin</h3>
        @if ($hasActiveFilters)
          <button type="button" wire:click="resetFilters"
            class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300">
            Reset Filter
          </button>
        @endif
      </div>
      <x-secondary-button
        href="{{ route('admin.leave-requests.report', $reportParams) }}"
        target="_blank"
        class="w-full justify-center gap-2 md:w-auto">
        <x-heroicon-o-printer class="h-4 w-4" />
        Cetak Laporan
      </x-secondary-button>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div>
        <x-label for="filter" value="Status" />
        <x-select id="filter" wire:model.live="filter" class="mt-2 block w-full rounded-xl">
          <option value="pending">Menunggu ({{ $pendingCount }})</option>
          <option value="approved">Disetujui</option>
          <option value="rejected">Ditolak</option>
          <option value="all">Semua Status</option>
        </x-select>
      </div>

      <div>
        <x-label for="type" value="Tipe Izin" />
        <x-select id="type" wire:model.live="type" class="mt-2 block w-full rounded-xl">
          <option value="">Semua Tipe</option>
          <option value="excused">Izin</option>
          <option value="sick">Sakit</option>
        </x-select>
      </div>

      <div>
        <x-label for="division" value="Divisi" />
        <x-select id="division" wire:model.live="division" class="mt-2 block w-full rounded-xl">
          <option value="">{{ __('Select Division') }}</option>
          @foreach ($divisions as $_division)
            <option value="{{ $_division->id }}">{{ $_division->name }}</option>
          @endforeach
        </x-select>
      </div>

      <div>
        <x-label for="jobTitle" value="Jabatan" />
        <x-select id="jobTitle" wire:model.live="jobTitle" class="mt-2 block w-full rounded-xl">
          <option value="">{{ __('Select Job Title') }}</option>
          @foreach ($jobTitles as $_jobTitle)
            <option value="{{ $_jobTitle->id }}">{{ $_jobTitle->name }}</option>
          @endforeach
        </x-select>
      </div>

      <div>
        <x-label for="month_filter" value="Per Bulan" />
        <x-input type="month" id="month_filter" wire:model.live="month"
          class="mt-2 block w-full rounded-xl" />
      </div>

      <div>
        <x-label for="week_filter" value="Per Minggu" />
        <x-input type="week" id="week_filter" wire:model.live="week"
          class="mt-2 block w-full rounded-xl" />
      </div>

      <div>
        <x-label for="day_filter" value="Per Hari" />
        <x-input type="date" id="day_filter" wire:model.live="date"
          class="mt-2 block w-full rounded-xl" />
      </div>

      <div>
        <x-label for="search" value="Pencarian" />
        <div class="mt-2 flex items-center gap-2">
          <x-input type="text" class="w-full rounded-xl" name="search" id="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Nama, NIP, atau keterangan..." />
          <x-button type="button" wire:click="$refresh" wire:loading.attr="disabled" class="shrink-0">
            {{ __('Search') }}
          </x-button>
          @if ($search)
            <x-secondary-button type="button" wire:click="$set('search', '')" wire:loading.attr="disabled"
              class="shrink-0">
              {{ __('Reset') }}
            </x-secondary-button>
          @endif
        </div>
      </div>
    </div>

    @if ($month || $week || $date)
      <div class="mt-3 flex items-center justify-between rounded-xl bg-indigo-50 px-3 py-2 text-xs text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">
        <span>
          Menampilkan pengajuan pada periode:
          <strong>
            @if ($month)
              Bulan {{ \Illuminate\Support\Carbon::parse($month)->locale('id')->isoFormat('MMMM Y') }}
            @elseif ($week)
              Minggu {{ $week }}
            @elseif ($date)
              {{ \Illuminate\Support\Carbon::parse($date)->locale('id')->isoFormat('D MMMM Y') }}
            @endif
          </strong>
        </span>
        <button type="button" wire:click="clearPeriod" class="font-semibold underline hover:no-underline">
          Tampilkan Semua Tanggal
        </button>
      </div>
    @endif
  </div>

  {{-- Tabel --}}
  <div class="mt-5 overflow-hidden rounded-3xl bg-white shadow-sm dark:bg-gray-800">
    <div class="overflow-x-auto">
      <table class="w-full divide-y divide-gray-200 dark:divide-gray-700">
        <thead class="bg-indigo-50 dark:bg-gray-900">
          <tr>
            <th scope="col"
              class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300">
              <button type="button" wire:click="sort('name')" class="inline-flex items-center gap-1 hover:text-indigo-600 dark:hover:text-indigo-400">
                <span>Pengguna</span>
                @if ($sortBy === 'name')
                  <span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>
                @endif
              </button>
            </th>
            <th scope="col"
              class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300">
              <button type="button" wire:click="sort('type')" class="inline-flex items-center gap-1 hover:text-indigo-600 dark:hover:text-indigo-400">
                <span>Tipe</span>
                @if ($sortBy === 'type')
                  <span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>
                @endif
              </button>
            </th>
            <th scope="col"
              class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300">
              <button type="button" wire:click="sort('from_date')" class="inline-flex items-center gap-1 hover:text-indigo-600 dark:hover:text-indigo-400">
                <span>Tanggal</span>
                @if ($sortBy === 'from_date')
                  <span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>
                @endif
              </button>
            </th>
            <th scope="col"
              class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300">
              Keterangan
            </th>
            <th scope="col"
              class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300">
              <button type="button" wire:click="sort('status')" class="inline-flex items-center gap-1 hover:text-indigo-600 dark:hover:text-indigo-400">
                <span>Status</span>
                @if ($sortBy === 'status')
                  <span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>
                @endif
              </button>
            </th>
            <th scope="col"
              class="px-4 py-3 text-left text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300">
              <button type="button" wire:click="sort('created_at')" class="inline-flex items-center gap-1 hover:text-indigo-600 dark:hover:text-indigo-400">
                <span>Diajukan</span>
                @if ($sortBy === 'created_at')
                  <span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>
                @endif
              </button>
            </th>
            <th scope="col" class="relative px-4 py-3 text-right text-xs font-bold uppercase tracking-wide text-gray-600 dark:text-gray-300">
              Aksi
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
          @forelse ($requests as $req)
            <tr wire:key="leave-req-{{ $req->id }}" class="group transition-colors hover:bg-gray-50/70 dark:hover:bg-gray-700/40">
              <td class="px-4 py-4 text-sm font-medium text-gray-900 dark:text-white">
                <div>{{ $req->user?->name ?? '-' }}</div>
                <div class="text-xs text-gray-500 dark:text-gray-400">
                  {{ $req->user?->nip ?? '-' }}
                  @if ($req->user?->division || $req->user?->jobTitle)
                    <span class="text-gray-400 dark:text-gray-500">•</span>
                    {{ collect([$req->user?->division?->name, $req->user?->jobTitle?->name])->filter()->implode(' / ') }}
                  @endif
                </div>
              </td>
              <td class="px-4 py-4 text-sm text-gray-900 dark:text-white text-nowrap">
                @if ($req->type === 'excused')
                  <span
                    class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-900/60 dark:text-blue-200">Izin</span>
                @else
                  <span
                    class="rounded-full bg-purple-100 px-3 py-1 text-xs font-semibold text-purple-700 dark:bg-purple-900/60 dark:text-purple-200">Sakit</span>
                @endif
              </td>
              <td class="px-4 py-4 text-sm text-gray-900 dark:text-white text-nowrap">
                <div>
                  {{ $req->from_date->format('d/m/Y') }}
                  @if ($req->to_date && $req->to_date->ne($req->from_date))
                    - {{ $req->to_date->format('d/m/Y') }}
                  @endif
                </div>
                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $req->duration_days }} hari</span>
              </td>
              <td class="max-w-xs px-4 py-4 text-sm text-gray-900 dark:text-white">
                <p class="truncate" title="{{ $req->note }}">{{ $req->note ?: '-' }}</p>
                @if ($req->attachment)
                  <span class="mt-1 inline-flex items-center gap-1 text-xs text-indigo-600 dark:text-indigo-400">
                    <x-heroicon-o-paper-clip class="h-3.5 w-3.5" />
                    Ada lampiran
                  </span>
                @endif
              </td>
              <td class="px-4 py-4 text-sm text-nowrap">
                @switch($req->status)
                  @case('pending')
                    <span
                      class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700 dark:bg-amber-900/60 dark:text-amber-200">Menunggu</span>
                    @break
                  @case('approved')
                    <span
                      class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/60 dark:text-green-200">Disetujui</span>
                    @break
                  @case('rejected')
                    <span
                      class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700 dark:bg-red-900/60 dark:text-red-200">Ditolak</span>
                    @if ($req->rejection_reason)
                      <span class="mt-1 block max-w-[180px] truncate text-xs text-gray-500 dark:text-gray-400" title="{{ $req->rejection_reason }}">
                        {{ $req->rejection_reason }}
                      </span>
                    @endif
                    @break
                @endswitch
                @if ($req->reviewer)
                  <span class="mt-1 block text-[11px] text-gray-400 dark:text-gray-500">
                    oleh {{ $req->reviewer->name }}
                  </span>
                @endif
              </td>
              <td class="px-4 py-4 text-xs text-gray-500 dark:text-gray-400 text-nowrap">
                {{ $req->created_at->format('d/m/Y H:i') }}
              </td>
              <td class="px-4 py-4 text-right text-nowrap">
                <div class="inline-flex items-center justify-end gap-1">
                  <x-button type="button" wire:click="viewDetail({{ $req->id }})" class="!px-3 !py-1">
                    <x-heroicon-o-eye class="mr-1 h-4 w-4" />
                    Detail
                  </x-button>
                  @if ($req->status === 'pending')
                    <x-button type="button" wire:click="confirmApprove({{ $req->id }})"
                      class="!px-3 !py-1 bg-green-600 hover:bg-green-500 active:bg-green-700 focus:ring-green-500">
                      <x-heroicon-o-check class="mr-1 h-4 w-4" />
                      Setujui
                    </x-button>
                    <x-danger-button type="button" wire:click="confirmReject({{ $req->id }})" class="!px-3 !py-1">
                      <x-heroicon-o-x-mark class="mr-1 h-4 w-4" />
                      Tolak
                    </x-danger-button>
                  @endif
                </div>
              </td>
            </tr>
            @if ($rejectingId === $req->id)
              <tr wire:key="reject-{{ $req->id }}">
                <td colspan="7" class="bg-gray-50 px-4 py-3 dark:bg-gray-900">
                  <div class="flex items-center gap-2">
                    <x-input type="text" placeholder="Alasan penolakan..." wire:model="rejectReason"
                      wire:keydown.enter="reject"
                      class="flex-1 rounded-xl" />
                    <x-danger-button type="button" wire:click="reject" class="shrink-0">
                      Konfirmasi
                    </x-danger-button>
                    <x-secondary-button type="button" wire:click="cancelReject" class="shrink-0">
                      Batal
                    </x-secondary-button>
                  </div>
                  @error('rejectReason')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                  @enderror
                </td>
              </tr>
            @endif
          @empty
            <tr>
              <td colspan="7" class="bg-white px-6 py-12 text-center dark:bg-gray-800">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-700">
                  <x-heroicon-o-clipboard-document-list class="h-7 w-7 text-gray-400 dark:text-gray-500" />
                </div>
                <p class="mt-4 text-sm font-semibold text-gray-700 dark:text-gray-200">Tidak ada data</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Belum ada pengajuan izin yang sesuai dengan filter.</p>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($requests->hasPages())
      <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-700">
        {{ $requests->links() }}
      </div>
    @endif
  </div>

  {{-- Detail Modal --}}
  <x-modal wire:model="showDetailModal">
    @if ($detailRequest)
      <div class="px-6 py-4">
        <h3 class="mb-5 text-xl font-bold text-gray-900 dark:text-white">Detail Pengajuan Izin</h3>

        <div class="space-y-4 text-sm text-gray-600 dark:text-gray-400">
          <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-700">
            <x-label value="Pengguna" />
            <p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $detailRequest->user?->name ?? '-' }}</p>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
              NIP: {{ $detailRequest->user?->nip ?? '-' }}
              @if ($detailRequest->user?->division)
                • Divisi: {{ $detailRequest->user->division->name }}
              @endif
              @if ($detailRequest->user?->jobTitle)
                • Jabatan: {{ $detailRequest->user->jobTitle->name }}
              @endif
            </p>
          </div>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-700">
              <x-label value="Tipe" />
              <p class="mt-1 font-semibold text-gray-900 dark:text-white">
                {{ $detailRequest->type === 'excused' ? 'Izin' : 'Sakit' }}
              </p>
            </div>
            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-700">
              <x-label value="Tanggal & Durasi" />
              <p class="mt-1 font-semibold text-gray-900 dark:text-white">
                {{ $detailRequest->from_date->format('d/m/Y') }}
                @if ($detailRequest->to_date && $detailRequest->to_date->ne($detailRequest->from_date))
                  - {{ $detailRequest->to_date->format('d/m/Y') }}
                @endif
                <span class="text-xs font-normal text-gray-500 dark:text-gray-400">({{ $detailRequest->duration_days }} hari)</span>
              </p>
            </div>
          </div>
          <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-700">
            <x-label value="Keterangan" />
            <p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $detailRequest->note ?: '-' }}</p>
          </div>
          <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-700">
            <x-label value="Status" />
            @switch($detailRequest->status)
              @case('pending')
                <p class="mt-1 font-semibold text-amber-600 dark:text-amber-400">Menunggu</p>
                @break
              @case('approved')
                <p class="mt-1 font-semibold text-emerald-600 dark:text-emerald-400">Disetujui</p>
                @break
              @case('rejected')
                <p class="mt-1 font-semibold text-red-600 dark:text-red-400">Ditolak</p>
                @if ($detailRequest->rejection_reason)
                  <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Alasan: {{ $detailRequest->rejection_reason }}</p>
                @endif
                @break
            @endswitch
          </div>
          @if ($detailRequest->attachment)
            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-700">
              <x-label value="Lampiran" />
              @php
                $ext = pathinfo($detailRequest->attachment, PATHINFO_EXTENSION);
                $isImage = in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']);
                $attachmentUrl = Storage::disk(config('jetstream.attachment_disk', 'public'))->url($detailRequest->attachment);
              @endphp
              @if ($isImage)
                <div class="mt-2">
                  <button type="button"
                    @click="previewImage = @js($attachmentUrl)"
                    class="group relative inline-block overflow-hidden rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-gray-600"
                    title="Klik untuk memperbesar">
                    <img src="{{ $attachmentUrl }}" alt="Lampiran"
                      class="max-h-48 cursor-zoom-in rounded-xl object-contain transition duration-150 group-hover:opacity-90">
                  </button>
                  <div class="mt-2 flex items-center gap-3 text-xs">
                    <button type="button"
                      @click="previewImage = @js($attachmentUrl)"
                      class="inline-flex items-center gap-1 font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                      <x-heroicon-o-magnifying-glass-plus class="h-4 w-4" />
                      Perbesar gambar
                    </button>
                    <a href="{{ $attachmentUrl }}" target="_blank"
                      class="inline-flex items-center gap-1 font-medium text-gray-600 hover:underline dark:text-gray-300">
                      <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4" />
                      Buka di tab baru
                    </a>
                  </div>
                </div>
              @else
                <a href="{{ $attachmentUrl }}" target="_blank"
                  class="mt-1 inline-flex items-center gap-1 text-blue-500 hover:underline">
                  <x-heroicon-o-paper-clip class="h-4 w-4" />
                  Lihat lampiran
                </a>
              @endif
            </div>
          @endif
          @if ($detailRequest->latitude && $detailRequest->longitude)
            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-700">
              <x-label value="Lokasi Pengajuan" />
              <a href="https://maps.google.com/?q={{ $detailRequest->latitude }},{{ $detailRequest->longitude }}" target="_blank"
                class="mt-1 inline-flex items-center gap-1 font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                <x-heroicon-o-map-pin class="h-4 w-4" />
                {{ $detailRequest->latitude }}, {{ $detailRequest->longitude }}
              </a>
            </div>
          @endif
          <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-700">
            <x-label value="Diajukan" />
            <p class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $detailRequest->created_at->format('d/m/Y H:i') }}</p>
          </div>
          @if ($detailRequest->reviewer)
            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-700">
              <x-label value="Diperiksa oleh" />
              <p class="mt-1 font-semibold text-gray-900 dark:text-white">
                {{ $detailRequest->reviewer->name }} ({{ $detailRequest->reviewed_at?->format('d/m/Y H:i') }})</p>
            </div>
          @endif
        </div>
      </div>
    @endif
    <x-slot name="footer">
      <x-secondary-button wire:click="$set('showDetailModal', false)">Tutup</x-secondary-button>
    </x-slot>
  </x-modal>

  {{-- Konfirmasi Setujui --}}
  <x-confirmation-modal wire:model="confirmingApproval">
    <x-slot name="title">
      Konfirmasi Persetujuan
    </x-slot>
    <x-slot name="content">
      Setujui pengajuan izin dari <strong>{{ $approvingName }}</strong>?
    </x-slot>
    <x-slot name="footer">
      <x-secondary-button wire:click="$set('confirmingApproval', false)" wire:loading.attr="disabled">
        Batal
      </x-secondary-button>
      <x-button wire:click="executeApprove" class="ml-2 bg-green-600 hover:bg-green-500" wire:loading.attr="disabled">
        Setujui
      </x-button>
    </x-slot>
  </x-confirmation-modal>

  {{-- Lightbox Preview Gambar Lampiran --}}
  <div x-show="previewImage" x-cloak
    x-transition.opacity
    @keydown.escape.window="previewImage = null"
    @click.self="previewImage = null"
    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm">
    <div class="relative flex max-h-[90vh] max-w-[92vw] flex-col items-center">
      <div class="mb-2 flex w-full items-center justify-end gap-2">
        <a :href="previewImage" target="_blank"
          class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-white/25">
          <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4" />
          Buka di tab baru
        </a>
        <button type="button" @click="previewImage = null"
          class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-white/25"
          title="Tutup">
          <x-heroicon-o-x-mark class="h-4 w-4" />
          Tutup
        </button>
      </div>
      <img :src="previewImage" alt="Preview Lampiran"
        class="max-h-[82vh] max-w-[90vw] rounded-xl bg-white/5 object-contain shadow-2xl">
    </div>
  </div>
</div>
