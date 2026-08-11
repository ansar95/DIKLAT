<?php

namespace App\Support\Enums;

enum ApplicantActivityType: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case Activated = 'activated';
    case Deactivated = 'deactivated';
    case PhotoUploaded = 'photo_uploaded';
    case PhotoRemoved = 'photo_removed';
    case EmailChanged = 'email_changed';
    case PhoneChanged = 'phone_changed';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Pemohon ditambahkan',
            self::Updated => 'Data diperbarui',
            self::Deleted => 'Pemohon dihapus',
            self::Activated => 'Status diaktifkan',
            self::Deactivated => 'Status dinonaktifkan',
            self::PhotoUploaded => 'Pas foto diunggah',
            self::PhotoRemoved => 'Pas foto dihapus',
            self::EmailChanged => 'Email diubah',
            self::PhoneChanged => 'Nomor HP diubah',
        };
    }
}
