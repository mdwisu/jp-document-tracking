@extends('layouts.app')

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ isset($link) ? route('vehicles.public.index', $link->token) : route('vehicles.index') }}">Data Mobil</a></li>
        <li class="breadcrumb-item active">{{ $vehicle->no_polisi }}</li>
    </ol>
</nav>

@php
    $isAdminView = ! isset($link);
    $allDocTypes = [
        'barcode' => 'Barcode',
        'stnk' => 'STNK',
        'kir' => 'KIR',
        'pajak' => 'Pajak',
        'foto_depan' => 'Tampak Depan',
        'foto_belakang' => 'Tampak Belakang',
        'foto_kiri' => 'Tampak Kiri',
        'foto_kanan' => 'Tampak Kanan',
        'foto_depan_kiri' => 'Serong Depan Kiri',
        'foto_depan_kanan' => 'Serong Depan Kanan',
        'foto_belakang_kiri' => 'Serong Belakang Kiri',
        'foto_belakang_kanan' => 'Serong Belakang Kanan',
    ];
    $unclassifiedFiles = $vehicle->unclassifiedFiles();
    $needsCompletion = $vehicle->mobil_id === \App\Services\StorageRecoveryService::PLACEHOLDER_MOBIL_UUID
        || str_contains($vehicle->no_polisi, 'Perlu Dilengkapi');
    $openVehicleEdit = $isAdminView && ($errors->any() || $needsCompletion);
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
        <i class="bi bi-truck me-2"></i>{{ $vehicle->no_polisi }}
        @if($needsCompletion)
            <span class="badge bg-warning-subtle text-warning fs-6 align-middle ms-1">Perlu Dilengkapi</span>
        @endif
    </h4>
    <div class="d-flex gap-2">
        @if($isAdminView)
            <button type="button" class="btn btn-outline-primary btn-sm" onclick="toggleVehicleEdit()">
                <i class="bi bi-pencil-square me-1"></i><span id="toggleVehicleEditLabel">{{ $openVehicleEdit ? 'Tutup Edit' : 'Edit Data' }}</span>
            </button>
        @endif
        <form action="{{ isset($link) ? route('vehicles.public.destroy', ['link' => $link->token, 'vehicle' => $vehicle]) : route('vehicles.destroy', $vehicle) }}" method="POST" onsubmit="return confirm('Hapus data mobil ini beserta berkasnya?');">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Hapus</button>
        </form>
    </div>
</div>

