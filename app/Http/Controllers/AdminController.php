<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRapatRequest;
use App\Models\Absensi;
use App\Models\Rapat;
use App\Models\RapatDokumen;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    private const DOKUMEN_RAPAT = [
        'undangan' => ['path' => 'undangan_path', 'name' => 'undangan_name', 'label' => 'Undangan'],
        'notulensi' => ['path' => 'notulensi_path', 'name' => 'notulensi_name', 'label' => 'Notulensi'],
    ];

    private const FOTO_RAPAT = ['path' => 'foto_rapat_path', 'name' => 'foto_rapat_name', 'label' => 'Foto Bukti Rapat'];

    private const FILTERS = [
        'semua'   => 'Semua',
        'aktif'   => 'Aktif',
        'selesai' => 'Selesai',
    ];

    /** Dashboard: statistik + daftar rapat */
    public function dashboard(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $filter = $request->query('status', 'semua');

        if (! array_key_exists($filter, self::FILTERS)) {
            $filter = 'semua';
        }

        $stats = [
            'total'   => Rapat::count(),
            'aktif'   => Rapat::aktif()->count(),
            'selesai' => Rapat::selesai()->count(),
            'hadir'   => Absensi::count(),
        ];

        $rapats = Rapat::query()
            ->withCount('absensis')
            ->cari($search)
            ->when($filter === 'aktif', fn ($q) => $q->aktif())
            ->when($filter === 'selesai', fn ($q) => $q->selesai())
            ->orderByDesc('tanggal_rapat')
            ->orderByDesc('jam_mulai')
            ->paginate(15)
            ->withQueryString();

        return view('admin.dashboard', [
            'stats'         => $stats,
            'rapats'        => $rapats,
            'search'        => $search,
            'filter'        => $filter,
            'filterOptions' => self::FILTERS,
        ]);
    }

    public function create(): View
    {
        return view('admin.create', ['tipeLokasi' => Rapat::TIPE_LOKASI]);
    }

    public function store(StoreRapatRequest $request): RedirectResponse
    {
        $rapat = new Rapat($request->validated());
        $rapat->slug       = (Str::slug($rapat->judul_rapat) ?: 'rapat') . '-' . Str::lower(Str::random(6));
        $rapat->status     = 'aktif';
        $rapat->minta_foto  = $request->boolean('minta_foto') ? 1 : 0;
        $rapat->minta_email = $request->boolean('minta_email') ? 1 : 0;
        $rapat->save();

        return redirect()
            ->route('admin.rapat.show', $rapat->id)
            ->with('success', 'Rapat berhasil dibuat. Bagikan link presensi kepada peserta.');
    }

    /** Detail rapat + daftar peserta */
    public function show(int $id): View
    {
        $rapat = Rapat::withCount('absensis')->findOrFail($id);

        // Kolom tanda_tangan (base64) sengaja tidak dimuat di daftar agar halaman ringan;
        // gambarnya diambil per baris lewat route admin.absensi.ttd.
        $absensis = $rapat->absensis()
            ->select(['id', 'rapat_id', 'nama_lengkap', 'jabatan', 'unit_kerja', 'email', 'waktu_hadir'])
            ->orderBy('waktu_hadir')
            ->paginate(25);

        return view('admin.show', compact('rapat', 'absensis'));
    }

    /** Upload atau ganti dokumen pada satu rapat. */
    public function uploadDokumen(Request $request, int $id, string $jenis): RedirectResponse
    {
        $dokumen = self::DOKUMEN_RAPAT[$jenis] ?? abort(404);
        $rules = [
            'dokumen' => [$jenis === 'notulensi' ? 'required_without:foto_rapat' : 'required', 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'jenis_dokumen' => ['required', 'in:undangan,notulensi', "in:{$jenis}"],
            'foto_rapat' => $jenis === 'notulensi'
                ? ['required_without:dokumen', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']
                : ['prohibited'],
        ];
        $data = $request->validate($rules, [
            'dokumen.required' => 'Pilih file PDF, DOC, atau DOCX terlebih dahulu.',
            'dokumen.file' => 'File yang dipilih tidak valid.',
            'dokumen.mimes' => 'Dokumen harus berformat PDF, DOC, atau DOCX.',
            'dokumen.max' => 'Ukuran dokumen maksimal 10 MB.',
            'dokumen.required_without' => 'Pilih file notulensi atau foto bukti rapat.',
            'foto_rapat.required_without' => 'Pilih file notulensi atau foto bukti rapat.',
            'foto_rapat.image' => 'File bukti harus berupa gambar.',
            'foto_rapat.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WebP.',
            'foto_rapat.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $this->simpanBerkasRapat($id, [
            $jenis => $data['dokumen'] ?? null,
            'foto' => $data['foto_rapat'] ?? null,
        ]);

        return redirect()->route('admin.rapat.show', $id)
            ->with('success', 'Dokumen rapat berhasil diunggah.');
    }

    /** Kelola file rapat melalui satu formulir. */
    public function simpanDokumenRapat(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'notulensi' => ['required_without_all:foto_rapat,undangan', 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'foto_rapat' => ['required_without_all:notulensi,undangan', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'undangan' => ['required_without_all:notulensi,foto_rapat', 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ], [
            'notulensi.required_without_all' => 'Pilih minimal satu file untuk diunggah.',
            'foto_rapat.required_without_all' => 'Pilih minimal satu file untuk diunggah.',
            'undangan.required_without_all' => 'Pilih minimal satu file untuk diunggah.',
            'notulensi.mimes' => 'Notulensi harus berformat PDF, DOC, atau DOCX.',
            'undangan.mimes' => 'Undangan harus berformat PDF, DOC, atau DOCX.',
            'foto_rapat.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WebP.',
        ]);

        $this->simpanBerkasRapat($id, [
            'notulensi' => $data['notulensi'] ?? null,
            'foto' => $data['foto_rapat'] ?? null,
            'undangan' => $data['undangan'] ?? null,
        ]);

        return redirect()->route('admin.rapat.show', $id)
            ->with('success', 'Dokumen rapat berhasil disimpan.');
    }

    private function simpanBerkasRapat(int $id, array $files): void
    {
        $metadata = self::DOKUMEN_RAPAT + ['foto' => self::FOTO_RAPAT];
        $baru = [];
        foreach (array_filter($files) as $jenis => $file) {
            $baru[$jenis] = [
                'berkas' => $this->siapkanDokumen($file, $id),
                'nama' => $this->namaFileAman($file, "{$jenis}.{$file->extension()}"),
            ];
        }

        $lama = DB::transaction(function () use ($id, $metadata, $baru) {
            $rapat = Rapat::lockForUpdate()->findOrFail($id);
            $lama = [];
            foreach ($baru as $jenis => $data) {
                $kolom = $metadata[$jenis];
                $lama[] = $rapat->{$kolom['path']};
                RapatDokumen::updateOrCreate(['rapat_id' => $id, 'jenis' => $jenis], $data['berkas']);
                $rapat->{$kolom['path']} = $data['berkas']['path'];
                $rapat->{$kolom['name']} = $data['nama'];
            }
            $rapat->save();
            return array_filter($lama);
        });

        // Hapus salinan lama pada disk lokal bila masih tersedia.
        if ($lama) {
            Storage::disk('local')->delete($lama);
        }
    }

    private function siapkanDokumen(UploadedFile $file, int $id): array
    {
        $isi = file_get_contents($file->getRealPath());
        if ($isi === false) {
            throw new \RuntimeException('File unggahan tidak dapat dibaca.');
        }

        return [
            'path' => "rapat/{$id}/dokumen/" . Str::uuid() . '.' . $file->extension(),
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'isi' => base64_encode($isi),
        ];
    }

    /** Unduh salah satu dokumen yang terhubung ke rapat. */
    public function downloadDokumen(int $id, string $jenis)
    {
        $dokumen = $jenis === 'foto'
            ? self::FOTO_RAPAT
            : (self::DOKUMEN_RAPAT[$jenis] ?? abort(404));
        $rapat = Rapat::findOrFail($id);
        $path = $rapat->{$dokumen['path']};

        $tersimpan = RapatDokumen::where('rapat_id', $id)
            ->where('jenis', $jenis)->where('path', $path)->first();
        if ($tersimpan) {
            $isi = base64_decode($tersimpan->isi, true);
            abort_if($isi === false, 404);
            $nama = $rapat->{$dokumen['name']} ?: basename($path);
            $fallback = 'dokumen.' . pathinfo($path, PATHINFO_EXTENSION);
            return response($isi, 200, [
                'Content-Type' => $tersimpan->mime,
                'Content-Disposition' => \Symfony\Component\HttpFoundation\HeaderUtils::makeDisposition('attachment', $nama, $fallback),
                'Cache-Control' => 'private, no-store',
            ]);
        }

        // Dokumen lama tetap dapat diunduh jika file lokalnya tersedia.
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $rapat->{$dokumen['name']}, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function namaFileAman(UploadedFile $file, string $fallback): string
    {
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?: $fallback;

        return mb_substr($name, 0, 240);
    }

    /** Menyajikan gambar tanda tangan (hanya untuk admin yang login) */
    /** Menyajikan gambar tanda tangan (hanya untuk admin yang login) */
    /** Menyajikan gambar tanda tangan (hanya untuk admin yang login) */
    public function tandaTangan(int $id): Response
    {
        return $this->gambarResponse(Absensi::select(['id', 'tanda_tangan'])->findOrFail($id)->tanda_tangan);
    }

    /** Menyajikan foto bukti kehadiran (hanya untuk admin yang login) */
    public function foto(int $id): Response
    {
        return $this->gambarResponse(Absensi::select(['id', 'foto'])->findOrFail($id)->foto);
    }

    private function gambarResponse(?string $raw): Response
    {
        if (blank($raw)) {
            abort(404);
        }

        $pos = strpos($raw, ',');
        if ($pos === false || ! preg_match('#^data:(image/(?:png|jpeg));base64$#', substr($raw, 0, $pos), $m)) {
            abort(404);
        }

        $binary = base64_decode(substr($raw, $pos + 1), true);
        if ($binary === false) {
            abort(404);
        }

        return response($binary, 200, [
            'Content-Type'           => $m[1],
            'Cache-Control'          => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
    /** Ubah foto base64 menjadi thumbnail JPEG kecil khusus untuk PDF */
    private function fotoUntukPdf(?string $raw, int $tinggi = 160): ?string
    {
        if (blank($raw)) {
            return null;
        }

        $pos = strpos($raw, ',');
        if ($pos === false) {
            return null;
        }

        $binary = base64_decode(substr($raw, $pos + 1), true);
        if ($binary === false) {
            return null;
        }

        $img = @imagecreatefromstring($binary);
        if ($img === false) {
            return null;
        }

        $w = imagesx($img);
        $h = imagesy($img);

        if ($h > $tinggi) {
            $kecil = imagescale($img, (int) round($w * $tinggi / $h), $tinggi);
            if ($kecil !== false) {
                $img = $kecil;
            }
        }

        ob_start();
        imagejpeg($img, null, 70);
        $jpeg = ob_get_clean();

        return 'data:image/jpeg;base64,' . base64_encode($jpeg);
    }

    /** Unduh rekap kehadiran dalam PDF */
    public function exportPdf(int $id)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        $rapat = Rapat::with(['absensis' => fn ($q) => $q->orderBy('waktu_hadir')])->findOrFail($id);

        // Foto bukti: kecilkan dulu agar PDF tidak membengkak
        if ($rapat->minta_foto) {
            foreach ($rapat->absensis as $absensi) {
                $absensi->foto = $this->fotoUntukPdf($absensi->foto);
            }
        }

        $pdf = Pdf::loadView('admin.pdf_rekap', [
            'rapat'       => $rapat,
            'absensis'    => $rapat->absensis,
            'instansi'    => config('instansi'),
            'logo'        => $this->logoDataUri(),
            'dicetakOleh' => Auth::user()->name,
            'dicetakPada' => now(),
        ])->setPaper('a4', 'portrait');

        // Render dulu, lalu tambahkan nomor halaman pada canvas
        $pdf->output();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font   = $dompdf->getFontMetrics()->get_font('Helvetica', 'normal');
        $canvas->page_text(
            $canvas->get_width() - 120,
            $canvas->get_height() - 28,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font, 8, [0.4, 0.4, 0.4]
        );

        $judul = Str::of($rapat->judul_rapat)
            ->ascii()
            ->replaceMatches('/[^A-Za-z0-9]+/', '-')
            ->trim('-')
            ->limit(80, '')
            ->toString();

        return $pdf->download('Rekap-Absensi-' . ($judul ?: 'Rapat') . '.pdf');
    }
    
    /** Logo instansi sebagai data URI (lebih andal daripada path file di Windows) */
    private function logoDataUri(): ?string
    {
        $logo = config('instansi.logo');
        $path = $logo ? public_path($logo) : null;

        if (! $path || ! is_file($path)) {
            return null;
        }

        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png'         => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default       => null,
        };

        return $mime ? 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path)) : null;
    }
    /** Hapus satu rapat beserta seluruh data kehadirannya */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $rapat = Rapat::findOrFail($id);
        $dokumenPaths = array_filter([$rapat->undangan_path, $rapat->notulensi_path, $rapat->foto_rapat_path]);

        DB::transaction(function () use ($rapat) {
            $rapat->absensis()->delete();
            $rapat->delete();
        });

        Storage::disk('local')->delete($dokumenPaths);

        return $this->kembaliKeDashboard($request)
            ->with('success', "Rapat \"{$rapat->judul_rapat}\" berhasil dihapus.");
    }

    /** Hapus beberapa rapat sekaligus */
    public function destroyMany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct'],
        ], [
            'ids.required' => 'Pilih minimal satu rapat yang akan dihapus.',
        ]);

        $rapats = Rapat::whereIn('id', $data['ids'])
            ->get(['id', 'undangan_path', 'notulensi_path', 'foto_rapat_path']);
        $dokumenPaths = $rapats->flatMap(fn (Rapat $rapat) => [
            $rapat->undangan_path,
            $rapat->notulensi_path,
            $rapat->foto_rapat_path,
        ])->filter()->all();

        $jumlah = DB::transaction(function () use ($data) {
            Absensi::whereIn('rapat_id', $data['ids'])->delete();

            return Rapat::whereIn('id', $data['ids'])->delete();
        });

        Storage::disk('local')->delete($dokumenPaths);

        return $this->kembaliKeDashboard($request)
            ->with('success', "{$jumlah} rapat berhasil dihapus.");
    }

    /** Kembali ke dashboard dengan pencarian/filter yang sedang aktif (halaman 1) */
    private function kembaliKeDashboard(Request $request): RedirectResponse
    {
        return redirect()->route('admin.dashboard', array_filter($request->only(['q', 'status'])));
    }

}
