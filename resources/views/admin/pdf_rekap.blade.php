<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Absensi - {{ $rapat->judul_rapat }}</title>
    <style>
        @page { margin: 25px 40px 56px 40px; }
        body { font-family: 'Arial', sans-serif; font-size: 10px; color: #111; }
        
        /* Kop instansi */
        .kop { width: 100%; table-layout: fixed; border-collapse: collapse; border-bottom: 3px double #000; margin: 0 0 14px 0; }
        .kop td { padding: 0 0 5px 0; vertical-align: left; }
        .kop .logo { width: 20%; text-align: center; }
        .kop .logo img { width: 127px; max-height: 95%; height: auto; }
        .kop .teks { width: 80%; text-align: center; padding-left: 3px; }
        .kop .teks div { margin: 0; padding: 0; }
        .kop .nama1 { font-size: 16px; line-height: 1.15; font-weight: bold; text-transform: uppercase; color: #0000ff; }
        .kop .nama2 { font-size: 20px; line-height: 1.15; font-weight: medium; text-transform: uppercase; color: #0000ff; }
        .kop .unit { font-size: 16px; line-height: 1.15; font-weight: bold; text-transform: uppercase; color: #0000ff; }
        .kop .alamat { font-size: 10px; line-height: 1.2; color: #333; }
        .kop .kontak1, .kop .kontak2 { font-size: 10px; line-height: 1.2; color: #333; }
        .kop .biru { color: #0000ff; font-style: italic; text-decoration: underline; }

        h1.judul { text-align: center; font-size: 13px; margin: 0 0 12px; text-transform: uppercase; text-decoration: underline; }

        /* Informasi rapat */
        .info { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .info td { padding: 2px 0; vertical-align: top; }
        .info td.label { width: 110px; }
        .info td.sep { width: 12px; }

        /* Tabel daftar hadir */
        table.hadir { width: 100%; border-collapse: collapse; }
        table.hadir th, table.hadir td { border: 1px solid #000; padding: 4px 5px; vertical-align: middle; }
        table.hadir th { background: #e9ecef; text-align: center; font-size: 9.5px; }
        table.hadir thead { display: table-header-group; }   /* ulangi header tiap halaman */
        table.hadir tr { page-break-inside: avoid; }
        .c { text-align: center; }
        .ttd img { width: 80px; }
        .foto img { height: 55px; }
        table.hadir td.email { font-size: 9px; }

        .cetak { margin-top: 14px; font-size: 8px; color: #555; }
    </style>
</head>
<body>
    @php
        // Warnai alamat laman (www.../https://...) dan surel menjadi biru.
        // Teks di-escape dulu, jadi hanya <span> dari fungsi ini yang berisi HTML.
        $warnai = function (?string $teks): string {
            return preg_replace_callback(
                '~((?:https?://|www\.)\S*[^\s.,;:!?)\]])|([A-Za-z0-9._%+\-]+@[A-Za-z0-9\-]+(?:\.[A-Za-z0-9\-]+)*\.[A-Za-z]{2,})~',
                fn ($m) => '<span class="biru">' . $m[0] . '</span>',
                e((string) $teks)
            );
        };
    @endphp

    {{-- Kop instansi --}}
        <table class="kop">
            <tr>
                <td class="logo">
                    @if ($logo) <img src="{{ $logo }}" alt="Logo"> @endif
                </td>
                <td class="teks">
                    <div class="nama1">{!! str_replace('|', '<br>', e($instansi['nama1'])) !!}</div>
                    <div class="nama2">{!! str_replace('|', '<br>', e($instansi['nama2'])) !!}</div>
                    <div class="unit">{!! str_replace('|', '<br>', e($instansi['unit'])) !!}</div>
                    <div class="alamat">{!! $warnai($instansi['alamat']) !!}</div>
                    <div class="kontak1">{!! $warnai($instansi['kontak1']) !!}</div>
                    <div class="kontak2">{!! $warnai($instansi['kontak2']) !!}</div>
                </td>
                <td class="logo"></td>
            </tr>
        </table>

    <h1 class="judul">Daftar Hadir Rapat</h1>

    {{-- Informasi rapat --}}
    <table class="info">
        <tr><td class="label">Judul Rapat</td><td class="sep">:</td><td><strong>{{ $rapat->judul_rapat }}</strong></td></tr>
        <tr><td class="label">Hari / Tanggal</td><td class="sep">:</td><td>{{ $rapat->tanggal_rapat->translatedFormat('l, d F Y') }}</td></tr>
        <tr><td class="label">Waktu</td><td class="sep">:</td><td>{{ substr($rapat->jam_mulai, 0, 5) }} – {{ substr($rapat->jam_selesai, 0, 5) }} WIB</td></tr>
        <tr><td class="label">Jumlah Hadir</td><td class="sep">:</td><td>{{ $absensis->count() }} orang</td></tr>
    </table>

    {{-- Daftar hadir --}}
    @php
        $adaFoto  = (bool) $rapat->minta_foto;
        $adaEmail = (bool) $rapat->minta_email;

        $lebar = match (true) {
            // Foto + email: 8 kolom (kertas lanskap)
            $adaFoto && $adaEmail => ['no' => 4, 'nama' => 17, 'jabatan' => 13, 'unit' => 15, 'email' => 18, 'waktu' => 8, 'ttd' => 12, 'foto' => 13],
            $adaEmail             => ['no' => 5, 'nama' => 21, 'jabatan' => 15, 'unit' => 16, 'email' => 20, 'waktu' => 9, 'ttd' => 14],
            $adaFoto              => ['no' => 5, 'nama' => 22, 'jabatan' => 16, 'unit' => 16, 'waktu' => 9, 'ttd' => 16, 'foto' => 16],
            default               => ['no' => 6, 'nama' => 28, 'jabatan' => 20, 'unit' => 20, 'waktu' => 10, 'ttd' => 16],
        };

        $jumlahKolom = 6 + ($adaFoto ? 1 : 0) + ($adaEmail ? 1 : 0);
    @endphp

    <table class="hadir">
        <thead>
            <tr>
                <th style="width:{{ $lebar['no'] }}%">No</th>
                <th style="width:{{ $lebar['nama'] }}%">Nama Lengkap</th>
                <th style="width:{{ $lebar['jabatan'] }}%">Jabatan</th>
                <th style="width:{{ $lebar['unit'] }}%">Unit Kerja</th>
                @if ($adaEmail)
                    <th style="width:{{ $lebar['email'] }}%">Email</th>
                @endif
                <th style="width:{{ $lebar['waktu'] }}%">Waktu Hadir</th>
                <th style="width:{{ $lebar['ttd'] }}%">Tanda Tangan</th>
                @if ($adaFoto)
                    <th style="width:{{ $lebar['foto'] }}%">Foto</th>
                @endif
            </tr>
        </thead>
        <tbody>
        @forelse ($absensis as $a)
            <tr>
                <td class="c">{{ $loop->iteration }}</td>
                <td>{{ $a->nama_lengkap }}</td>
                <td>{{ $a->jabatan }}</td>
                <td>{{ $a->unit_kerja }}</td>
                @if ($adaEmail)
                    <td class="email">{{ $a->email ?: '-' }}</td>
                @endif
                <td class="c">{{ $a->waktu_hadir->format('d/m/Y') }}<br>{{ $a->waktu_hadir->format('H:i') }}</td>
                <td class="c ttd">
                    @if ($a->tanda_tangan)
                        <img src="{{ $a->tanda_tangan }}" alt="">
                    @endif
                </td>
                @if ($adaFoto)
                    <td class="c foto">
                        @if ($a->foto)
                            <img src="{{ $a->foto }}" alt="">
                        @else
                            -
                        @endif
                    </td>
                @endif
            </tr>
        @empty
            <tr>
                <td colspan="{{ $jumlahKolom }}" class="c" style="padding: 18px;">
                    Belum ada peserta yang hadir.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="cetak">
        Dicetak oleh {{ $dicetakOleh }} pada {{ $dicetakPada->translatedFormat('d F Y, H:i') }} WIB
    </div>
</body>
</html>
