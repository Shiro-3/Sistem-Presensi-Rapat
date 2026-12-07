@extends('layouts.app')

@section('title', $rapat->judul_rapat)

@push('styles')
<style>
    .ttd-thumb { height: 40px; width: auto; background: #fff; border: 1px solid #dee2e6;
        border-radius: .375rem; padding: 2px; cursor: zoom-in; }
    .foto-thumb { height: 48px; width: 48px; object-fit: cover; border: 1px solid #dee2e6;
        border-radius: .375rem; cursor: zoom-in; }
</style>
@endpush

@section('content')
    @include('admin._nav')

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    {{-- Info rapat --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 1rem;">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between gap-3">
                <div>
                    <span class="badge rounded-pill {{ $rapat->isAktif() ? 'text-bg-success' : 'text-bg-secondary' }} mb-2">
                        {{ $rapat->status_label }}
                    </span>
                    @if ($rapat->minta_foto)
                        <span class="badge rounded-pill text-bg-info mb-2">
                            <i class="bi bi-camera me-1"></i>Foto bukti diminta
                        </span>
                    @endif
                    @if ($rapat->minta_email)
                        <span class="badge rounded-pill text-bg-info mb-2">
                            <i class="bi bi-envelope me-1"></i>Email diminta
                        </span>
                    @endif
                    <h1 class="h5 fw-bold mb-0">{{ $rapat->judul_rapat }}</h1>
                </div>
                <div class="d-flex flex-wrap gap-2 align-self-start">
                    <button type="button" class="btn btn-outline-secondary" id="btnSalin"
                            data-url="{{ route('rapat.form', $rapat->slug) }}">
                        <i class="bi bi-link-45deg me-1"></i>Bagikan
                    </button>
                    @unless ($rapat->undangan_path)
                        <button type="button" class="btn btn-outline-primary btn-upload-dokumen"
                                data-bs-toggle="modal" data-bs-target="#uploadDokumenModal"
                                data-jenis="undangan" data-url="{{ route('admin.rapat.dokumen.upload', [$rapat->id, 'undangan']) }}">
                            <i class="bi bi-upload me-1"></i>Undangan
                        </button>
                    @endunless
                    @unless ($rapat->notulensi_path)
                        <button type="button" class="btn btn-outline-primary btn-upload-dokumen"
                                data-bs-toggle="modal" data-bs-target="#uploadDokumenModal"
                                data-jenis="notulensi" data-url="{{ route('admin.rapat.dokumen.upload', [$rapat->id, 'notulensi']) }}">
                            <i class="bi bi-upload me-1"></i>Notulensi
                        </button>
                    @endunless
                    @if ($rapat->undangan_path)
                        <a href="{{ route('admin.rapat.dokumen.download', [$rapat->id, 'undangan']) }}"
                           class="btn btn-outline-success" title="{{ $rapat->undangan_name }}">
                            <i class="bi bi-download me-1"></i>Undangan
                        </a>
                    @endif
                    @if ($rapat->notulensi_path)
                        <a href="{{ route('admin.rapat.dokumen.download', [$rapat->id, 'notulensi']) }}"
                           class="btn btn-outline-success" title="{{ $rapat->notulensi_name }}">
                            <i class="bi bi-download me-1"></i>Notulensi
                        </a>
                    @endif
                    @if ($rapat->foto_rapat_path)
                        <a href="{{ route('admin.rapat.dokumen.download', [$rapat->id, 'foto']) }}"
                           class="btn btn-outline-success" title="{{ $rapat->foto_rapat_name }}">
                            <i class="bi bi-download me-1"></i>Foto Bukti
                        </a>
                    @endif
                    <a href="{{ route('admin.rapat.pdf', $rapat->id) }}" class="btn btn-danger">
                        <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                    </a>
                </div>
            </div>

            <hr>

            <div class="row g-2 small">
                <div class="col-12 col-md-4"><i class="bi bi-calendar-event me-2 text-primary"></i>{{ $rapat->tanggal_rapat->translatedFormat('l, d F Y') }}</div>
                <div class="col-12 col-md-4"><i class="bi bi-clock me-2 text-primary"></i>{{ substr($rapat->jam_mulai, 0, 5) }} – {{ substr($rapat->jam_selesai, 0, 5) }} WIB</div>
                <div class="col-12 col-md-4"><i class="bi bi-people-fill me-2 text-primary"></i><strong>{{ $rapat->absensis_count }}</strong> peserta hadir</div>
                <div class="col-12"><i class="bi bi-geo-alt me-2 text-primary"></i><strong>{{ $rapat->tipe_lokasi }}</strong>: {!! nl2br(e($rapat->detail_lokasi)) !!}</div>
            </div>
        </div>
    </div>

    {{-- Unggah dokumen rapat --}}
    <div class="modal fade" id="uploadDokumenModal" tabindex="-1" aria-labelledby="uploadDokumenTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="formUploadDokumen" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="jenis_dokumen" id="jenisDokumen">
                    <div class="modal-header">
                        <h2 class="modal-title fs-6" id="uploadDokumenTitle">Unggah dokumen</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <label for="dokumen" class="form-label" id="dokumenLabel">Pilih file</label>
                        <input type="file" name="dokumen" id="dokumen"
                               class="form-control @error('dokumen') is-invalid @enderror"
                               accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                               aria-describedby="dokumenHelp @if($errors->has('dokumen')) dokumenError @endif" required>
                        <div class="form-text" id="dokumenHelp">Format PDF, DOC, atau DOCX. Maksimal 10 MB.</div>
                        @error('dokumen')
                            <div class="invalid-feedback d-block" id="dokumenError" role="alert">{{ $message }}</div>
                        @enderror
                        <div class="mb-3 d-none" id="fotoRapatField">
                            <label for="fotoRapat" class="form-label">Foto Bukti Rapat</label>
                            <input type="file" name="foto_rapat" id="fotoRapat"
                                   class="form-control @error('foto_rapat') is-invalid @enderror"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                   aria-describedby="fotoRapatHelp @if($errors->has('foto_rapat')) fotoRapatError @endif">
                            <div class="form-text" id="fotoRapatHelp">Format JPG, PNG, atau WebP. Maksimal 5 MB. Foto akan diunggah bersama notulensi.</div>
                            @error('foto_rapat')
                                <div class="invalid-feedback d-block" id="fotoRapatError" role="alert">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i><span id="uploadSubmitLabel">Unggah File</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Daftar peserta --}}
    <div class="card border-0 shadow-sm" style="border-radius: 1rem;">
        <div class="card-header bg-white fw-bold" style="border-radius: 1rem 1rem 0 0;">Daftar Peserta Hadir</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Nama</th>
                        <th>Jabatan</th>
                        <th>Unit Kerja</th>
                        @if ($rapat->minta_email)
                            <th>Email</th>
                        @endif
                        <th>Waktu Hadir</th>
                        <th>Tanda Tangan</th>
                        @if ($rapat->minta_foto)
                            <th>Foto</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                @forelse ($absensis as $a)
                    <tr>
                        <td>{{ $absensis->firstItem() + $loop->index }}</td>
                        <td class="fw-semibold">{{ $a->nama_lengkap }}</td>
                        <td>{{ $a->jabatan }}</td>
                        <td>{{ $a->unit_kerja }}</td>
                        @if ($rapat->minta_email)
                            <td class="text-break">{{ $a->email ?: '-' }}</td>
                        @endif
                        <td class="small text-nowrap">
                            {{ $a->waktu_hadir->translatedFormat('d M Y') }}<br>
                            <span class="text-secondary">{{ $a->waktu_hadir->format('H:i:s') }}</span>
                        </td>
                        <td>
                            <img src="{{ route('admin.absensi.ttd', $a->id) }}" loading="lazy"
                                 class="ttd-thumb preview-img" alt="Tanda tangan {{ $a->nama_lengkap }}"
                                 data-nama="{{ $a->nama_lengkap }}" data-jenis="Tanda tangan">
                        </td>
                        @if ($rapat->minta_foto)
                            <td>
                                <img src="{{ route('admin.absensi.foto', $a->id) }}" loading="lazy"
                                     class="foto-thumb preview-img" alt="Foto {{ $a->nama_lengkap }}"
                                     data-nama="{{ $a->nama_lengkap }}" data-jenis="Foto">
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 6 + ($rapat->minta_foto ? 1 : 0) + ($rapat->minta_email ? 1 : 0) }}" class="text-center text-secondary py-5">
                            Belum ada peserta yang hadir.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-center mt-4">
        {{ $absensis->links('pagination::bootstrap-5') }}
    </div>

    {{-- Modal pratinjau (tanda tangan & foto) --}}
    <div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-6" id="previewModalTitle">Pratinjau</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="previewModalImg" src="" alt="Pratinjau" class="img-fluid border rounded bg-white">
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
@php
    $uploadUrls = [
        'undangan' => route('admin.rapat.dokumen.upload', [$rapat->id, 'undangan']),
        'notulensi' => route('admin.rapat.dokumen.upload', [$rapat->id, 'notulensi']),
    ];
    $unggahGagal = $errors->has('dokumen') || $errors->has('foto_rapat');
