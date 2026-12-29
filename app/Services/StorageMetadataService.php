<?php

namespace App\Services;

use App\Models\Depo;
use App\Models\Employee;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StorageMetadataService
{
    public const SCHEMA_VERSION = 1;

    public const DEPO_META_FILENAME = 'depo.json';

    public const ENTITY_META_FILENAME = 'meta.json';

    public static function isMetadataFilename(string $filename): bool
    {
        return strcasecmp($filename, self::DEPO_META_FILENAME) === 0
            || strcasecmp($filename, self::ENTITY_META_FILENAME) === 0;
    }

    /**
     * Buat nama file fisik karyawan yang rapi, singkat, dan aman untuk Windows.
     * Contoh: ktp_budi-santoso_20261229120500_a1b2c3d4.jpg
     */
    public function buildEmployeeStoredFilename(string $type, string $employeeName, string $ext): string
    {
        $safeType = Str::slug($type, '_') ?: 'berkas';
        $slug = Str::limit(Str::slug($employeeName, '-'), 40, '');
        $slug = trim($slug, '-') ?: 'karyawan';
        $stamp = now()->format('YmdHis');
        $rand = Str::lower(Str::random(8));
        $extClean = ltrim(strtolower($ext), '.');

        return $extClean !== ''
            ? "{$safeType}_{$slug}_{$stamp}_{$rand}.{$extClean}"
            : "{$safeType}_{$slug}_{$stamp}_{$rand}";
    }

    /**
     * Buat nama file fisik mobil yang rapi, singkat, dan aman untuk Windows.
     * Contoh: stnk_b-1234-xyz_exp-2029-05-10_20261229120500_a1b2c3d4.jpg
     */
    public function buildVehicleStoredFilename(string $type, string $noPolisi, ?string $expiryDate, string $ext): string
    {
        $safeType = Str::slug($type, '_') ?: 'berkas';
        $slug = Str::limit(Str::slug($noPolisi, '-'), 30, '');
        $slug = trim($slug, '-') ?: 'mobil';
        $expPart = $expiryDate ? '_exp-' . preg_replace('/[^0-9\-]/', '', $expiryDate) : '';
        $stamp = now()->format('YmdHis');
        $rand = Str::lower(Str::random(8));
        $extClean = ltrim(strtolower($ext), '.');

        return $extClean !== ''
            ? "{$safeType}_{$slug}{$expPart}_{$stamp}_{$rand}.{$extClean}"
            : "{$safeType}_{$slug}{$expPart}_{$stamp}_{$rand}";
    }

    public function writeDepoMeta(Depo $depo): void
    {
        $payload = [
            'schema_version' => self::SCHEMA_VERSION,
            'id'             => $depo->id,
            'name'           => $depo->name,
            'register_token' => $depo->register_token,
            'password_hash'  => $depo->getRawOriginal('password'),
            'created_at'     => $depo->created_at?->format('Y-m-d H:i:s'),
            'updated_at'     => $depo->updated_at?->format('Y-m-d H:i:s'),
        ];

        $this->putJson('employee_files', "depos/{$depo->id}/" . self::DEPO_META_FILENAME, $payload);
    }

    public function writeEmployeeMeta(Employee $employee): void
    {
        $employee->loadMissing(['depo', 'files']);

        if ($employee->depo) {
            $depoMetaPath = "depos/{$employee->depo_id}/" . self::DEPO_META_FILENAME;
            if (! Storage::disk('employee_files')->exists($depoMetaPath)) {
                $this->writeDepoMeta($employee->depo);
            }
        }

        $files = $employee->files
            ->sortBy('created_at')
            ->values()
            ->map(fn ($file) => [
                'type'              => $file->type,
                'original_filename' => $file->original_filename,
                'stored_filename'   => $file->stored_filename,
                'file_path'         => $file->file_path,
                'file_size'         => (int) $file->file_size,
                'created_at'        => $file->created_at?->format('Y-m-d H:i:s'),
            ])
            ->all();

        $payload = [
            'schema_version'      => self::SCHEMA_VERSION,
            'id'                  => $employee->id,
            'depo_id'             => $employee->depo_id,
            'name'                => $employee->name,
            'ktp_number'          => $employee->ktp_number,
            'kk_number'           => $employee->kk_number,
            'address'             => $employee->address,
            'phone'               => $employee->phone,
            'email'               => $employee->email,
            'tanggal_mulai_kerja' => $employee->tanggal_mulai_kerja?->format('Y-m-d'),
            'jabatan'             => $employee->jabatan,
            'divisi'              => $employee->divisi,
            'no_rekening'         => $employee->no_rekening,
            'created_at'          => $employee->created_at?->format('Y-m-d H:i:s'),
            'updated_at'          => $employee->updated_at?->format('Y-m-d H:i:s'),
            'files'               => $files,
        ];

        $this->putJson(
            'employee_files',
            "depos/{$employee->depo_id}/{$employee->id}/" . self::ENTITY_META_FILENAME,
            $payload
        );
    }

    public function writeVehicleMeta(Vehicle $vehicle): void
    {
        $vehicle->load('files');

        $files = $vehicle->files
            ->sortBy('created_at')
            ->values()
            ->map(fn ($file) => [
                'type'              => $file->type,
                'original_filename' => $file->original_filename,
                'stored_filename'   => $file->stored_filename,
                'file_path'         => $file->file_path,
                'file_size'         => (int) $file->file_size,
                'expiry_date'       => $file->expiry_date?->format('Y-m-d'),
                'created_at'        => $file->created_at?->format('Y-m-d H:i:s'),
            ])
            ->all();

        $payload = [
            'schema_version' => self::SCHEMA_VERSION,
            'id'             => $vehicle->id,
            'mobil_id'       => $vehicle->mobil_id,
            'kode_mobil'     => $vehicle->kode_mobil,
            'no_polisi'      => $vehicle->no_polisi,
            'kode_depo'      => $vehicle->kode_depo,
            'created_at'     => $vehicle->created_at?->format('Y-m-d H:i:s'),
            'updated_at'     => $vehicle->updated_at?->format('Y-m-d H:i:s'),
            'files'          => $files,
        ];

        $this->putJson(
            'vehicle_files',
            "vehicles/{$vehicle->id}/" . self::ENTITY_META_FILENAME,
            $payload
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function readJsonFromPath(string $fullPath): ?array
    {
        if (! is_file($fullPath)) {
            return null;
        }

        $raw = @file_get_contents($fullPath);
        if ($raw === false || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Ekspor seluruh data aktif di database menjadi file depo.json & meta.json.
     *
     * @return array{depos: int, employees: int, vehicles: int}
     */
    public function exportAll(): array
    {
        $deposCount = 0;
        $employeesCount = 0;
        $vehiclesCount = 0;

        Depo::query()->orderBy('id')->chunk(100, function ($depos) use (&$deposCount) {
            foreach ($depos as $depo) {
                $this->writeDepoMeta($depo);
                $deposCount++;
            }
        });

        Employee::with(['depo', 'files'])->orderBy('id')->chunk(100, function ($employees) use (&$employeesCount) {
            foreach ($employees as $employee) {
                $this->writeEmployeeMeta($employee);
                $employeesCount++;
            }
        });

        Vehicle::with(['files', 'mobil'])->orderBy('id')->chunk(100, function ($vehicles) use (&$vehiclesCount) {
            foreach ($vehicles as $vehicle) {
                $this->writeVehicleMeta($vehicle);
                $vehiclesCount++;
            }
        });

        return [
            'depos'     => $deposCount,
            'employees' => $employeesCount,
            'vehicles'  => $vehiclesCount,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function putJson(string $disk, string $relativePath, array $payload): void
    {
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return;
        }

        Storage::disk($disk)->put($relativePath, $json . PHP_EOL);
    }
}
