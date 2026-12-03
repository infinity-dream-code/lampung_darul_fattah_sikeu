<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class mst_sekolah extends Model
{
    protected $connection = "DATA_MYSQL";

    protected $table = "mst_sekolah";

    protected $primaryKey = "urut";

    public $timestamps = false;

    public $incrementing = false;

    /**
     * Cocokkan unit Excel / Master Kelas ke baris mst_sekolah.
     * Prioritas: CODE01 (kelompok kelas) → teks unit → fallback 1 sekolah.
     */
    public static function resolveForImport(?string $unitText, ?mst_kelas $kelas = null): ?self
    {
        $unitText = trim((string) $unitText);

        // 1) Lewat kode sekolah yang tersimpan di Master Kelas (kelompok = CODE01)
        if ($kelas) {
            $kelasCode = trim((string) ($kelas->kelompok ?? ''));
            if ($kelasCode !== '') {
                $byCode = self::query()
                    ->whereRaw('TRIM(CAST(CODE01 AS CHAR)) = ?', [$kelasCode])
                    ->first();
                if ($byCode) {
                    return $byCode;
                }
            }

            $kelasUnit = trim((string) ($kelas->unit ?? ''));
            if ($kelasUnit !== '') {
                $byKelasUnit = self::matchByText($kelasUnit);
                if ($byKelasUnit) {
                    return $byKelasUnit;
                }
            }
        }

        // 2) Teks unit dari Excel (DESC01 / CODE01)
        if ($unitText !== '') {
            $byText = self::matchByText($unitText);
            if ($byText) {
                return $byText;
            }
        }

        // 3) Yayasan 1 unit: pakai satu-satunya sekolah di mst_sekolah
        if ($kelas && self::query()->count() === 1) {
            return self::query()->first();
        }

        return null;
    }

    private static function matchByText(string $text): ?self
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        $exact = self::query()
            ->where(function ($query) use ($text) {
                $query->whereRaw('UPPER(TRIM(DESC01)) = ?', [strtoupper($text)])
                    ->orWhereRaw('TRIM(CAST(CODE01 AS CHAR)) = ?', [$text]);
            })
            ->first();
        if ($exact) {
            return $exact;
        }

        return self::query()
            ->where(function ($query) use ($text) {
                $query->where('DESC01', 'like', '%' . $text . '%')
                    ->orWhere('CODE01', 'like', '%' . $text . '%');
            })
            ->first();
    }
}