@endphp
<script>
(() => {
    // Pilih endpoint dan label modal sesuai jenis dokumen rapat.
    const uploadModalElement = document.getElementById('uploadDokumenModal');
    const uploadModal = new bootstrap.Modal(uploadModalElement);
    const uploadForm = document.getElementById('formUploadDokumen');
    const jenisInput = document.getElementById('jenisDokumen');
    const uploadTitle = document.getElementById('uploadDokumenTitle');
    const dokumenLabel = document.getElementById('dokumenLabel');
    const fotoRapatField = document.getElementById('fotoRapatField');
    const fotoRapatInput = document.getElementById('fotoRapat');
    const uploadSubmitLabel = document.getElementById('uploadSubmitLabel');
    const uploadUrls = @json($uploadUrls);
    const labelJenis = { undangan: 'Undangan', notulensi: 'Notulensi' };

    function siapkanUnggah(jenis, url) {
        if (!Object.hasOwn(labelJenis, jenis)) return false;

        jenisInput.value = jenis;
        uploadForm.action = url;
        uploadTitle.textContent = `Unggah ${labelJenis[jenis]} Rapat`;
        dokumenLabel.textContent = `File ${labelJenis[jenis]}`;
        const unggahDenganFoto = jenis === 'notulensi';
        fotoRapatField.classList.toggle('d-none', !unggahDenganFoto);
        fotoRapatInput.required = unggahDenganFoto;
        uploadSubmitLabel.textContent = unggahDenganFoto ? 'Unggah Notulensi' : 'Unggah File';
        return true;
    }

    uploadModalElement.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        if (trigger) siapkanUnggah(trigger.dataset.jenis, trigger.dataset.url);
    });

    // Buka kembali dialog jika validasi server menolak unggahan.
    const unggahGagal = @json($unggahGagal);
    const jenisSebelumnya = @json(old('jenis_dokumen'));
    if (unggahGagal && uploadUrls[jenisSebelumnya] && siapkanUnggah(jenisSebelumnya, uploadUrls[jenisSebelumnya])) {
        uploadModal.show();
    }

    // Pratinjau tanda tangan / foto
    const modal = new bootstrap.Modal(document.getElementById('previewModal'));
    document.querySelectorAll('.preview-img').forEach(img => {
        img.addEventListener('click', () => {
            document.getElementById('previewModalImg').src = img.src;
            document.getElementById('previewModalTitle').textContent = img.dataset.jenis + ': ' + img.dataset.nama;
            modal.show();
        });
    });

    // Salin link presensi
    document.getElementById('btnSalin').addEventListener('click', async (e) => {
        const url = e.currentTarget.dataset.url;
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(url);
                showToast('Link presensi disalin ke clipboard');
                return;
            }
        } catch (err) { /* lanjut ke fallback */ }
        window.prompt('Salin link presensi (Ctrl+C):', url);
    });
})();
</script>
@endpush
