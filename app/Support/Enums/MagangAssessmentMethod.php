<?php

namespace App\Support\Enums;

/**
 * Metode penilaian akhir magang. Tidak ada rumus/bobot bawaan: setiap metode hanya menentukan
 * field mana yang wajib diisi petugas. Rumus dapat ditambahkan kemudian tanpa mengubah struktur data.
 */
enum MagangAssessmentMethod: string
{
    case Qualitative = 'yes_no';
    case Numeric = 'numeric';
    case Predicate = 'predicate';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Qualitative => 'Ya / Tidak (Kualitatif)',
            self::Numeric => 'Nilai Angka',
            self::Predicate => 'Predikat',
            self::Manual => 'Manual',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Qualitative => 'Hasil disajikan secara kualitatif dari rekap Ya/Tidak; tanpa nilai angka maupun predikat.',
            self::Numeric => 'Nilai akhir angka wajib diisi. Predikat ditentukan otomatis bila rentang nilai sudah dikonfigurasi di Master Predikat.',
            self::Predicate => 'Predikat wajib dipilih dari Master Predikat; nilai angka opsional.',
            self::Manual => 'Petugas berwenang mengisi nilai dan/atau predikat secara manual; keduanya opsional.',
        };
    }

    public function requiresScore(): bool
    {
        return $this === self::Numeric;
    }

    public function requiresPredicate(): bool
    {
        return $this === self::Predicate;
    }

    public function usesScore(): bool
    {
        return in_array($this, [self::Numeric, self::Predicate, self::Manual], true);
    }

    public function usesPredicate(): bool
    {
        return $this !== self::Qualitative;
    }

    public static function default(): self
    {
        return self::tryFrom((string) config('diklat.magang.final_assessment.default_method')) ?? self::Qualitative;
    }
}
