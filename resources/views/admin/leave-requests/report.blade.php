@php
  use Illuminate\Support\Carbon;
  use App\Support\Settings;
  use Illuminate\Support\Facades\Storage;

  $selectedDate = ($date || $week || $month)
      ? Carbon::parse($date ?? ($week ?? $month))->settings(['formatFunction' => 'translatedFormat'])
      : null;

  // Logo instansi: prioritas upload kustom, fallback logo bawaan
  $customLogo = Settings::get('office.logo');
  if ($customLogo && Storage::disk('public')->exists($customLogo)) {
      $logoPath = Storage::disk('public')->path($customLogo);
  } else {
      $logoPath = public_path('Images/logo-mks-tr2.png');
  }
  $hasLogo = file_exists($logoPath);

  // Informasi kantor & kop dinamis
  $kementerian = Settings::get('office.kementerian', 'KEMENTERIAN PEKERJAAN UMUM');
  $eselon1 = Settings::get('office.eselon1', 'BADAN PENGEMBANGAN SUMBER DAYA MANUSIA');
  $namaBalai = Settings::get('office.nama', 'BALAI PENGEMBANGAN KOMPETENSI PU WILAYAH VIII MAKASSAR');
  $alamatKantor = Settings::get('office.alamat', 'Jl. Nuri No.19, Mariso, Kec. Mariso, Kota Makassar, Sulawesi Selatan 90121');
  $kotaDokumen = Settings::get('office.kota', 'Makassar');
  $penandatanganJabatan = Settings::get('office.penandatangan_jabatan', 'Penanggung Jawab / Pembimbing Magang');
  $penandatanganNama = Settings::get('office.penandatangan_nama', '');
  $penandatanganNip = Settings::get('office.penandatangan_nip', '');

  $statusLabels = [
      'pending' => 'Menunggu',
      'approved' => 'Disetujui',
      'rejected' => 'Ditolak',
      'all' => 'Semua Status',
  ];
  $typeLabels = [
      'excused' => 'Izin',
      'sick' => 'Sakit',
      'all' => 'Semua Tipe',
  ];
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Laporan Pengajuan Izin | {{ $date ?? ($week ?? ($month ?? 'Semua Periode')) }}</title>
  <style>
    @page {
      margin: 10mm 10mm 12mm 10mm;
    }

    body {
      font-family: Arial, Helvetica, sans-serif;
      margin: 0;
      padding: 0;
      color: #0f172a;
      font-size: 10px;
    }

    /* Kop Surat */
    .kop-table {
      width: 100%;
      border-collapse: collapse;
      border-bottom: 2px solid #0f172a;
      margin-bottom: 10px;
      padding-bottom: 6px;
    }

    .kop-table td {
      border: none;
      padding: 0;
    }

    .kop-logo {
      width: 70px;
      text-align: left;
      vertical-align: middle;
    }

    .kop-text {
      text-align: center;
      vertical-align: middle;
    }

    .kop-instansi-1 {
      font-size: 11px;
      font-weight: bold;
      color: #1e293b;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .kop-instansi-2 {
      font-size: 10px;
      font-weight: bold;
      color: #334155;
      text-transform: uppercase;
      margin-top: 1px;
    }

    .kop-instansi-3 {
      font-size: 12px;
      font-weight: bold;
      color: #0f172a;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-top: 1px;
    }

    .kop-alamat {
      font-size: 8px;
      color: #64748b;
      margin-top: 2px;
    }

    /* Judul Laporan */
    .report-header {
      text-align: center;
      margin-bottom: 10px;
    }

    .report-title {
      font-size: 13px;
      font-weight: bold;
      color: #0f172a;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin: 0;
    }

    .report-subtitle {
      font-size: 10px;
      color: #475569;
      margin-top: 2px;
      font-weight: bold;
    }

    /* Meta Info */
    .meta-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 8px;
      font-size: 9px;
      color: #334155;
    }

    .meta-table td {
      border: none;
      padding: 1px 0;
    }

    /* Tabel Utama */
    .report-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 9.5px;
    }

    .report-table th,
    .report-table td {
      border: 1px solid #cbd5e1;
      padding: 5px 5px;
      vertical-align: top;
    }

    .report-table th {
      background-color: #f1f5f9;
      color: #0f172a;
      font-weight: bold;
      text-align: center;
      vertical-align: middle;
    }

    .cell-center {
      text-align: center;
      vertical-align: middle !important;
    }

    .cell-nowrap {
      white-space: nowrap;
    }

    /* Badges */
    .badge-excused {
      color: #1d4ed8;
      font-weight: bold;
    }

    .badge-sick {
      color: #7e22ce;
      font-weight: bold;
    }

    .st-pending {
      color: #b45309;
      font-weight: bold;
    }

    .st-approved {
      color: #15803d;
      font-weight: bold;
    }

    .st-rejected {
      color: #b91c1c;
      font-weight: bold;
    }

    .sub-text {
      font-size: 8px;
      color: #64748b;
      margin-top: 2px;
    }

    /* Footer: Ringkasan & Tanda Tangan */
    .footer-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
      page-break-inside: avoid;
    }

    .footer-table td {
      border: none;
      padding: 0;
      vertical-align: top;
    }

    .legend-box {
      border: 1px solid #cbd5e1;
      border-radius: 4px;
      font-size: 8.5px;
      color: #334155;
      width: 100%;
      border-collapse: collapse;
    }

    .legend-box th {
      background-color: #f8fafc;
      font-weight: bold;
      text-align: left;
      padding: 4px 8px;
      border-bottom: 1px solid #cbd5e1;
    }

    .legend-box td {
      padding: 5px 8px;
      border: none;
      vertical-align: top;
    }

    .legend-item {
      margin-bottom: 3px;
    }

    .signature-box {
      width: 100%;
      text-align: center;
      font-size: 9.5px;
    }
  </style>
