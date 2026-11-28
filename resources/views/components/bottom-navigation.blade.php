@if (!Auth::user()->isAdmin)
  <nav
    class="fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur dark:border-gray-700 dark:bg-gray-800/95 sm:hidden">
    <div class="grid grid-cols-5">
      <a href="{{ route('home') }}"
        class="flex flex-col items-center gap-1 py-2 text-xs font-medium {{ request()->routeIs('home') ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
        <x-heroicon-o-home class="h-6 w-6" />
        Beranda
      </a>
      <a href="{{ route('attendance-history') }}"
        class="flex flex-col items-center gap-1 py-2 text-xs font-medium {{ request()->routeIs('attendance-history') ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
        <x-heroicon-o-clock class="h-6 w-6" />
        Riwayat
      </a>
      <a href="{{ route('apply-leave') }}"
        class="flex flex-col items-center gap-1 py-2 text-xs font-medium {{ request()->routeIs('apply-leave') ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
        <x-heroicon-o-envelope-open class="h-6 w-6" />
        <span class="whitespace-nowrap">Ajukan Izin</span>
      </a>
      <a href="{{ route('leave-history') }}"
        class="flex flex-col items-center gap-1 py-2 text-xs font-medium {{ request()->routeIs('leave-history') ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
        <x-heroicon-o-document-text class="h-6 w-6" />
        <span class="whitespace-nowrap">Riwayat Izin</span>
      </a>
      <a href="{{ route('profile.show') }}"
        class="flex flex-col items-center gap-1 py-2 text-xs font-medium {{ request()->routeIs('profile.show') ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
        <x-heroicon-o-user class="h-6 w-6" />
        Profil
      </a>
    </div>
  </nav>
