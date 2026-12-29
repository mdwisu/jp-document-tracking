<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StorageRecoveryService
{
    public const PLACEHOLDER_MOBIL_UUID = '00000000-0000-0000-0000-000000000000';

    public const EMPLOYEE_TYPE_ORDER = ['ktp', 'kk', 'penjamin', 'ijazah'];

    public const VEHICLE_KNOWN_TYPES = [
        'foto_belakang_kanan',
        'foto_belakang_kiri',
        'foto_depan_kanan',
        'foto_depan_kiri',
        'foto_belakang',
        'foto_depan',
        'foto_kanan',
        'foto_kiri',
        'barcode',
        'stnk',
        'pajak',
        'kir',
    ];

    public const UNCLASSIFIED_VEHICLE_TYPE = 'belum_diklasifikasi';

    public function __construct(private readonly StorageMetadataService $metadata)
    {
    }

    /**
     * Pindai file di disk employee_files dan vehicle_files tanpa menyentuh database.
     *
     * @return array{
     *   depos: array<int, array<int, array<int, array{filename: string, path: string, size: int, mtime: int}>>>,
     *   vehicles: array<int, array<int, array{filename: string, path: string, size: int, mtime: int}>>,
     *   depo_meta: array<int, array<string, mixed>>,
     *   employee_meta: array<int, array<string, mixed>>,
     *   vehicle_meta: array<int, array<string, mixed>>
     * }
     */
    public function scanDisk(): array
    {
        [$depos, $depoMeta, $employeeMeta] = $this->scanEmployeeDepos();
        [$vehicles, $vehicleMeta] = $this->scanVehicles();

        return [
            'depos'         => $depos,
            'vehicles'      => $vehicles,
            'depo_meta'     => $depoMeta,
            'employee_meta' => $employeeMeta,
            'vehicle_meta'  => $vehicleMeta,
        ];
    }

    /**
     * Sinkronkan folder & file di storage ke database secara idempoten.
     * Memprioritaskan data dari depo.json / meta.json bila tersedia, lalu prefix nama file,
     * dan terakhir fallback ke urutan timestamp file.
     * Record yang sudah ada di DB (termasuk yang di-soft-delete) tidak ditimpa.
     *
     * @return array<string, int>
     */
    public function sync(?string $defaultPassword = null, bool $dryRun = false): array
    {
        $scanned = $this->scanDisk();

        $existingDepoIds = array_flip(DB::table('depos')->pluck('id')->map(fn ($v) => (int) $v)->all());
        $existingDepoTokens = array_flip(DB::table('depos')->whereNotNull('register_token')->pluck('register_token')->all());
        $existingEmployeeIds = array_flip(DB::table('employees')->pluck('id')->map(fn ($v) => (int) $v)->all());
        $existingEmpFilePaths = array_flip(DB::table('employee_files')->pluck('file_path')->all());

        $usedTypesByEmployee = [];
        foreach (DB::table('employee_files')->get(['employee_id', 'type']) as $row) {
            $usedTypesByEmployee[(int) $row->employee_id][$row->type] = true;
        }

        $existingVehicleIds = array_flip(DB::table('vehicles')->pluck('id')->map(fn ($v) => (int) $v)->all());
        $existingVehFilePaths = array_flip(DB::table('vehicle_files')->pluck('file_path')->all());

        $defaultPasswordHash = ($defaultPassword !== null && $defaultPassword !== '')
            ? Hash::make($defaultPassword)
            : null;
        $now = now()->format('Y-m-d H:i:s');

        $deposToInsert = [];
        $employeesToInsert = [];
        $employeeFilesToInsert = [];

        $deposFound = 0;
        $employeesFound = 0;
        $employeeFilesFound = 0;

        foreach ($scanned['depos'] as $depoId => $employees) {
            $deposFound++;
            $earliestDepoTime = null;
            $depoMeta = $scanned['depo_meta'][$depoId] ?? null;

            foreach ($employees as $employeeId => $files) {
                $employeesFound++;
                $employeeFilesFound += count($files);

                $empMeta = $scanned['employee_meta'][$employeeId] ?? null;
                $metaFilesByStored = $this->indexMetaFiles($empMeta['files'] ?? []);

                $earliestEmpTime = ! empty($files) ? $files[0]['mtime'] : null;
                if ($earliestEmpTime !== null && ($earliestDepoTime === null || $earliestEmpTime < $earliestDepoTime)) {
                    $earliestDepoTime = $earliestEmpTime;
                }

                $empCreatedAt = $this->validTimestamp($empMeta['created_at'] ?? null)
                    ?? ($earliestEmpTime ? Carbon::createFromTimestamp($earliestEmpTime)->format('Y-m-d H:i:s') : $now);
                $empUpdatedAt = $this->validTimestamp($empMeta['updated_at'] ?? null) ?? $empCreatedAt;

                if (! isset($existingEmployeeIds[$employeeId])) {
                    $employeesToInsert[] = [
                        'id'                  => $employeeId,
                        'depo_id'             => $depoId,
                        'name'                => $this->nonEmptyString($empMeta['name'] ?? null, "Karyawan #{$employeeId} (Perlu Dilengkapi)"),
                        'ktp_number'          => $this->nonEmptyString($empMeta['ktp_number'] ?? null, '-'),
                        'kk_number'           => $this->nonEmptyString($empMeta['kk_number'] ?? null, '-'),
                        'address'             => $this->nonEmptyString($empMeta['address'] ?? null, '-'),
                        'phone'               => $this->nonEmptyString($empMeta['phone'] ?? null, '-'),
                        'email'               => $this->nonEmptyString($empMeta['email'] ?? null, '-'),
                        'tanggal_mulai_kerja' => $this->validDate($empMeta['tanggal_mulai_kerja'] ?? null),
                        'jabatan'             => $this->nullableString($empMeta['jabatan'] ?? null),
                        'divisi'              => $this->nullableString($empMeta['divisi'] ?? null),
                        'no_rekening'         => $this->nullableString($empMeta['no_rekening'] ?? null),
                        'created_at'          => $empCreatedAt,
                        'updated_at'          => $empUpdatedAt,
                    ];
                    $existingEmployeeIds[$employeeId] = true;
                }

                foreach ($files as $file) {
                    if (isset($existingEmpFilePaths[$file['path']])) {
                        continue;
                    }

                    $fileMeta = $metaFilesByStored[$file['filename']] ?? null;
                    $preferredType = $this->nullableString($fileMeta['type'] ?? null)
                        ?? $this->inferEmployeeTypeFromFilename($file['filename']);

                    $type = $this->resolveAvailableEmployeeType($preferredType, $usedTypesByEmployee[$employeeId] ?? []);
                    $usedTypesByEmployee[$employeeId][$type] = true;

                    $ext = pathinfo($file['filename'], PATHINFO_EXTENSION);
                    $extSuffix = $ext !== '' ? ".{$ext}" : '';
                    $fileCreatedAt = $this->validTimestamp($fileMeta['created_at'] ?? null)
                        ?? Carbon::createFromTimestamp($file['mtime'])->format('Y-m-d H:i:s');

                    $displayName = $this->nullableString($fileMeta['original_filename'] ?? null);
                    if ($displayName === null) {
                        $nameSlug = Str::slug($this->nonEmptyString($empMeta['name'] ?? null, ''), '_');
                        $prefix = $nameSlug !== '' ? $nameSlug : "Karyawan_{$employeeId}";
                        $displayName = "{$prefix}_" . strtoupper($type) . $extSuffix;
                    }

                    $employeeFilesToInsert[] = [
                        'employee_id'       => $employeeId,
                        'type'              => $type,
                        'original_filename' => $displayName,
                        'stored_filename'   => $file['filename'],
                        'file_path'         => $file['path'],
                        'file_size'         => $file['size'],
                        'created_at'        => $fileCreatedAt,
                        'updated_at'        => $fileCreatedAt,
                    ];
                    $existingEmpFilePaths[$file['path']] = true;
                }
            }

            if (! isset($existingDepoIds[$depoId])) {
                $depoCreatedAt = $this->validTimestamp($depoMeta['created_at'] ?? null)
                    ?? ($earliestDepoTime ? Carbon::createFromTimestamp($earliestDepoTime)->format('Y-m-d H:i:s') : $now);
                $depoUpdatedAt = $this->validTimestamp($depoMeta['updated_at'] ?? null) ?? $depoCreatedAt;

                $metaToken = $this->nullableString($depoMeta['register_token'] ?? null);
                $registerToken = ($metaToken !== null && strlen($metaToken) <= 64 && ! isset($existingDepoTokens[$metaToken]))
                    ? $metaToken
                    : Str::random(40);
                $existingDepoTokens[$registerToken] = true;

                $metaHash = $this->nullableString($depoMeta['password_hash'] ?? null);
                $passwordHash = ($metaHash !== null && str_starts_with($metaHash, '$2y$'))
                    ? $metaHash
                    : $defaultPasswordHash;

                $deposToInsert[] = [
                    'id'             => $depoId,
                    'name'           => $this->nonEmptyString($depoMeta['name'] ?? null, "Depo #{$depoId}"),
                    'password'       => $passwordHash,
                    'register_token' => $registerToken,
                    'created_at'     => $depoCreatedAt,
                    'updated_at'     => $depoUpdatedAt,
                ];
                $existingDepoIds[$depoId] = true;
            }
        }

        $vehiclesToInsert = [];
        $vehicleFilesToInsert = [];
        $vehiclesFound = 0;
        $vehicleFilesFound = 0;

        foreach ($scanned['vehicles'] as $vehicleId => $files) {
            $vehiclesFound++;
            $vehicleFilesFound += count($files);

            $vehMeta = $scanned['vehicle_meta'][$vehicleId] ?? null;
            $metaFilesByStored = $this->indexMetaFiles($vehMeta['files'] ?? []);

            $earliestVehTime = ! empty($files) ? $files[0]['mtime'] : null;
            $vehCreatedAt = $this->validTimestamp($vehMeta['created_at'] ?? null)
                ?? ($earliestVehTime ? Carbon::createFromTimestamp($earliestVehTime)->format('Y-m-d H:i:s') : $now);
            $vehUpdatedAt = $this->validTimestamp($vehMeta['updated_at'] ?? null) ?? $vehCreatedAt;

            $metaMobilId = $this->nullableString($vehMeta['mobil_id'] ?? null);
            $mobilId = ($metaMobilId !== null && Str::isUuid($metaMobilId))
                ? $metaMobilId
                : self::PLACEHOLDER_MOBIL_UUID;

            $noPolisi = $this->nonEmptyString($vehMeta['no_polisi'] ?? null, "Mobil #{$vehicleId} (Perlu Dilengkapi)");

            if (! isset($existingVehicleIds[$vehicleId])) {
                $vehiclesToInsert[] = [
                    'id'         => $vehicleId,
                    'mobil_id'   => $mobilId,
                    'kode_mobil' => $this->nonEmptyString($vehMeta['kode_mobil'] ?? null, "MOBIL-{$vehicleId}"),
                    'no_polisi'  => $noPolisi,
                    'kode_depo'  => $this->nullableString($vehMeta['kode_depo'] ?? null),
                    'created_at' => $vehCreatedAt,
                    'updated_at' => $vehUpdatedAt,
                ];
                $existingVehicleIds[$vehicleId] = true;
            }

            foreach ($files as $index => $file) {
                if (isset($existingVehFilePaths[$file['path']])) {
                    continue;
                }

                $fileMeta = $metaFilesByStored[$file['filename']] ?? null;
                $type = $this->nullableString($fileMeta['type'] ?? null)
                    ?? $this->inferVehicleTypeFromFilename($file['filename'])
                    ?? self::UNCLASSIFIED_VEHICLE_TYPE;

                $expiryDate = $this->validDate($fileMeta['expiry_date'] ?? null)
                    ?? $this->inferExpiryDateFromFilename($file['filename']);
                if (! in_array($type, ['stnk', 'kir', 'pajak'], true)) {
                    $expiryDate = null;
                }

                $ext = pathinfo($file['filename'], PATHINFO_EXTENSION);
                $extSuffix = $ext !== '' ? ".{$ext}" : '';
                $fileCreatedAt = $this->validTimestamp($fileMeta['created_at'] ?? null)
                    ?? Carbon::createFromTimestamp($file['mtime'])->format('Y-m-d H:i:s');
                $stamp = Carbon::createFromTimestamp($file['mtime'])->format('YmdHis');

                $displayName = $this->nullableString($fileMeta['original_filename'] ?? null);
                if ($displayName === null) {
                    $plateSlug = Str::slug($this->nonEmptyString($vehMeta['no_polisi'] ?? null, ''), '_');
                    $displayName = $plateSlug !== ''
                        ? "{$plateSlug}_" . strtoupper($type) . "_{$stamp}{$extSuffix}"
                        : "MOBIL_{$vehicleId}_FILE" . ($index + 1) . "_{$stamp}{$extSuffix}";
                }

                $vehicleFilesToInsert[] = [
                    'vehicle_id'        => $vehicleId,
                    'type'              => $type,
                    'original_filename' => $displayName,
                    'stored_filename'   => $file['filename'],
                    'file_path'         => $file['path'],
                    'file_size'         => $file['size'],
                    'expiry_date'       => $expiryDate,
                    'created_at'        => $fileCreatedAt,
                    'updated_at'        => $fileCreatedAt,
                ];
                $existingVehFilePaths[$file['path']] = true;
            }
        }

        if (! $dryRun) {
            $this->insertWithExplicitIds('depos', $deposToInsert);
            $this->insertWithExplicitIds('employees', $employeesToInsert);
            $this->insertInChunks('employee_files', $employeeFilesToInsert);

            $this->insertWithExplicitIds('vehicles', $vehiclesToInsert);
            $this->insertInChunks('vehicle_files', $vehicleFilesToInsert);
        }

        return [
            'depos_found'            => $deposFound,
            'depos_created'          => count($deposToInsert),
            'employees_found'        => $employeesFound,
            'employees_created'      => count($employeesToInsert),
            'employee_files_found'   => $employeeFilesFound,
            'employee_files_created' => count($employeeFilesToInsert),
            'vehicles_found'         => $vehiclesFound,
            'vehicles_created'       => count($vehiclesToInsert),
            'vehicle_files_found'    => $vehicleFilesFound,
            'vehicle_files_created'  => count($vehicleFilesToInsert),
        ];
    }

    /**
     * @return array{
     *   0: array<int, array<int, array<int, array{filename: string, path: string, size: int, mtime: int}>>>,
     *   1: array<int, array<string, mixed>>,
     *   2: array<int, array<string, mixed>>
     * }
     */
    private function scanEmployeeDepos(): array
    {
        $root = Storage::disk('employee_files')->path('depos');
        if (! is_dir($root)) {
            return [[], [], []];
        }

        $depos = [];
        $depoMeta = [];
        $employeeMeta = [];

        foreach ($this->numericSubdirs($root) as $depoId) {
            $depoPath = $root . DIRECTORY_SEPARATOR . $depoId;
            $meta = $this->metadata->readJsonFromPath($depoPath . DIRECTORY_SEPARATOR . StorageMetadataService::DEPO_META_FILENAME);
            if ($meta !== null) {
                $depoMeta[$depoId] = $meta;
            }

            $employees = [];
            foreach ($this->numericSubdirs($depoPath) as $employeeId) {
                $empPath = $depoPath . DIRECTORY_SEPARATOR . $employeeId;
                $eMeta = $this->metadata->readJsonFromPath($empPath . DIRECTORY_SEPARATOR . StorageMetadataService::ENTITY_META_FILENAME);
                if ($eMeta !== null) {
                    $employeeMeta[$employeeId] = $eMeta;
                }

                $files = $this->listRegularFiles($empPath, "depos/{$depoId}/{$employeeId}");
                if ($files !== [] || $eMeta !== null) {
                    $employees[$employeeId] = $files;
                }
            }

            if ($employees !== [] || $meta !== null) {
                $depos[$depoId] = $employees;
            }
        }

        return [$depos, $depoMeta, $employeeMeta];
    }

    /**
     * @return array{
     *   0: array<int, array<int, array{filename: string, path: string, size: int, mtime: int}>>,
     *   1: array<int, array<string, mixed>>
     * }
     */
    private function scanVehicles(): array
    {
        $root = Storage::disk('vehicle_files')->path('vehicles');
        if (! is_dir($root)) {
            return [[], []];
        }

        $vehicles = [];
        $vehicleMeta = [];

        foreach ($this->numericSubdirs($root) as $vehicleId) {
            $vehPath = $root . DIRECTORY_SEPARATOR . $vehicleId;
            $meta = $this->metadata->readJsonFromPath($vehPath . DIRECTORY_SEPARATOR . StorageMetadataService::ENTITY_META_FILENAME);
            if ($meta !== null) {
                $vehicleMeta[$vehicleId] = $meta;
            }

            $files = $this->listRegularFiles($vehPath, "vehicles/{$vehicleId}");
            if ($files !== [] || $meta !== null) {
                $vehicles[$vehicleId] = $files;
            }
        }

        return [$vehicles, $vehicleMeta];
    }

    /**
     * @return array<int, int>
     */
    private function numericSubdirs(string $dir): array
    {
        $entries = @scandir($dir);
        if ($entries === false) {
            return [];
        }

        $ids = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || ! ctype_digit($entry)) {
                continue;
            }
            if (is_dir($dir . DIRECTORY_SEPARATOR . $entry)) {
                $ids[] = (int) $entry;
            }
        }

        sort($ids, SORT_NUMERIC);

        return $ids;
    }

    /**
     * @return array<int, array{filename: string, path: string, size: int, mtime: int}>
     */
    private function listRegularFiles(string $dir, string $relativePrefix): array
    {
        $entries = @scandir($dir);
        if ($entries === false) {
            return [];
        }

        $files = [];
        foreach ($entries as $entry) {
            if (
                $entry === '.'
                || $entry === '..'
                || str_starts_with($entry, '.')
                || strcasecmp($entry, 'Thumbs.db') === 0
                || StorageMetadataService::isMetadataFilename($entry)
            ) {
                continue;
            }

            $fullPath = $dir . DIRECTORY_SEPARATOR . $entry;
            if (! is_file($fullPath)) {
                continue;
            }

            $files[] = [
                'filename' => $entry,
                'path'     => "{$relativePrefix}/{$entry}",
                'size'     => (int) (@filesize($fullPath) ?: 0),
                'mtime'    => (int) (@filemtime($fullPath) ?: time()),
            ];
        }

        usort($files, fn (array $a, array $b) => ($a['mtime'] <=> $b['mtime']) ?: strcmp($a['filename'], $b['filename']));

        return $files;
    }

    /**
     * @param mixed $filesList
     * @return array<string, array<string, mixed>>
     */
    private function indexMetaFiles(mixed $filesList): array
    {
        if (! is_array($filesList)) {
            return [];
        }

        $indexed = [];
        foreach ($filesList as $entry) {
            if (is_array($entry) && ! empty($entry['stored_filename']) && is_string($entry['stored_filename'])) {
                $indexed[$entry['stored_filename']] = $entry;
            }
        }

        return $indexed;
    }

    private function inferEmployeeTypeFromFilename(string $filename): ?string
    {
        $lower = strtolower($filename);
        foreach (self::EMPLOYEE_TYPE_ORDER as $type) {
            if (str_starts_with($lower, "{$type}_") || str_starts_with($lower, "{$type}-")) {
                return $type;
            }
        }

        return null;
    }

    private function inferVehicleTypeFromFilename(string $filename): ?string
    {
        $lower = strtolower($filename);
        foreach (self::VEHICLE_KNOWN_TYPES as $type) {
            if (str_starts_with($lower, "{$type}_") || str_starts_with($lower, "{$type}-")) {
                return $type;
            }
        }

        return null;
    }

    private function inferExpiryDateFromFilename(string $filename): ?string
    {
        if (preg_match('/_exp-(\d{4}-\d{2}-\d{2})(?:[_.\-]|$)/i', $filename, $matches)) {
            return $this->validDate($matches[1]);
        }

        return null;
    }

    /**
     * @param array<string, bool> $usedTypes
     */
    private function resolveAvailableEmployeeType(?string $preferred, array $usedTypes): string
    {
        if ($preferred !== null && ! isset($usedTypes[$preferred])) {
            return $preferred;
        }

        foreach (self::EMPLOYEE_TYPE_ORDER as $type) {
            if (! isset($usedTypes[$type])) {
                return $type;
            }
        }

        $i = 1;
        while (isset($usedTypes["lainnya_{$i}"])) {
            $i++;
        }

        return "lainnya_{$i}";
    }

    private function nonEmptyString(mixed $value, string $fallback): string
    {
        if (! is_string($value)) {
            return $fallback;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : $fallback;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value))) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', trim($value))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function validTimestamp(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value))->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function insertWithExplicitIds(string $table, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $isSqlSrv = DB::connection()->getDriverName() === 'sqlsrv';

        DB::transaction(function () use ($table, $rows, $isSqlSrv) {
            if ($isSqlSrv) {
                DB::unprepared("SET IDENTITY_INSERT [{$table}] ON");
            }

            try {
                foreach (array_chunk($rows, 50) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            } finally {
                if ($isSqlSrv) {
                    DB::unprepared("SET IDENTITY_INSERT [{$table}] OFF");
                }
            }
        });
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function insertInChunks(string $table, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        DB::transaction(function () use ($table, $rows) {
            foreach (array_chunk($rows, 50) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        });
    }
}