@if($isAdminView && $unclassifiedFiles->isNotEmpty())
<div class="card mb-3 border-warning">
    <div class="card-header bg-warning-subtle text-dark d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-exclamation-circle me-1"></i>Berkas Belum Diklasifikasi ({{ $unclassifiedFiles->count() }} file)</span>
        <span class="small text-muted">Preview berkas lalu pilih jenis &amp; tanggal jatuh temponya</span>
    </div>
    <div class="card-body p-0">
        <table class="table mb-0 align-middle">
            <thead><tr>
                <th class="ps-3">Preview</th>
                <th>File &amp; Waktu Upload</th>
                <th>Tetapkan Jenis &amp; Jatuh Tempo</th>
                <th></th>
            </tr></thead>
            <tbody>
                @foreach($unclassifiedFiles as $uf)
                    @php($isImg = preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $uf->stored_filename))
                    <tr>
                        <td class="ps-3" style="width:110px;">
                            @if($isImg)
                                <img src="{{ route('vehicleFiles.preview', $uf) }}" alt="{{ $uf->original_filename }}" class="img-thumbnail" style="max-width:96px;max-height:72px;cursor:pointer;" loading="lazy" onclick="previewFile('{{ route('vehicleFiles.preview', $uf) }}', '{{ $uf->original_filename }}')">
                            @else
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="previewFile('{{ route('vehicleFiles.preview', $uf) }}', '{{ $uf->original_filename }}')"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</button>
                            @endif
                        </td>
                        <td>
                            <div class="small fw-semibold text-break">{{ $uf->original_filename }}</div>
                            <div class="small text-muted">{{ $uf->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB · {{ $uf->file_size_formatted }}</div>
                        </td>
                        <td>
                            <form action="{{ route('vehicleFiles.update', $uf) }}" method="POST" class="d-flex flex-wrap align-items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="type" class="form-select form-select-sm" style="width:auto;" required>
                                    <option value="">-- Pilih Jenis --</option>
                                    @foreach($allDocTypes as $tKey => $tLabel)
                                        <option value="{{ $tKey }}">{{ $tLabel }}</option>
                                    @endforeach
                                </select>
                                <input type="date" name="expiry_date" class="form-control form-control-sm" style="width:auto;" title="Tanggal jatuh tempo (untuk STNK/KIR/Pajak)">
                                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button>
                            </form>
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-1 flex-nowrap">
                                <button class="btn btn-sm btn-outline-secondary" onclick="previewFile('{{ route('vehicleFiles.preview', $uf) }}', '{{ $uf->original_filename }}')"><i class="bi bi-eye"></i></button>
                                <a href="{{ route('vehicleFiles.download', $uf) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                                @php($f = $uf)
                                @include('vehicles.partials.delete-file')
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="row g-3">
    <div class="col-md-5">
        <div class="card"><div class="card-body">
            <h6 class="text-muted text-uppercase small mb-3">Data Mobil</h6>
            <dl class="row mb-0 {{ $openVehicleEdit ? 'd-none' : '' }}" id="vehicleViewBox">
                <dt class="col-5">Kode Mobil</dt><dd class="col-7">{{ $vehicle->kode_mobil }}</dd>
                <dt class="col-5">No Polisi</dt><dd class="col-7">{{ $vehicle->no_polisi }}</dd>
                <dt class="col-5">Depo</dt><dd class="col-7">{{ $depoName ?? $vehicle->kode_depo ?? '-' }}</dd>
            </dl>

            @if($isAdminView)
                <form action="{{ route('vehicles.update', $vehicle) }}" method="POST" id="vehicleEditForm" class="{{ $openVehicleEdit ? '' : 'd-none' }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="mobil_id" id="editMobilId" value="{{ old('mobil_id', $vehicle->mobil_id) }}">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">Cari di Master Logistik (opsional)</label>
                        <input type="text" id="mobilSearchInput" class="form-control form-control-sm" placeholder="Ketik No Polisi / Kode Mobil (min. 2 huruf)..." autocomplete="off">
                        <div id="mobilSearchResults" class="list-group mt-1 shadow-sm" style="max-height:180px;overflow-y:auto;"></div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Kode Mobil <span class="text-danger">*</span></label>
                        <input type="text" name="kode_mobil" id="editKodeMobil" class="form-control form-control-sm" value="{{ old('kode_mobil', $vehicle->kode_mobil) }}" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">No Polisi <span class="text-danger">*</span></label>
                        <input type="text" name="no_polisi" id="editNoPolisi" class="form-control form-control-sm" value="{{ old('no_polisi', str_contains($vehicle->no_polisi, 'Perlu Dilengkapi') ? '' : $vehicle->no_polisi) }}" placeholder="Contoh: B 1234 XYZ" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">Kode Depo</label>
                        <input type="text" name="kode_depo" id="editKodeDepo" class="form-control form-control-sm" value="{{ old('kode_depo', $vehicle->kode_depo) }}" placeholder="Opsional jika tidak tertaut master">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleVehicleEdit()">Batal</button>
                    </div>
                </form>
            @endif
        </div></div>
    </div>
    <div class="col-md-7">
        <div class="card"><div class="card-body p-0">
            <table class="table mb-0 align-middle">
                <thead><tr>
                    <th class="ps-3">Berkas</th>
                    <th>Nama File</th>
                    <th>Jatuh Tempo</th>
                    <th>Ukuran</th>
                    <th></th>
                </tr></thead>
                <tbody>
                    @php($docPeriods = ['stnk' => '5 tahun', 'pajak' => '1 tahun'])
                    @foreach($allDocTypes as $type => $label)
                        @php($f = $vehicle->currentFileOfType($type))
                        <tr>
                            <td class="ps-3 fw-semibold">
                                {{ $label }}
                                @if(isset($docPeriods[$type]))
                                    <div class="fw-normal text-muted" style="font-size:0.75rem;">Masa berlaku {{ $docPeriods[$type] }}</div>
                                @endif
                            </td>
                            @if($f)
                                <td>
                                    @if(str_starts_with($type, 'foto_'))
                                        <img src="{{ isset($link) ? route('vehicles.public.preview', ['link' => $link->token, 'file' => $f]) : route('vehicleFiles.preview', $f) }}" alt="{{ $label }}" class="img-thumbnail d-block mb-1" style="max-width:140px;max-height:100px;" loading="lazy">
                                    @endif
                                    <div class="small text-break">{{ $f->original_filename }}</div>
                                </td>
                                <td>
                                    @if($type === 'barcode' || str_starts_with($type, 'foto_'))
                                        <span class="text-muted">-</span>
                                    @else
                                        {{ $f->expiry_date?->format('d M Y') ?? '-' }}
                                        @php($status = $vehicle->expiryStatus($type))
                                        @if($status === 'expired')
                                            <span class="badge bg-danger-subtle text-danger ms-1">Kadaluarsa</span>
                                        @elseif($status === 'soon')
                                            <span class="badge bg-warning-subtle text-warning ms-1">Segera Habis</span>
                                        @elseif($status === 'ok')
                                            <span class="badge bg-success-subtle text-success ms-1">Aman</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="small text-nowrap">{{ $f->file_size_formatted }}</td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" title="Preview" onclick="previewFile('{{ isset($link) ? route('vehicles.public.preview', ['link' => $link->token, 'file' => $f]) : route('vehicleFiles.preview', $f) }}', '{{ $f->original_filename }}')"><i class="bi bi-eye"></i></button>
                                        <a href="{{ isset($link) ? route('vehicles.public.download', ['link' => $link->token, 'file' => $f]) : route('vehicleFiles.download', $f) }}" class="btn btn-sm btn-outline-primary" title="Unduh"><i class="bi bi-download"></i></a>
                                        @if($isAdminView)
                                            <button type="button" class="btn btn-sm btn-outline-warning" title="Edit jenis / jatuh tempo" onclick="openEditVehicleFile('{{ route('vehicleFiles.update', $f) }}', '{{ $f->type }}', '{{ $f->expiry_date?->format('Y-m-d') ?? '' }}', '{{ e($f->original_filename) }}')"><i class="bi bi-pencil"></i></button>
                                        @endif
                                    @include('vehicles.partials.delete-file')
                                    </div>
                                </td>
                            @else
                                <td colspan="4" class="text-muted">Belum ada</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div></div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-body">
        <h6 class="text-muted text-uppercase small mb-3">Riwayat Dokumen</h6>
        <div class="accordion" id="historyAccordion">
            @foreach(['barcode' => 'Barcode', 'stnk' => 'STNK', 'kir' => 'KIR', 'pajak' => 'Pajak', 'foto_depan' => 'Tampak Depan', 'foto_belakang' => 'Tampak Belakang', 'foto_kiri' => 'Tampak Kiri', 'foto_kanan' => 'Tampak Kanan', 'foto_depan_kiri' => 'Serong Depan Kiri', 'foto_depan_kanan' => 'Serong Depan Kanan', 'foto_belakang_kiri' => 'Serong Belakang Kiri', 'foto_belakang_kanan' => 'Serong Belakang Kanan'] as $type => $label)
                @php($history = $vehicle->historyOfType($type))
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#history-{{ $type }}">
                            {{ $label }} <span class="badge bg-secondary-subtle text-secondary ms-2">{{ $history->count() }} versi</span>
                        </button>
                    </h2>
                    <div id="history-{{ $type }}" class="accordion-collapse collapse" data-bs-parent="#historyAccordion">
                        <div class="accordion-body p-0">
                            @if($history->isEmpty())
                                <p class="text-muted small p-3 mb-0">Belum ada riwayat.</p>
                            @else
                                <table class="table table-sm mb-0 align-middle">
                                    <thead><tr>
                                        <th class="ps-3">Nama File</th>
                                        <th>Diupload</th>
                                        <th>Jatuh Tempo</th>
                                        <th></th>
                                    </tr></thead>
                                    <tbody>
                                        @foreach($history as $f)
                                            <tr>
                                                <td class="ps-3">{{ $f->original_filename }}</td>
                                                <td>{{ $f->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                                                <td>{{ $f->expiry_date?->format('d M Y') ?? '-' }}</td>
                                                <td class="text-end pe-3">
                                                    <div class="d-inline-flex gap-2 flex-nowrap">
                                                        <button class="btn btn-sm btn-outline-secondary" onclick="previewFile('{{ isset($link) ? route('vehicles.public.preview', ['link' => $link->token, 'file' => $f]) : route('vehicleFiles.preview', $f) }}', '{{ $f->original_filename }}')"><i class="bi bi-eye"></i></button>
                                                        <a href="{{ isset($link) ? route('vehicles.public.download', ['link' => $link->token, 'file' => $f]) : route('vehicleFiles.download', $f) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                                                    @include('vehicles.partials.delete-file')
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($isAdminView)
<div class="modal fade" id="editVehicleFileModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editVehicleFileForm" method="POST" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h6 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Berkas Mobil</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-3 text-break" id="editVehicleFileName"></div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jenis Berkas</label>
                    <select name="type" id="editVehicleFileType" class="form-select" required>
                        @foreach($allDocTypes as $optVal => $optLabel)
                            <option value="{{ $optVal }}">{{ $optLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-0" id="editVehicleExpiryGroup">
                    <label class="form-label small fw-semibold">Tanggal Jatuh Tempo</label>
                    <input type="date" name="expiry_date" id="editVehicleFileExpiry" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan</button>
            </div>
        </form>
    </div>
</div>
@endif
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title" id="previewModalLabel">Preview</h6>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 d-flex align-items-center justify-content-center overflow-hidden bg-dark" id="previewBody">
                <img id="previewImg" src="" class="d-none" style="max-width:100%;max-height:100%;object-fit:contain;">
                <iframe id="previewFrame" src="" class="d-none" style="width:100%;height:100%;border:none;"></iframe>
            </div>
        </div>
    </div>
</div>
<script>
(function(){
    window.openEditVehicleFile = function(actionUrl, type, expiryDate, fileName){
        var form = document.getElementById('editVehicleFileForm');
        var typeEl = document.getElementById('editVehicleFileType');
        var expEl = document.getElementById('editVehicleFileExpiry');
        var expGroup = document.getElementById('editVehicleExpiryGroup');
        if (!form || !typeEl || !expEl) return;

        form.action = actionUrl;
        document.getElementById('editVehicleFileName').textContent = fileName;
        typeEl.value = type;
        expEl.value = expiryDate || '';

        function syncExpiryVisibility(){
            var needsExpiry = ['stnk', 'kir', 'pajak'].indexOf(typeEl.value) !== -1;
            expGroup.classList.toggle('d-none', !needsExpiry);
            if (!needsExpiry) expEl.value = '';
        }
        typeEl.onchange = syncExpiryVisibility;
        syncExpiryVisibility();

        new bootstrap.Modal(document.getElementById('editVehicleFileModal')).show();
    };

    window.toggleVehicleEdit = function(){
        var viewBox = document.getElementById('vehicleViewBox');
        var form = document.getElementById('vehicleEditForm');
        var label = document.getElementById('toggleVehicleEditLabel');
        if (!form || !viewBox) return;
        var editing = form.classList.contains('d-none');
        form.classList.toggle('d-none', !editing);
        viewBox.classList.toggle('d-none', editing);
        if (label) label.textContent = editing ? 'Tutup Edit' : 'Edit Data';
    };

    var searchInput = document.getElementById('mobilSearchInput');
    var searchResults = document.getElementById('mobilSearchResults');
    if (searchInput && searchResults) {
        var timer = null;
        searchInput.addEventListener('input', function(){
            clearTimeout(timer);
            var q = searchInput.value.trim();
            if (q.length < 2) { searchResults.innerHTML = ''; return; }
            timer = setTimeout(function(){
                fetch('{{ route('vehicles.searchMobilAdmin') }}?q=' + encodeURIComponent(q))
                    .then(function(r){ return r.json(); })
                    .then(function(items){
                        searchResults.innerHTML = '';
                        if (!items.length) {
                            searchResults.innerHTML = '<div class="list-group-item small text-muted">Tidak ditemukan di master logistik.</div>';
                            return;
                        }
                        items.forEach(function(item){
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'list-group-item list-group-item-action py-1 px-2 small';
                            btn.textContent = item.no_polisi + ' — ' + item.kode_mobil + (item.nama_depo ? ' (' + item.nama_depo + ')' : '');
                            btn.addEventListener('click', function(){
                                document.getElementById('editMobilId').value = item.mobil_id;
                                document.getElementById('editKodeMobil').value = item.kode_mobil;
                                document.getElementById('editNoPolisi').value = item.no_polisi;
                                document.getElementById('editKodeDepo').value = item.kode_depo || '';
                                searchResults.innerHTML = '';
                                searchInput.value = item.no_polisi + ' — ' + item.kode_mobil;
                            });
                            searchResults.appendChild(btn);
                        });
                    })
                    .catch(function(){ searchResults.innerHTML = ''; });
            }, 250);
        });
    }

    window.previewFile = function(url, name){
        document.getElementById('previewModalLabel').textContent = name;
        var isImage = /\.(jpg|jpeg|png|gif|webp)$/i.test(name);
        var img = document.getElementById('previewImg');
        var frame = document.getElementById('previewFrame');
        if(isImage){
            img.src=url; img.classList.remove('d-none'); frame.classList.add('d-none'); frame.src='';
        } else {
            frame.src=url; frame.classList.remove('d-none'); img.classList.add('d-none'); img.src='';
        }
        new bootstrap.Modal(document.getElementById('previewModal')).show();
    };
    document.getElementById('previewModal').addEventListener('hidden.bs.modal', function(){
        document.getElementById('previewFrame').src=''; document.getElementById('previewImg').src='';
    });
})();
</script>
@endpush
