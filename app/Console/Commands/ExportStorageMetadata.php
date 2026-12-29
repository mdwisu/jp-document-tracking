<?php

namespace App\Console\Commands;

use App\Services\StorageMetadataService;
use Illuminate\Console\Command;

class ExportStorageMetadata extends Command
{
    protected $signature = 'storage:export-meta';

    protected $description = 'Tulis ulang file depo.json dan meta.json untuk semua data aktif di database ke folder storage.';

    public function handle(StorageMetadataService $metadata): int
    {
        $counts = $metadata->exportAll();

        $this->info(sprintf(
            'Ekspor metadata selesai: %d depo.json, %d meta.json karyawan, %d meta.json mobil.',
            $counts['depos'],
            $counts['employees'],
            $counts['vehicles']
        ));

        return self::SUCCESS;
    }
}
