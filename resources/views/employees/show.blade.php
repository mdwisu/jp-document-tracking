@extends('layouts.app')

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('depos.index') }}">Depo</a></li>
        <li class="breadcrumb-item"><a href="{{ route('depos.show', $employee->depo) }}">{{ $employee->depo->name }}</a></li>
        <li class="breadcrumb-item active">{{ $employee->name }}</li>
    </ol>
</nav>

@php
    $needsCompletion = $employee->ktp_number === '-' || str_contains($employee->name, 'Perlu Dilengkapi');
    $openEdit = $errors->any() || $needsCompletion;
    $typeLabels = ['ktp' => 'KTP', 'kk' => 'KK', 'penjamin' => 'Formulir Penjamin', 'ijazah' => 'Ijazah Terakhir'];
    $extraFiles = $employee->files->reject(fn ($f) => array_key_exists($f->type, $typeLabels));
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
        <i class="bi bi-person-vcard me-2"></i>{{ $employee->name }}
        @if($needsCompletion)
            <span class="badge bg-warning-subtle text-warning fs-6 align-middle ms-1">Perlu Dilengkapi</span>
        @endif
    </h4>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-primary btn-sm" id="toggleEditBtn" onclick="toggleEmployeeEdit()">
            <i class="bi bi-pencil-square me-1"></i><span id="toggleEditLabel">{{ $openEdit ? 'Tutup Edit' : 'Edit Data' }}</span>
        </button>
        <form action="{{ route('employees.destroy', $employee) }}" method="POST" onsubmit="return confirm('Hapus karyawan ini beserta berkasnya?');">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Hapus</button>
        </form>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-5">
        <div class="card"><div class="card-body">
            <h6 class="text-muted text-uppercase small mb-3">Data Diri</h6>
            <dl class="row mb-0 {{ $openEdit ? 'd-none' : '' }}" id="employeeViewBox">
                <dt class="col-5">Nama (KTP)</dt><dd class="col-7">{{ $employee->name }}</dd>
                <dt class="col-5">Nomor KTP</dt><dd class="col-7">{{ $employee->ktp_number }}</dd>
                <dt class="col-5">Nomor KK</dt><dd class="col-7">{{ $employee->kk_number }}</dd>
                <dt class="col-5">Alamat</dt><dd class="col-7">{{ $employee->address }}</dd>
                <dt class="col-5">No. HP / WA</dt><dd class="col-7">{{ $employee->phone }}</dd>
                <dt class="col-5">Email</dt><dd class="col-7">{{ $employee->email }}</dd>
                <dt class="col-5">Mulai Kerja</dt><dd class="col-7">{{ $employee->tanggal_mulai_kerja?->timezone('Asia/Jakarta')->format('d M Y') ?? '-' }}</dd>
                <dt class="col-5">Jabatan</dt><dd class="col-7">{{ $employee->jabatan ?? '-' }}</dd>
                <dt class="col-5">Divisi</dt><dd class="col-7">{{ $employee->divisi ?? '-' }}</dd>
                <dt class="col-5">No. Rekening</dt><dd class="col-7">{{ $employee->no_rekening ?? '-' }}</dd>
            </dl>

            <form action="{{ route('employees.update', $employee) }}" method="POST" id="employeeEditForm" class="{{ $openEdit ? '' : 'd-none' }}">
                @csrf
                @method('PATCH')
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Nama (sesuai KTP) <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name', str_contains($employee->name, 'Perlu Dilengkapi') ? '' : $employee->name) }}" placeholder="Nama lengkap karyawan" maxlength="150" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Nomor KTP (16 digit)</label>
                    <input type="text" name="ktp_number" class="form-control form-control-sm" value="{{ old('ktp_number', $employee->ktp_number === '-' ? '' : $employee->ktp_number) }}" placeholder="16 digit NIK (opsional saat melengkapi)" maxlength="16" inputmode="numeric">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Nomor KK (16 digit)</label>
                    <input type="text" name="kk_number" class="form-control form-control-sm" value="{{ old('kk_number', $employee->kk_number === '-' ? '' : $employee->kk_number) }}" placeholder="16 digit No. KK" maxlength="16" inputmode="numeric">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Alamat</label>
                    <textarea name="address" class="form-control form-control-sm" rows="2" maxlength="500" placeholder="Alamat sesuai KTP">{{ old('address', $employee->address === '-' ? '' : $employee->address) }}</textarea>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">No. HP / WA</label>
                        <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone', $employee->phone === '-' ? '' : $employee->phone) }}" placeholder="08xxxxxxxxxx" maxlength="15" inputmode="numeric">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Email</label>
                        <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email', $employee->email === '-' ? '' : $employee->email) }}" placeholder="email@contoh.com" maxlength="150">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Mulai Kerja</label>
                        <input type="date" name="tanggal_mulai_kerja" class="form-control form-control-sm" value="{{ old('tanggal_mulai_kerja', $employee->tanggal_mulai_kerja?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">No. Rekening</label>
                        <input type="text" name="no_rekening" class="form-control form-control-sm" value="{{ old('no_rekening', $employee->no_rekening) }}" maxlength="50">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Jabatan</label>
                        <input type="text" name="jabatan" class="form-control form-control-sm" value="{{ old('jabatan', $employee->jabatan) }}" maxlength="150">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Divisi</label>
                        <input type="text" name="divisi" class="form-control form-control-sm" value="{{ old('divisi', $employee->divisi) }}" maxlength="150">
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleEmployeeEdit()">Batal</button>
                </div>
            </form>
        </div></div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
                <h6 class="text-muted text-uppercase small mb-0">Berkas Karyawan</h6>
                @if($employee->files->count() > 1 || $extraFiles->isNotEmpty())
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#reorderFilesModal">
                        <i class="bi bi-arrow-left-right me-1"></i>Tukar Posisi Berkas
                    </button>
                @endif
            </div>
            <div class="card-body p-0">
                <table class="table mb-0 align-middle">
                    <thead><tr>
                        <th class="ps-3">Berkas</th>
                        <th>Nama File</th>
                        <th>Tanggal Upload</th>
                        <th>Ukuran</th>
                        <th></th>
                    </tr></thead>
                    <tbody>
                        @foreach($typeLabels as $type => $label)
                            @php($f = $employee->fileOfType($type))
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $label }}</td>
                                @if($f)
                                    <td class="small text-break">{{ $f->original_filename }}</td>
                                    <td class="small text-nowrap">{{ $f->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                                    <td class="small text-nowrap">{{ $f->file_size_formatted }}</td>
                                    <td class="text-end pe-3">
                                        <div class="d-inline-flex gap-1 flex-nowrap">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" title="Preview" onclick="previewFile('{{ route('files.preview', $f) }}', '{{ $f->original_filename }}')"><i class="bi bi-eye"></i></button>
                                            <a href="{{ route('files.download', $f) }}" class="btn btn-sm btn-outline-primary" title="Unduh"><i class="bi bi-download"></i></a>
                                            <button type="button" class="btn btn-sm btn-outline-warning" title="Ganti file {{ $label }}" onclick="openUploadFileModal('{{ route('employees.uploadFile', [$employee, $type]) }}', '{{ $label }}', true)"><i class="bi bi-upload"></i></button>
                                        </div>
                                    </td>
                                @else
                                    <td colspan="3" class="text-muted small">Belum ada</td>
                                    <td class="text-end pe-3">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="openUploadFileModal('{{ route('employees.uploadFile', [$employee, $type]) }}', '{{ $label }}', false)">
                                            <i class="bi bi-upload me-1"></i>Upload
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        @foreach($extraFiles as $f)
                            <tr class="table-warning">
                                <td class="ps-3 fw-semibold">Lainnya</td>
                                <td class="small text-break">{{ $f->original_filename }}</td>
                                <td class="small text-nowrap">{{ $f->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                                <td class="small text-nowrap">{{ $f->file_size_formatted }}</td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" title="Preview" onclick="previewFile('{{ route('files.preview', $f) }}', '{{ $f->original_filename }}')"><i class="bi bi-eye"></i></button>
                                        <a href="{{ route('files.download', $f) }}" class="btn btn-sm btn-outline-primary" title="Unduh"><i class="bi bi-download"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<div class="modal fade" id="uploadFileModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="uploadFileForm" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title" id="uploadFileModalTitle">Upload Berkas</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2" id="uploadFileModalHint"></p>
                <label class="form-label small fw-semibold">Pilih File (PDF / JPG / PNG, maks. 20 MB)</label>
                <input type="file" name="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-upload me-1"></i>Simpan Berkas</button>
            </div>
        </form>
    </div>
</div>

@if($employee->files->count() > 1 || $extraFiles->isNotEmpty())
<div class="modal fade" id="reorderFilesModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('employees.reorderFiles', $employee) }}" method="POST" id="reorderFilesForm" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h6 class="modal-title"><i class="bi bi-arrow-left-right me-2"></i>Tukar Posisi Berkas</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">
                    Gunakan ini jika hasil recovery menempatkan file di slot yang salah (misalnya scan KTP masuk ke slot KK). Pastikan setiap berkas memakai jenis yang berbeda.
                </p>
                <div class="alert alert-danger py-2 small d-none" id="reorderDuplicateAlert">
                    Ada jenis berkas yang dipilih lebih dari sekali. Pastikan setiap baris memakai jenis berbeda.
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr>
                            <th>Preview</th>
                            <th>Info File</th>
                            <th style="width:200px;">Jenis Berkas</th>
                        </tr></thead>
                        <tbody>
                            @foreach($employee->files->sortBy('created_at') as $rf)
                                @php($isImg = preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $rf->stored_filename))
                                <tr>
                                    <td style="width:96px;">
                                        @if($isImg)
                                            <img src="{{ route('files.preview', $rf) }}" alt="preview" class="img-thumbnail" style="max-width:84px;max-height:60px;cursor:pointer;" loading="lazy" onclick="previewFile('{{ route('files.preview', $rf) }}', '{{ $rf->original_filename }}')">
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="previewFile('{{ route('files.preview', $rf) }}', '{{ $rf->original_filename }}')">
                                                <i class="bi bi-file-earmark-pdf me-1"></i>Lihat
                                            </button>
                                        @endif
                                    </td>
                                    <td class="small">
                                        <div class="fw-semibold">{{ $typeLabels[$rf->type] ?? $rf->type }} <span class="text-muted fw-normal">({{ $rf->file_size_formatted }})</span></div>
                                        <div class="text-muted text-break" style="font-size:0.75rem;">{{ $rf->stored_filename }}</div>
                                    </td>
                                    <td>
                                        <select name="types[{{ $rf->id }}]" class="form-select form-select-sm reorder-type-select" required>
                                            @foreach($typeLabels as $optVal => $optLabel)
                                                <option value="{{ $optVal }}" @selected($rf->type === $optVal)>{{ $optLabel }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Susunan</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
function toggleEmployeeEdit() {
    var viewBox = document.getElementById('employeeViewBox');
    var form = document.getElementById('employeeEditForm');
    var label = document.getElementById('toggleEditLabel');
    var editing = form.classList.contains('d-none');
    form.classList.toggle('d-none', !editing);
    viewBox.classList.toggle('d-none', editing);
    label.textContent = editing ? 'Tutup Edit' : 'Edit Data';
}

function openUploadFileModal(actionUrl, label, isReplace) {
    document.getElementById('uploadFileForm').action = actionUrl;
    document.getElementById('uploadFileModalTitle').textContent = (isReplace ? 'Ganti Berkas ' : 'Upload Berkas ') + label;
    document.getElementById('uploadFileModalHint').textContent = isReplace
        ? 'File lama untuk ' + label + ' akan diganti dengan file baru yang Anda unggah.'
        : 'Unggah file untuk melengkapi berkas ' + label + '.';
    document.querySelector('#uploadFileForm input[type="file"]').value = '';
    new bootstrap.Modal(document.getElementById('uploadFileModal')).show();
}

var reorderForm = document.getElementById('reorderFilesForm');
if (reorderForm) {
    reorderForm.addEventListener('submit', function(e) {
        var selects = reorderForm.querySelectorAll('.reorder-type-select');
        var values = Array.from(selects).map(function(s) { return s.value; });
        var hasDup = new Set(values).size !== values.length;
        document.getElementById('reorderDuplicateAlert').classList.toggle('d-none', !hasDup);
        if (hasDup) {
            e.preventDefault();
        }
    });
}
</script>
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title" id="previewModalLabel">Preview</h6>
                <div class="ms-auto me-2" id="rotateControls">
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="rotateImg(-90)" title="Putar kiri"><i class="bi bi-arrow-counterclockwise"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="rotateImg(90)" title="Putar kanan"><i class="bi bi-arrow-clockwise"></i></button>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 d-flex align-items-center justify-content-center overflow-hidden bg-dark" id="previewBody">
                <img id="previewImg" src="" class="d-none" style="max-width:100%;max-height:100%;object-fit:contain;transform-origin:0 0;">
                <iframe id="previewFrame" src="" class="d-none" style="width:100%;height:100%;border:none;"></iframe>
            </div>
        </div>
    </div>
</div>
<script>
(function(){
    var scale = 1, posX = 0, posY = 0, rotation = 0, layoutX = 0, layoutY = 0;
    var img = document.getElementById('previewImg');
    var body = document.getElementById('previewBody');
    var rotateControls = document.getElementById('rotateControls');

    function applyTransform(){
        img.style.transform = 'translate('+posX+'px,'+posY+'px) scale('+scale+') rotate('+rotation+'deg)';
    }
    // capture the screen position of the image's origin (content 0,0) at base state
    function captureLayout(){
        scale=1; posX=0; posY=0; rotation=0; img.style.transform='none';
        var r = img.getBoundingClientRect();
        layoutX = r.left; layoutY = r.top;
    }
    function resetZoom(){ scale=1; posX=0; posY=0; rotation=0; img.style.transform='none'; }

    window.rotateImg = function(deg){
        if(img.classList.contains('d-none')) return;
        rotation = (rotation + deg) % 360;
        scale=1; posX=0; posY=0; applyTransform();
        // recenter after rotation
        var b = body.getBoundingClientRect(), r = img.getBoundingClientRect();
        posX = (b.width - r.width)/2 - (r.left - b.left);
        posY = (b.height - r.height)/2 - (r.top - b.top);
        applyTransform();
    };

    body.addEventListener('wheel', function(e){
        if(img.classList.contains('d-none')) return;
        e.preventDefault();

        var newScale = Math.min(Math.max(1, scale * Math.exp(-e.deltaY * 0.002)), 10);
        if(newScale === scale) return;
        if(newScale === 1){ scale=1; posX=0; posY=0; applyTransform(); if(rotation){ rotateImg(0); } return; }

        var ratio = newScale / scale;
        // pivot zoom around transform-origin point (invariant to rotation/scale)
        var qx = e.clientX - layoutX, qy = e.clientY - layoutY;
        posX = qx - ratio * (qx - posX);
        posY = qy - ratio * (qy - posY);
        scale = newScale;
        applyTransform();
    }, {passive:false});

    // Pan with mouse drag
    var dragging=false, startX, startY, startPosX, startPosY;
    body.addEventListener('mousedown', function(e){
        if(scale>1 && !img.classList.contains('d-none')){
            dragging=true; startX=e.clientX; startY=e.clientY;
            startPosX=posX; startPosY=posY; e.preventDefault();
            body.style.cursor='grabbing';
        }
    });
    document.addEventListener('mousemove', function(e){
        if(dragging){ posX=startPosX+(e.clientX-startX); posY=startPosY+(e.clientY-startY); applyTransform(); }
    });
    document.addEventListener('mouseup', function(){ dragging=false; body.style.cursor=''; });

    window.previewFile = function(url, name){
        document.getElementById('previewModalLabel').textContent = name;
        var isImage = /\.(jpg|jpeg|png|gif|webp)$/i.test(name);
        var frame = document.getElementById('previewFrame');
        rotateControls.classList.toggle('d-none', !isImage);
        if(isImage){
            img.onload = captureLayout;
            img.src=url; img.classList.remove('d-none'); frame.classList.add('d-none'); frame.src=''; resetZoom();
        } else {
            frame.src=url; frame.classList.remove('d-none'); img.classList.add('d-none'); img.src='';
        }
        new bootstrap.Modal(document.getElementById('previewModal')).show();
    };
    var modalEl = document.getElementById('previewModal');
    modalEl.addEventListener('shown.bs.modal', function(){
        if(!img.classList.contains('d-none') && img.complete) captureLayout();
    });
    modalEl.addEventListener('hidden.bs.modal', function(){
        document.getElementById('previewFrame').src=''; img.src=''; resetZoom();
    });
})();
</script>
@endpush
