<x-guest-layout>
  <x-authentication-card>
    <x-slot name="logo">
      <x-authentication-card-logo />
    </x-slot>

    <h1 class="text-center text-xl font-bold text-gray-900 dark:text-white">Lupa Kata Sandi</h1>
    <p class="mt-2 text-center text-sm text-gray-600 dark:text-gray-400">
      Pengaturan ulang kata sandi dilakukan terpusat oleh Administrator demi keamanan akun pegawai dan peserta.
    </p>

    @if (session('error'))
      <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200">
        {{ session('error') }}
      </div>
    @endif

    <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
      <p class="font-semibold text-slate-900 dark:text-white">Langkah Pemulihan Akun:</p>
      <ol class="mt-2 list-decimal space-y-1.5 pl-4 text-xs leading-relaxed">
        <li>Hubungi Administrator / Pengelola Absensi Balai dengan menyebutkan nama lengkap dan email/NIP akun Anda.</li>
        <li>Administrator akan mengatur kata sandi sementara melalui menu <strong>Karyawan</strong>.</li>
        <li>Setelah berhasil masuk, segera perbarui kata sandi melalui menu <strong>Profil</strong>.</li>
      </ol>
    </div>

    <a href="{{ route('login') }}"
      class="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700">
      Kembali ke Halaman Masuk
    </a>
  </x-authentication-card>
</x-guest-layout>
