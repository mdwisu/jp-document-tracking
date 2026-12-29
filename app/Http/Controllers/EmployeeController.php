<?php

namespace App\Http\Controllers;

use App\Models\Depo;
use App\Models\Employee;
use App\Models\EmployeeFile;
use App\Services\StorageMetadataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    private const FILE_TYPES = ['ktp', 'kk', 'penjamin', 'ijazah'];

    public function __construct(private readonly StorageMetadataService $metadata)
    {
    }

    public function index(Request $request, Depo $depo)
    {
        $filter = $request->get('filter', 'semua');

        $employees = $depo->employees()
            ->with('files')
            ->when($filter === 'hari_ini', fn ($q) => $q->whereDate('created_at', today()))
            ->when($filter === 'minggu_ini', fn ($q) => $q->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]))
            ->when($filter === 'bulan_ini', fn ($q) => $q->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year))
            ->orderByDesc('created_at')
            ->get();

        return view('employees.index', compact('depo', 'employees', 'filter'));
    }

    public function register(Depo $depo)
    {
        return view('employees.register', compact('depo'));
    }

    public function store(Request $request, Depo $depo)
    {
        $data = $request->validate([
            'name'       => 'required|string|max:150',
            'ktp_number' => ['required', 'digits:16', \Illuminate\Validation\Rule::unique('employees', 'ktp_number')->whereNull('deleted_at')],
            'kk_number'  => 'required|digits:16',
            'address'    => 'required|string|max:500',
            'phone'      => ['required', 'regex:/^[0-9]{10,15}$/'],
            'email'      => 'required|email:rfc,dns|max:150',
            'tanggal_mulai_kerja' => 'required|date|after_or_equal:2000-01-01|before_or_equal:' . now()->addYear()->toDateString(),
            'jabatan'    => 'required|string|max:150',
            'divisi'     => 'required|string|max:150',
            'no_rekening' => 'required|string|max:50',
            'ktp'        => 'required|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'kk'         => 'required|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'penjamin'   => 'required|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'ijazah'     => 'required|file|mimes:pdf,jpg,jpeg,png|max:20480',
        ], [
            'ktp_number.digits'  => 'Nomor KTP harus tepat 16 digit angka.',
            'ktp_number.unique'  => 'Data karyawan dengan nomor KTP ini sudah pernah terdaftar. Silakan hubungi HRD untuk informasi lebih lanjut.',
            'kk_number.digits'  => 'Nomor KK harus tepat 16 digit angka.',
            'phone.regex'       => 'Nomor HP harus berupa angka 10–15 digit.',
            'email.email'       => 'Format email tidak valid atau domainnya tidak ditemukan.',
            'tanggal_mulai_kerja.before_or_equal' => 'Tanggal mulai kerja tidak boleh terlalu jauh di masa depan.',
            'tanggal_mulai_kerja.after_or_equal'  => 'Tanggal mulai kerja tidak valid.',
        ], [
            'name' => 'Nama', 'ktp_number' => 'Nomor KTP', 'kk_number' => 'Nomor KK',
            'address' => 'Alamat', 'phone' => 'Nomor HP', 'email' => 'Email',
            'tanggal_mulai_kerja' => 'Tanggal Mulai Kerja',
            'jabatan' => 'Jabatan', 'divisi' => 'Divisi', 'no_rekening' => 'Nomor Rekening',
            'ktp' => 'berkas KTP', 'kk' => 'berkas KK', 'penjamin' => 'Formulir Penjamin',
            'ijazah' => 'berkas Ijazah',
        ]);

        $employee = $depo->employees()->create([
            'name'       => $data['name'],
            'ktp_number' => $data['ktp_number'],
            'kk_number'  => $data['kk_number'],
            'address'    => $data['address'],
            'phone'      => $data['phone'],
            'email'      => $data['email'],
            'tanggal_mulai_kerja' => $data['tanggal_mulai_kerja'],
            'jabatan'    => $data['jabatan'],
            'divisi'     => $data['divisi'],
            'no_rekening' => $data['no_rekening'],
        ]);

        $slug = Str::slug($employee->name, '_');

        foreach (self::FILE_TYPES as $type) {
            $file = $request->file($type);
            $ext = $file->getClientOriginalExtension();
            $displayName = "{$slug}_" . strtoupper($type) . ".{$ext}";
            $storedName = $this->metadata->buildEmployeeStoredFilename($type, $employee->name, $ext);
            $path = $file->storeAs("depos/{$depo->id}/{$employee->id}", $storedName, 'employee_files');

            $employee->files()->create([
                'type'              => $type,
                'original_filename' => $displayName,
                'stored_filename'   => $storedName,
                'file_path'         => $path,
                'file_size'         => $file->getSize(),
            ]);
        }

        $this->metadata->writeEmployeeMeta($employee->fresh(['depo', 'files']));

        return redirect()->route('employees.register', $depo)
            ->with('success', "Pendaftaran atas nama \"{$employee->name}\" berhasil dikirim. Terima kasih.");
    }

    public function show(Employee $employee)
    {
        $employee->load('files', 'depo');

        return view('employees.show', compact('employee'));
    }

    public function update(Request $request, Employee $employee)
    {
        $ktpRaw = trim((string) $request->input('ktp_number', ''));
        $kkRaw = trim((string) $request->input('kk_number', ''));
        $phoneRaw = trim((string) $request->input('phone', ''));
        $emailRaw = trim((string) $request->input('email', ''));

        $request->merge([
            'ktp_number' => ($ktpRaw === '' || $ktpRaw === '-') ? null : $ktpRaw,
            'kk_number'  => ($kkRaw === '' || $kkRaw === '-') ? null : $kkRaw,
            'phone'      => ($phoneRaw === '' || $phoneRaw === '-') ? null : $phoneRaw,
            'email'      => ($emailRaw === '' || $emailRaw === '-') ? null : $emailRaw,
        ]);

        $data = $request->validate([
            'name'                => 'required|string|max:150',
            'ktp_number'          => ['nullable', 'digits:16', Rule::unique('employees', 'ktp_number')->ignore($employee->id)->whereNull('deleted_at')],
            'kk_number'           => 'nullable|digits:16',
            'address'             => 'nullable|string|max:500',
            'phone'               => ['nullable', 'regex:/^[0-9]{10,15}$/'],
            'email'               => 'nullable|email|max:150',
            'tanggal_mulai_kerja' => 'nullable|date|after_or_equal:2000-01-01|before_or_equal:' . now()->addYear()->toDateString(),
            'jabatan'             => 'nullable|string|max:150',
            'divisi'              => 'nullable|string|max:150',
            'no_rekening'         => 'nullable|string|max:50',
        ], [
            'ktp_number.digits' => 'Nomor KTP harus tepat 16 digit angka.',
            'ktp_number.unique' => 'Nomor KTP ini sudah dipakai karyawan lain.',
            'kk_number.digits'  => 'Nomor KK harus tepat 16 digit angka.',
            'phone.regex'       => 'Nomor HP harus berupa angka 10–15 digit.',
            'email.email'       => 'Format email tidak valid.',
        ], [
            'name' => 'Nama', 'ktp_number' => 'Nomor KTP', 'kk_number' => 'Nomor KK',
            'address' => 'Alamat', 'phone' => 'Nomor HP', 'email' => 'Email',
            'tanggal_mulai_kerja' => 'Tanggal Mulai Kerja',
            'jabatan' => 'Jabatan', 'divisi' => 'Divisi', 'no_rekening' => 'Nomor Rekening',
        ]);

        $employee->update([
            'name'                => $data['name'],
            'ktp_number'          => $data['ktp_number'] ?? '-',
            'kk_number'           => $data['kk_number'] ?? '-',
            'address'             => ($data['address'] ?? '') !== '' ? $data['address'] : '-',
            'phone'               => $data['phone'] ?? '-',
            'email'               => $data['email'] ?? '-',
            'tanggal_mulai_kerja' => $data['tanggal_mulai_kerja'] ?? null,
            'jabatan'             => $data['jabatan'] ?? null,
            'divisi'              => $data['divisi'] ?? null,
            'no_rekening'         => $data['no_rekening'] ?? null,
        ]);

        // Perbarui nama tampilan file agar selalu sesuai dengan nama karyawan terbaru
        foreach ($employee->files as $file) {
            $file->update([
                'original_filename' => $this->buildDisplayName($employee, $file->type, $file->stored_filename),
            ]);
        }

        $this->metadata->writeEmployeeMeta($employee->fresh(['depo', 'files']));

        return redirect()->route('employees.show', $employee)
            ->with('success', "Data karyawan \"{$employee->name}\" berhasil diperbarui.");
    }

    public function uploadFile(Request $request, Employee $employee, string $type)
    {
        abort_unless(in_array($type, self::FILE_TYPES, true), 404);

        $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:20480',
        ], [], ['file' => 'Berkas']);

        $uploaded = $request->file('file');
        $ext = $uploaded->getClientOriginalExtension();
        $displayName = $this->buildDisplayName($employee, $type, "file.{$ext}");
        $storedName = $this->metadata->buildEmployeeStoredFilename($type, $employee->name, $ext);
        $path = $uploaded->storeAs("depos/{$employee->depo_id}/{$employee->id}", $storedName, 'employee_files');

        $oldPath = null;

        DB::transaction(function () use ($employee, $type, $displayName, $storedName, $path, $uploaded, &$oldPath) {
            $existing = EmployeeFile::withTrashed()
                ->where('employee_id', $employee->id)
                ->where('type', $type)
                ->first();

            if ($existing) {
                $oldPath = $existing->file_path;
                $existing->restore();
                $existing->update([
                    'original_filename' => $displayName,
                    'stored_filename'   => $storedName,
                    'file_path'         => $path,
                    'file_size'         => $uploaded->getSize(),
                ]);
            } else {
                $employee->files()->create([
                    'type'              => $type,
                    'original_filename' => $displayName,
                    'stored_filename'   => $storedName,
                    'file_path'         => $path,
                    'file_size'         => $uploaded->getSize(),
                ]);
            }
        });

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('employee_files')->delete($oldPath);
        }

        $this->metadata->writeEmployeeMeta($employee->fresh(['depo', 'files']));

        return redirect()->route('employees.show', $employee)
            ->with('success', 'Berkas ' . strtoupper($type) . ' berhasil diunggah.');
    }

    public function reorderFiles(Request $request, Employee $employee)
    {
        $data = $request->validate([
            'types'   => 'required|array|min:1',
            'types.*' => ['required', Rule::in(self::FILE_TYPES)],
        ]);

        $mapping = $data['types'];
        if (count($mapping) !== count(array_unique(array_values($mapping)))) {
            return back()->withErrors(['types' => 'Setiap berkas harus memiliki jenis yang berbeda (tidak boleh duplikat).']);
        }

        $files = $employee->files()->whereIn('id', array_keys($mapping))->get()->keyBy('id');
        if ($files->isEmpty()) {
            return back();
        }

        $changed = 0;
        foreach ($files as $id => $file) {
            if ($file->type !== $mapping[$id]) {
                $changed++;
            }
        }

        if ($changed === 0) {
            return back()->with('success', 'Tidak ada perubahan posisi berkas.');
        }

        DB::transaction(function () use ($files, $mapping, $employee) {
            // Lepas dulu ke tipe sementara agar tidak bentrok unique index (employee_id, type)
            foreach ($files as $id => $file) {
                $file->update(['type' => '__tmp_' . $id . '_' . Str::random(6)]);
            }

            // Jika ada file ter-soft-delete yang memakai tipe target, pindahkan tipenya agar tidak bentrok unique index
            EmployeeFile::onlyTrashed()
                ->where('employee_id', $employee->id)
                ->whereIn('type', array_values($mapping))
                ->get()
                ->each(fn (EmployeeFile $trashed) => $trashed->update(['type' => '__trashed_' . $trashed->id]));

            foreach ($files as $id => $file) {
                $newType = $mapping[$id];
                $file->update([
                    'type'              => $newType,
                    'original_filename' => $this->buildDisplayName($employee, $newType, $file->stored_filename),
                ]);
            }
        });

        $this->metadata->writeEmployeeMeta($employee->fresh(['depo', 'files']));

        return redirect()->route('employees.show', $employee)
            ->with('success', "Posisi {$changed} berkas berhasil diperbarui.");
    }

    public function updateFileType(Request $request, EmployeeFile $file)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(self::FILE_TYPES)],
        ]);

        $newType = $data['type'];
        $oldType = $file->type;

        if ($newType === $oldType) {
            return back();
        }

        $employee = $file->employee;

        DB::transaction(function () use ($file, $employee, $newType, $oldType) {
            $conflict = EmployeeFile::withTrashed()
                ->where('employee_id', $employee->id)
                ->where('type', $newType)
                ->where('id', '!=', $file->id)
                ->first();

            if ($conflict) {
                $tempType = '__swap_' . Str::random(8);
                $conflict->update(['type' => $tempType]);
                $file->update([
                    'type'              => $newType,
                    'original_filename' => $this->buildDisplayName($employee, $newType, $file->stored_filename),
                ]);
                $conflict->update([
                    'type'              => $oldType,
                    'original_filename' => $this->buildDisplayName($employee, $oldType, $conflict->stored_filename),
                ]);
            } else {
                $file->update([
                    'type'              => $newType,
                    'original_filename' => $this->buildDisplayName($employee, $newType, $file->stored_filename),
                ]);
            }
        });

        $this->metadata->writeEmployeeMeta($employee->fresh(['depo', 'files']));

        return back()->with('success', 'Jenis berkas berhasil diperbarui.');
    }

    private function buildDisplayName(Employee $employee, string $type, string $storedFilename): string
    {
        $prefix = str_contains($employee->name, 'Perlu Dilengkapi')
            ? "Karyawan_{$employee->id}"
            : (Str::slug($employee->name, '_') ?: "Karyawan_{$employee->id}");
        $ext = pathinfo($storedFilename, PATHINFO_EXTENSION);
        $extSuffix = $ext !== '' ? ".{$ext}" : '';

        return "{$prefix}_" . strtoupper($type) . $extSuffix;
    }

    public function download(EmployeeFile $file)
    {
        $path = Storage::disk('employee_files')->path($file->file_path);

        return response()->download($path, $file->original_filename);
    }

    public function preview(EmployeeFile $file)
    {
        $path = Storage::disk('employee_files')->path($file->file_path);
        $mime = Storage::disk('employee_files')->mimeType($file->file_path);

        return response()->file($path, ['Content-Type' => $mime]);
    }

    public function destroy(Employee $employee)
    {
        $depo = $employee->depo;
        // Soft delete: record & file fisik tetap tersimpan, bisa dipulihkan dari Trash
        $employee->delete();

        return redirect()->route('depos.show', $depo)->with('success', 'Karyawan dipindahkan ke Sampah.');
    }
}