@else
  <div x-data="{ adminMenuOpen: false }" class="sm:hidden">
    {{-- Admin Mobile Drawer Sheet --}}
    <div x-show="adminMenuOpen" x-cloak @keydown.escape.window="adminMenuOpen = false"
      class="fixed inset-0 z-50 bg-gray-900/40 p-3 backdrop-blur-xs" @click.self="adminMenuOpen = false">
      <div
        class="mx-auto flex max-h-[calc(100dvh-5.5rem)] w-full max-w-md flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800">
        <div class="flex shrink-0 items-center justify-between border-b border-gray-200 px-4 py-3 dark:border-gray-700">
          <div class="min-w-0">
            <p class="truncate text-sm font-bold text-gray-900 dark:text-white">{{ Auth::user()->name }}</p>
            <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ Auth::user()->email }}</p>
          </div>
          <button type="button" @click="adminMenuOpen = false" aria-label="Tutup menu"
            class="inline-flex h-9 w-9 items-center justify-center rounded-md bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300">
            <x-heroicon-o-x-mark class="h-5 w-5" />
          </button>
        </div>

        <div class="flex-1 space-y-1 overflow-y-auto px-3 py-3">
          <div class="px-3 pb-1 text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
            Menu Lainnya
          </div>
          <x-responsive-nav-link href="{{ route('admin.barcodes') }}" :active="request()->routeIs('admin.barcodes')">
            <span class="flex items-center gap-3"><x-heroicon-o-qr-code class="h-5 w-5 shrink-0" />Barcode</span>
          </x-responsive-nav-link>

          <div class="mt-2 border-t border-gray-100 pt-2 dark:border-gray-700"></div>
          <div class="px-3 pb-1 text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
            Data Master
          </div>
          <x-responsive-nav-link href="{{ route('admin.masters.division') }}" :active="request()->routeIs('admin.masters.division')">
            <span class="flex items-center gap-3"><x-heroicon-o-building-office class="h-5 w-5 shrink-0" />Divisi</span>
          </x-responsive-nav-link>
          <x-responsive-nav-link href="{{ route('admin.masters.job-title') }}" :active="request()->routeIs('admin.masters.job-title')">
            <span class="flex items-center gap-3"><x-heroicon-o-briefcase class="h-5 w-5 shrink-0" />Jabatan</span>
          </x-responsive-nav-link>
          <x-responsive-nav-link href="{{ route('admin.masters.education') }}" :active="request()->routeIs('admin.masters.education')">
            <span class="flex items-center gap-3"><x-heroicon-o-academic-cap class="h-5 w-5 shrink-0" />Pendidikan</span>
          </x-responsive-nav-link>
          <x-responsive-nav-link href="{{ route('admin.masters.shift') }}" :active="request()->routeIs('admin.masters.shift')">
            <span class="flex items-center gap-3"><x-heroicon-o-bolt class="h-5 w-5 shrink-0" />Shift</span>
          </x-responsive-nav-link>
          <x-responsive-nav-link href="{{ route('admin.masters.holiday') }}" :active="request()->routeIs('admin.masters.holiday')">
            <span class="flex items-center gap-3"><x-heroicon-o-calendar-days class="h-5 w-5 shrink-0" />Hari Libur</span>
          </x-responsive-nav-link>
          <x-responsive-nav-link href="{{ route('admin.masters.admin') }}" :active="request()->routeIs('admin.masters.admin')">
            <span class="flex items-center gap-3"><x-heroicon-o-shield-check class="h-5 w-5 shrink-0" />Manajemen Admin</span>
          </x-responsive-nav-link>

          <div class="mt-2 border-t border-gray-100 pt-2 dark:border-gray-700"></div>
          <div class="px-3 pb-1 text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
            Impor &amp; Ekspor
          </div>
          <x-responsive-nav-link href="{{ route('admin.import-export.users') }}" :active="request()->routeIs('admin.import-export.users')">
            <span class="flex items-center gap-3"><x-heroicon-o-arrow-down-tray class="h-5 w-5 shrink-0" />Karyawan / Admin</span>
          </x-responsive-nav-link>
          <x-responsive-nav-link href="{{ route('admin.import-export.attendances') }}" :active="request()->routeIs('admin.import-export.attendances')">
            <span class="flex items-center gap-3"><x-heroicon-o-arrow-up-tray class="h-5 w-5 shrink-0" />Absensi</span>
          </x-responsive-nav-link>

          <div class="mt-2 border-t border-gray-100 pt-2 dark:border-gray-700"></div>
          <div class="px-3 pb-1 text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
            Pengaturan &amp; Integrasi
          </div>
          <x-responsive-nav-link href="{{ route('admin.settings') }}" :active="request()->routeIs('admin.settings')">
            <span class="flex items-center gap-3"><x-heroicon-o-cog-6-tooth class="h-5 w-5 shrink-0" />Pengaturan Umum</span>
          </x-responsive-nav-link>
          <x-responsive-nav-link href="{{ route('admin.office-settings') }}" :active="request()->routeIs('admin.office-settings')">
            <span class="flex items-center gap-3"><x-heroicon-o-building-office-2 class="h-5 w-5 shrink-0" />Informasi Kantor</span>
          </x-responsive-nav-link>
          <x-responsive-nav-link href="{{ route('admin.pwa-settings') }}" :active="request()->routeIs('admin.pwa-settings')">
            <span class="flex items-center gap-3"><x-heroicon-o-device-phone-mobile class="h-5 w-5 shrink-0" />Pengaturan PWA</span>
          </x-responsive-nav-link>
          <x-responsive-nav-link href="{{ route('logbook.sso') }}" :active="false">
            <span class="flex items-center gap-3"><x-heroicon-o-book-open class="h-5 w-5 shrink-0" />Kelola Logbook</span>
          </x-responsive-nav-link>

          <div class="mt-2 border-t border-gray-100 pt-2 dark:border-gray-700"></div>
          <x-responsive-nav-link href="{{ route('profile.show') }}" :active="request()->routeIs('profile.show')">
            <span class="flex items-center gap-3"><x-heroicon-o-user-circle class="h-5 w-5 shrink-0" />Profil</span>
          </x-responsive-nav-link>
        </div>
      </div>
    </div>

    {{-- Admin Fixed Bottom Navigation Bar --}}
    <nav
      aria-label="Navigasi admin bawah"
      class="fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur dark:border-gray-700 dark:bg-gray-800/95">
      <div class="grid grid-cols-5">
        <a href="{{ route('admin.dashboard') }}"
          class="flex flex-col items-center gap-1 py-2 text-[11px] font-medium {{ request()->routeIs('admin.dashboard') ? 'font-semibold text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
          <x-heroicon-o-squares-2x2 class="h-5 w-5" />
          <span>Beranda</span>
        </a>
        <a href="{{ route('admin.attendances') }}"
          class="flex flex-col items-center gap-1 py-2 text-[11px] font-medium {{ request()->routeIs('admin.attendances') ? 'font-semibold text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
          <x-heroicon-o-clock class="h-5 w-5" />
          <span>Absensi</span>
        </a>
        <a href="{{ route('admin.employees') }}"
          class="flex flex-col items-center gap-1 py-2 text-[11px] font-medium {{ request()->routeIs('admin.employees') ? 'font-semibold text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
          <x-heroicon-o-users class="h-5 w-5" />
          <span>Karyawan</span>
        </a>
        <a href="{{ route('admin.leave-requests') }}"
          class="flex flex-col items-center gap-1 py-2 text-[11px] font-medium {{ request()->routeIs('admin.leave-requests') ? 'font-semibold text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
          <x-heroicon-o-envelope-open class="h-5 w-5" />
          <span>Izin</span>
        </a>
        <button type="button" @click="adminMenuOpen = !adminMenuOpen"
          class="flex flex-col items-center gap-1 py-2 text-[11px] font-medium"
          :class="adminMenuOpen ? 'font-semibold text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400'">
          <x-heroicon-o-bars-3 class="h-5 w-5" />
          <span>Menu</span>
        </button>
      </div>
    </nav>
  </div>
@endif
