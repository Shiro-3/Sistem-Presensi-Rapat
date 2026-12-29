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
                    <button type="button" class="btn btn-outline-primary"
                            data-bs-toggle="modal" data-bs-target="#uploadDokumenModal">
                        <i class="bi bi-file-earmark-text me-1"></i>Kelola Dokumen
                    </button>
                    @php
                        $dokumenUnduhan = [
                            'undangan' => ['label' => 'Undangan', 'path' => $rapat->undangan_path, 'nama' => $rapat->undangan_name],
                            'notulensi' => ['label' => 'Notulensi', 'path' => $rapat->notulensi_path, 'nama' => $rapat->notulensi_name],
                            'foto' => ['label' => 'Foto Bukti Rapat', 'path' => $rapat->foto_rapat_path, 'nama' => $rapat->foto_rapat_name],
                        ];
                        $adaDokumen = collect($dokumenUnduhan)->contains(fn ($dokumen) => filled($dokumen['path']));
                    @endphp
                    @if ($adaDokumen)
                        <button type="button" class="btn btn-outline-success"
                                data-bs-toggle="modal" data-bs-target="#unduhDokumenModal">
                            <i class="bi bi-download me-1"></i>Unduh Dokumen
                        </button>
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

    @if ($adaDokumen)
        <div class="modal fade" id="unduhDokumenModal" tabindex="-1" aria-labelledby="unduhDokumenTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-6" id="unduhDokumenTitle">Unduh Dokumen Rapat</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="list-group list-group-flush">
                            @foreach ($dokumenUnduhan as $jenis => $dokumen)
                                <div class="list-group-item d-flex align-items-center justify-content-between gap-3 px-0">
                                    <div class="text-break">
                                        <div class="fw-semibold">{{ $dokumen['label'] }}</div>
                                        @if ($dokumen['path'] && $dokumen['nama'])
                                            <small class="text-secondary">{{ $dokumen['nama'] }}</small>
                                        @endif
                                    </div>
                                    @if ($dokumen['path'])
                                        <a class="btn btn-outline-success btn-sm flex-shrink-0"
                                           href="{{ route('admin.rapat.dokumen.download', [$rapat->id, $jenis]) }}"
                                           aria-label="Unduh {{ $dokumen['label'] }}">
                                            <i class="bi bi-download me-1"></i>Unduh
                                        </a>
                                    @else
                                        <span class="small text-secondary flex-shrink-0">Belum diunggah</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Kelola dokumen rapat --}}
    <div class="modal fade" id="uploadDokumenModal" tabindex="-1" aria-labelledby="uploadDokumenTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.rapat.dokumen.simpan', $rapat->id) }}"
                      id="formUploadDokumen" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title fs-6" id="uploadDokumenTitle">Kelola Dokumen Rapat</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-secondary small">Pilih hanya file yang ingin diunggah atau diganti. File lain tetap tersimpan.</p>
                        @foreach ([
                            'undangan' => ['label' => 'File Undangan', 'accept' => '.pdf,.doc,.docx', 'help' => 'Format PDF, DOC, atau DOCX. Maksimal 10 MB.'],
                            'notulensi' => ['label' => 'File Notulensi', 'accept' => '.pdf,.doc,.docx', 'help' => 'Format PDF, DOC, atau DOCX. Maksimal 10 MB.'],
                            'foto_rapat' => ['label' => 'Foto Bukti Rapat', 'accept' => '.jpg,.jpeg,.png,.webp', 'help' => 'Format JPG, PNG, atau WebP. Maksimal 5 MB.'],
                        ] as $field => $info)
                            <div class="mb-3">
                                <label for="file-{{ $field }}" class="form-label">{{ $info['label'] }}</label>
                                <input type="file" name="{{ $field }}" id="file-{{ $field }}"
                                       class="form-control @error($field) is-invalid @enderror"
                                       accept="{{ $info['accept'] }}" aria-describedby="help-{{ $field }} @error($field) error-{{ $field }} @enderror">
                                <div class="form-text" id="help-{{ $field }}">{{ $info['help'] }}</div>
                                @error($field)
                                    <div class="invalid-feedback d-block" id="error-{{ $field }}" role="alert">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class=""></i>Simpan</button>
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
<script>
(() => {
    const uploadModalElement = document.getElementById('uploadDokumenModal');
    const uploadModal = new bootstrap.Modal(uploadModalElement);
    const uploadForm = document.getElementById('formUploadDokumen');
    const files = [...uploadForm.querySelectorAll('input[type="file"]')];
    const hapusPesanPilihan = () => files[0].setCustomValidity('');

    files.forEach(input => input.addEventListener('change', hapusPesanPilihan));
    uploadForm.addEventListener('submit', (event) => {
        if (!files.some(input => input.files.length)) {
            event.preventDefault();
            files[0].setCustomValidity('Pilih minimal satu file untuk diunggah.');
            files[0].reportValidity();
        }
    });
    uploadModalElement.addEventListener('hidden.bs.modal', () => {
        uploadForm.reset();
        hapusPesanPilihan();
    });

    @if ($errors->has('notulensi') || $errors->has('foto_rapat') || $errors->has('undangan'))
        uploadModal.show();
    @endif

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
