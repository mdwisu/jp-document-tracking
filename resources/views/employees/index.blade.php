@extends('layouts.app')

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('depos.index') }}">Depo</a></li>
        <li class="breadcrumb-item active">{{ $depo->name }}</li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-folder-fill text-warning me-2"></i>{{ $depo->name }}</h4>
    <form action="{{ route('depos.destroy', $depo) }}" method="POST" onsubmit="return confirm('Hapus depo ini beserta semua karyawan & file di dalamnya?');">
        @csrf @method('DELETE')
        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Hapus Depo</button>
    </form>
</div>

<div class="card mb-3 border-primary-subtle">
    <div class="card-body">
        <label class="form-label fw-semibold mb-1"><i class="bi bi-link-45deg me-1"></i>Link pendaftaran publik</label>
        <p class="text-muted small mb-2">Bagikan link ini ke calon karyawan agar mereka bisa mendaftar sendiri (tanpa password).</p>
        <div class="input-group">
            <input type="text" class="form-control" id="regLink" value="{{ route('employees.register', $depo) }}" readonly>
            <button class="btn btn-outline-primary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('regLink').value); this.innerHTML='<i class=&quot;bi bi-check2&quot;></i> Tersalin'">
                <i class="bi bi-clipboard"></i> Salin
            </button>
            <a href="{{ route('employees.register', $depo) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-box-arrow-up-right"></i> Buka</a>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <a class="text-decoration-none d-flex justify-content-between align-items-center" data-bs-toggle="collapse" href="#editNamaDepo" role="button">
            <label class="form-label fw-semibold mb-0" style="cursor:pointer;"><i class="bi bi-pencil-square me-1"></i>Edit Nama Depo</label>
            <i class="bi bi-chevron-down"></i>
        </a>
        <div class="collapse mt-3 @if(str_starts_with($depo->name, 'Depo #')) show @endif" id="editNamaDepo">
            <form action="{{ route('depos.update', $depo) }}" method="POST" class="row g-2 align-items-center">
                @csrf
                @method('PATCH')
                <div class="col-md-6">
                    <input type="text" name="name" class="form-control form-control-sm @error('name') is-invalid @enderror" value="{{ old('name', $depo->name) }}" maxlength="100" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Nama</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <a class="text-decoration-none d-flex justify-content-between align-items-center" data-bs-toggle="collapse" href="#gantiPasswordDepo" role="button">
            <label class="form-label fw-semibold mb-0" style="cursor:pointer;">
                <i class="bi bi-key me-1"></i>{{ $depo->hasPassword() ? 'Ganti Password Depo' : 'Atur Password Depo' }}
                @if(! $depo->hasPassword())
                    <span class="badge bg-info-subtle text-info ms-1">Belum diset</span>
                @endif
            </label>
            <i class="bi bi-chevron-down"></i>
        </a>
        <div class="collapse mt-3 @if($errors->has('current_password') || $errors->has('new_password')) show @endif" id="gantiPasswordDepo">
            <form action="{{ route('depos.updatePassword', $depo) }}" method="POST" class="row g-2">
                @csrf
                @if($depo->hasPassword())
                    <div class="col-md-4">
                        <input type="password" name="current_password" class="form-control form-control-sm @error('current_password') is-invalid @enderror" placeholder="Password Lama / Master" required>
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endif
                <div class="{{ $depo->hasPassword() ? 'col-md-4' : 'col-md-6' }}">
                    <input type="password" name="new_password" class="form-control form-control-sm @error('new_password') is-invalid @enderror" placeholder="Password Baru (min. 4 karakter)" minlength="4" required>
                    @error('new_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="{{ $depo->hasPassword() ? 'col-md-4' : 'col-md-6' }}">
                    <input type="password" name="new_password_confirmation" class="form-control form-control-sm" placeholder="Konfirmasi Password Baru" minlength="4" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>{{ $depo->hasPassword() ? 'Simpan Password Baru' : 'Set Password Depo' }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="input-group mb-2">
    <span class="input-group-text"><i class="bi bi-search"></i></span>
    <input type="text" id="searchInput" class="form-control" placeholder="Cari nama, no KTP, no KK, HP, atau email...">
    <button type="button" id="clearSearch" class="btn btn-outline-secondary d-none"><i class="bi bi-x-lg"></i></button>
</div>

@php $filters = ['semua' => 'Semua', 'hari_ini' => 'Hari ini', 'minggu_ini' => 'Minggu ini', 'bulan_ini' => 'Bulan ini']; @endphp
<div class="d-flex gap-1 mb-3">
    @foreach($filters as $key => $label)
        <a href="{{ route('depos.show', $depo) }}?filter={{ $key }}"
           class="btn btn-sm {{ $filter === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

@if($employees->isEmpty())
    <div class="card"><div class="card-body text-center text-muted py-5">
        <i class="bi bi-people fs-1 d-block mb-2"></i>
        @if($filter !== 'semua')
            Tidak ada karyawan yang mendaftar pada periode <strong>{{ $filters[$filter] }}</strong>.
        @else
            Belum ada karyawan di depo ini.
        @endif
    </div></div>
@else
    <div class="card"><div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr>
                <th class="ps-3">Nama</th>
                <th>No. KTP</th>
                <th>No. HP</th>
                <th>Jabatan</th>
                <th>Divisi</th>
                <th>Terdaftar</th>
                <th class="text-center">Berkas</th>
                <th></th>
            </tr></thead>
            <tbody>
                @foreach($employees as $emp)
                    <tr class="emp-row" data-search="{{ strtolower($emp->name.' '.$emp->ktp_number.' '.$emp->kk_number.' '.$emp->phone.' '.$emp->email) }}">
                        <td class="ps-3"><a href="{{ route('employees.show', $emp) }}" class="fw-semibold text-decoration-none">{{ $emp->name }}</a></td>
                        <td>{{ $emp->ktp_number }}</td>
                        <td>{{ $emp->phone }}</td>
                        <td>{{ $emp->jabatan ?? '-' }}</td>
                        <td>{{ $emp->divisi ?? '-' }}</td>
                        <td class="text-nowrap small text-muted">{{ $emp->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                        <td class="text-center">
                            @foreach(['ktp' => 'KTP', 'kk' => 'KK', 'penjamin' => 'Penjamin', 'ijazah' => 'Ijazah'] as $type => $label)
                                @if($emp->fileOfType($type))
                                    <span class="badge bg-success-subtle text-success">{{ $label }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">{{ $label }}</span>
                                @endif
                            @endforeach
                        </td>
                        <td class="text-end pe-3">
                            <a href="{{ route('employees.show', $emp) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                @endforeach
                <tr id="noSearchResult" class="d-none">
                    <td colspan="8" class="text-center text-muted py-4">Tidak ada karyawan yang cocok.</td>
                </tr>
            </tbody>
        </table>
    </div></div>
@endif
@push('scripts')
<script>
    const input     = document.getElementById('searchInput');
    const clearBtn  = document.getElementById('clearSearch');
    const rows      = document.querySelectorAll('tr.emp-row');
    const noResult  = document.getElementById('noSearchResult');

    if (input) {
        input.addEventListener('input', filter);
        clearBtn.addEventListener('click', () => { input.value = ''; filter(); input.focus(); });
    }

    function filter() {
        const q = input.value.toLowerCase().trim();
        clearBtn.classList.toggle('d-none', !q);
        let visible = 0;
        rows.forEach(row => {
            const match = !q || row.dataset.search.includes(q);
            row.classList.toggle('d-none', !match);
            if (match) visible++;
        });
        if (noResult) noResult.classList.toggle('d-none', !q || visible > 0);
    }
</script>
@endpush
@endsection