</head>

<body>
  <!-- Kop Surat -->
  <table class="kop-table">
    <tr>
      @if ($hasLogo)
        <td class="kop-logo">
          <img src="{{ $logoPath }}" style="width: 55px; height: auto;" />
        </td>
      @endif
      <td class="kop-text">
        <div class="kop-instansi-1">{{ $kementerian }}</div>
        <div class="kop-instansi-2">{{ $eselon1 }}</div>
        <div class="kop-instansi-3">{{ $namaBalai }}</div>
        <div class="kop-alamat">{{ $alamatKantor }}</div>
      </td>
      @if ($hasLogo)
        <td class="kop-logo" style="width: 55px;"></td>
      @endif
    </tr>
  </table>

  <!-- Judul Laporan -->
  <div class="report-header">
    <h2 class="report-title">Laporan Pengajuan Izin &amp; Sakit Karyawan</h2>
    <div class="report-subtitle">
      @if ($month && $selectedDate)
        Periode: {{ $selectedDate->locale('id')->isoFormat('MMMM Y') }}
      @elseif ($week && $start && $end)
        Periode: {{ $start->locale('id')->isoFormat('D MMMM Y') }} s/d {{ $end->locale('id')->isoFormat('D MMMM Y') }}
      @elseif ($date && $selectedDate)
        Tanggal: {{ $selectedDate->locale('id')->isoFormat('dddd, D MMMM Y') }}
      @else
        Semua Periode
      @endif
    </div>
  </div>

  <!-- Meta Info -->
  <table class="meta-table">
    <tr>
      <td style="width: 65%; vertical-align: top;">
        <span><strong>Status:</strong> {{ $statusLabels[$status ?? 'all'] ?? 'Semua Status' }}</span>
        @if ($type && $type !== 'all')
          &nbsp;|&nbsp; <span><strong>Tipe:</strong> {{ $typeLabels[$type] ?? $type }}</span>
        @endif
        @if ($division)
          &nbsp;|&nbsp; <span><strong>Divisi:</strong> {{ App\Models\Division::find($division)?->name ?? '-' }}</span>
        @endif
        @if ($jobTitle)
          &nbsp;|&nbsp; <span><strong>Jabatan:</strong> {{ App\Models\JobTitle::find($jobTitle)?->name ?? '-' }}</span>
        @endif
        @if ($search)
          &nbsp;|&nbsp; <span><strong>Pencarian:</strong> "{{ $search }}"</span>
        @endif
      </td>
      <td style="width: 35%; text-align: right; vertical-align: bottom;">
        <em>Dicetak pada: {{ now()->locale('id')->isoFormat('D MMMM Y, HH:mm') }} WITA</em>
      </td>
    </tr>
  </table>

  <!-- Tabel Data -->
  <table class="report-table">
    <thead>
      <tr>
        <th style="width: 26px;">No.</th>
        <th style="width: 135px;">Nama Pegawai</th>
        <th style="width: 75px;">NIP</th>
        <th style="width: 85px;">Divisi</th>
        <th style="width: 85px;">Jabatan</th>
        <th style="width: 45px;">Tipe</th>
        <th style="width: 115px;">Tanggal Izin</th>
        <th style="width: 45px;">Durasi</th>
        <th>Keterangan</th>
        <th style="width: 75px;">Status</th>
        <th style="width: 95px;">Diperiksa Oleh</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($requests as $index => $req)
        <tr>
          <td class="cell-center">{{ $index + 1 }}</td>
          <td><strong>{{ $req->user?->name ?? '-' }}</strong></td>
          <td class="cell-center">{{ $req->user?->nip ?? '-' }}</td>
          <td>{{ $req->user?->division?->name ?? '-' }}</td>
          <td>{{ $req->user?->jobTitle?->name ?? '-' }}</td>
          <td class="cell-center">
            @if ($req->type === 'excused')
              <span class="badge-excused">Izin</span>
            @else
              <span class="badge-sick">Sakit</span>
            @endif
          </td>
          <td class="cell-center cell-nowrap">
            {{ $req->from_date->format('d/m/Y') }}
            @if ($req->to_date && $req->to_date->ne($req->from_date))
              - {{ $req->to_date->format('d/m/Y') }}
            @endif
          </td>
          <td class="cell-center cell-nowrap">{{ $req->duration_days }} hari</td>
          <td>{{ $req->note ?: '-' }}</td>
          <td class="cell-center">
            @switch($req->status)
              @case('pending')
                <span class="st-pending">Menunggu</span>
                @break
              @case('approved')
                <span class="st-approved">Disetujui</span>
                @break
              @case('rejected')
                <span class="st-rejected">Ditolak</span>
                @if ($req->rejection_reason)
                  <div class="sub-text">{{ $req->rejection_reason }}</div>
                @endif
                @break
            @endswitch
          </td>
          <td>
            @if ($req->reviewer)
              <div>{{ $req->reviewer->name }}</div>
              @if ($req->reviewed_at)
                <div class="sub-text">{{ $req->reviewed_at->format('d/m/Y H:i') }}</div>
              @endif
            @else
              <span style="color: #94a3b8;">-</span>
            @endif
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="11" class="cell-center" style="padding: 16px; color: #64748b;">
            Tidak ada data pengajuan izin yang ditemukan.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <!-- Bagian Bawah: Ringkasan & Tanda Tangan -->
  <table class="footer-table">
    <tr>
      <td style="width: 55%; vertical-align: top;">
        <table class="legend-box">
          <tr>
            <th colspan="2">Ringkasan Pengajuan Izin &amp; Sakit:</th>
          </tr>
          <tr>
            <td style="width: 50%;">
              <div class="legend-item"><strong>Total Pengajuan:</strong> {{ $summary['total'] }} pengajuan ({{ $summary['total_days'] }} hari)</div>
              <div class="legend-item"><span class="badge-excused">Izin Resmi:</span> {{ $summary['excused'] }} pengajuan</div>
              <div class="legend-item"><span class="badge-sick">Izin Sakit:</span> {{ $summary['sick'] }} pengajuan</div>
            </td>
            <td style="width: 50%;">
              <div class="legend-item"><span class="st-pending">Menunggu:</span> {{ $summary['pending'] }} pengajuan</div>
              <div class="legend-item"><span class="st-approved">Disetujui:</span> {{ $summary['approved'] }} pengajuan</div>
              <div class="legend-item"><span class="st-rejected">Ditolak:</span> {{ $summary['rejected'] }} pengajuan</div>
            </td>
          </tr>
        </table>
      </td>
      <td style="width: 10%;"></td>
      <td style="width: 35%; vertical-align: top;">
        <div class="signature-box">
          <div>{{ $kotaDokumen }}, {{ now()->locale('id')->isoFormat('D MMMM Y') }}</div>
          <div style="margin-top: 3px; font-weight: bold;">Mengetahui,</div>
          <div style="font-weight: bold;">{{ $penandatanganJabatan }}</div>
          @if ($penandatanganNama)
            <div style="margin-top: 48px; font-weight: bold; text-decoration: underline;">{{ $penandatanganNama }}</div>
            @if ($penandatanganNip)
              <div style="margin-top: 2px; font-size: 8.5px;">NIP. {{ $penandatanganNip }}</div>
            @endif
          @else
            <div style="margin-top: 48px; border-bottom: 1px solid #0f172a; width: 85%; margin-left: auto; margin-right: auto;"></div>
            <div style="margin-top: 3px; font-size: 8.5px;">NIP. .....................................................</div>
          @endif
        </div>
      </td>
    </tr>
  </table>
</body>

</html>
