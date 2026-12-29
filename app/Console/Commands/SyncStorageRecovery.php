<?php

namespace App\Console\Commands;

use App\Services\StorageRecoveryService;
use Illuminate\Console\Command;

class SyncStorageRecovery extends Command
{
    protected $signature = 'storage:sync
        {--default-password= : Password opsional untuk depo baru (kosongkan agar tanpa password sampai diset di web)}
        {--dry-run : Simulasi tanpa menulis ke database}';

    protected $description = 'Sinkronkan folder & file di storage/app/private (depos & vehicles) ke database agar bisa ditampilkan dan diedit.';

    public function handle(StorageRecoveryService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $rawPassword = $this->option('default-password');
        $password = is_string($rawPassword) && $rawPassword !== '' ? $rawPassword : null;

        if ($dryRun) {
            $this->warn('Mode DRY-RUN aktif: tidak ada data yang ditulis ke database.');
        }

        $summary = $service->sync($password, $dryRun);

        $this->table(
            ['Entitas', 'Ditemukan di Storage', $dryRun ? 'Akan Dibuat' : 'Berhasil Dibuat'],
            [
                ['Depo', $summary['depos_found'], $summary['depos_created']],
                ['Karyawan', $summary['employees_found'], $summary['employees_created']],
                ['Berkas Karyawan', $summary['employee_files_found'], $summary['employee_files_created']],
                ['Mobil', $summary['vehicles_found'], $summary['vehicles_created']],
                ['Berkas Mobil', $summary['vehicle_files_found'], $summary['vehicle_files_created']],
            ]
        );

        if (! $dryRun && $summary['depos_created'] > 0) {
            if ($password !== null) {
                $this->info("Password default depo yang baru dibuat: {$password} (atau gunakan Master Password Developer).");
            } else {
                $this->info('Depo yang baru dibuat tidak memakai password (bisa langsung dibuka & diset passwordnya lewat halaman depo).');
            }
        }

        return self::SUCCESS;
    }
}
