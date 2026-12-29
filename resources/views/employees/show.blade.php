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
        <div class="card"><div class="card-body p-0">
            <table class="table mb-0 align-middle">
                <thead><tr>
                    <th class="ps-3">Berkas</th>
                    <th>Nama File &amp; Jenis</th>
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
                                <td>
                                    <div class="small text-break">{{ $f->original_filename }}</div>
                                    <form action="{{ route('files.updateType', $f) }}" method="POST" class="d-inline-flex align-items-center gap-1 mt-1">
                                        @csrf
                                        @method('PATCH')
                                        <select name="type" class="form-select form-select-sm py-0" style="width:auto;font-size:0.78rem;">
                                            @foreach($typeLabels as $optVal => $optLabel)
                                                <option value="{{ $optVal }}" @selected($f->type === $optVal)>{{ $optLabel }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:0.75rem;" title="Ubah / tukar jenis berkas">Ubah</button>
                                    </form>
                                </td>
                                <td class="small text-nowrap">{{ $f->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                                <td class="small text-nowrap">{{ $f->file_size_formatted }}</td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex gap-2 flex-nowrap">
                                        <button class="btn btn-sm btn-outline-secondary" onclick="previewFile('{{ route('files.preview', $f) }}', '{{ $f->original_filename }}')"><i class="bi bi-eye"></i></button>
                                        <a href="{{ route('files.download', $f) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                                    </div>
                                </td>
                            @else
                                <td colspan="4" class="text-muted">Belum ada</td>
                            @endif
                        </tr>
                    @endforeach
                    @foreach($extraFiles as $f)
                        <tr class="table-warning">
                            <td class="ps-3 fw-semibold">Lainnya</td>
                            <td>
                                <div class="small text-break">{{ $f->original_filename }}</div>
                                <form action="{{ route('files.updateType', $f) }}" method="POST" class="d-inline-flex align-items-center gap-1 mt-1">
                                    @csrf
                                    @method('PATCH')
                                    <select name="type" class="form-select form-select-sm py-0" style="width:auto;font-size:0.78rem;">
                                        @foreach($typeLabels as $optVal => $optLabel)
                                            <option value="{{ $optVal }}">{{ $optLabel }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size:0.75rem;">Tetapkan</button>
                                </form>
                            </td>
                            <td class="small text-nowrap">{{ $f->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                            <td class="small text-nowrap">{{ $f->file_size_formatted }}</td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex gap-2 flex-nowrap">
                                    <button class="btn btn-sm btn-outline-secondary" onclick="previewFile('{{ route('files.preview', $f) }}', '{{ $f->original_filename }}')"><i class="bi bi-eye"></i></button>
                                    <a href="{{ route('files.download', $f) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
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
