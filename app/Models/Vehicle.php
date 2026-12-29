<?php

namespace App\Models;

use App\Services\StorageRecoveryService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'mobil_id',
        'kode_mobil',
        'no_polisi',
        'kode_depo',
    ];

    private const EXPIRY_TYPES = ['stnk', 'kir', 'pajak'];

    protected static function booted(): void
    {
        static::deleting(function (Vehicle $vehicle) {
            if (! $vehicle->isForceDeleting()) {
                $vehicle->files()->get()->each->delete();
            }
        });
    }

    public function mobil(): BelongsTo
    {
        return $this->belongsTo(Mobil::class, 'mobil_id', 'MobilId');
    }

    // Depo selalu mengikuti master logistik jika tertaut, fallback ke kolom kode_depo untuk data recovery/manual.
    public function getKodeDepoAttribute($value): ?string
    {
        if (! $this->mobil_id || $this->mobil_id === StorageRecoveryService::PLACEHOLDER_MOBIL_UUID) {
            return $value;
        }

        return $this->mobil?->KodeDepo ?? $value;
    }

    public function unclassifiedFiles()
    {
        $known = [
            'barcode', 'stnk', 'kir', 'pajak',
            'foto_depan', 'foto_belakang', 'foto_kiri', 'foto_kanan',
            'foto_depan_kiri', 'foto_depan_kanan', 'foto_belakang_kiri', 'foto_belakang_kanan',
        ];

        return $this->files
            ->reject(fn (VehicleFile $file) => in_array($file->type, $known, true))
            ->sortBy('created_at')
            ->values();
    }

    public function files(): HasMany
    {
        return $this->hasMany(VehicleFile::class);
    }

    /**
     * Baris VehicleFile terbaru untuk jenis dokumen tertentu (versi yang berlaku saat ini).
     */
    public function getDocumentCountAttribute(): int
    {
        return $this->files->whereIn('type', ['barcode', 'stnk', 'kir', 'pajak'])->pluck('type')->unique()->count();
    }

    public function currentFileOfType(string $type): ?VehicleFile
    {
        return $this->files
            ->where('type', $type)
            ->sortByDesc('created_at')
            ->first();
    }

    /**
     * Semua versi dokumen jenis tertentu, terbaru duluan (untuk tampilan riwayat).
     */
    public function historyOfType(string $type)
    {
        return $this->files
            ->where('type', $type)
            ->sortByDesc('created_at')
            ->values();
    }

    public function expiryStatus(string $type): ?string
    {
        $date = $this->currentFileOfType($type)?->expiry_date;

        if (! $date) {
            return null;
        }

        if ($date->isPast()) {
            return 'expired';
        }

        if (now()->diffInDays($date, false) <= 30) {
            return 'soon';
        }

        return 'ok';
    }

    public function worstExpiryStatus(): ?string
    {
        $statuses = collect(self::EXPIRY_TYPES)->map(fn ($type) => $this->expiryStatus($type));

        if ($statuses->contains('expired')) {
            return 'expired';
        }

        if ($statuses->contains('soon')) {
            return 'soon';
        }

        if ($statuses->contains('ok')) {
            return 'ok';
        }

        return null;
    }
}
