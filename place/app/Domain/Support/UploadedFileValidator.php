<?php

namespace App\Domain\Support;

use App\Exceptions\DomainException;
use Illuminate\Http\UploadedFile;

class UploadedFileValidator
{
    /**
     * @param  array<int, string>  $extensions
     * @param  array<int, string>  $mimes
     */
    public static function assertValid(
        UploadedFile $file,
        array $extensions,
        array $mimes,
        int $maxKilobytes,
        string $label = 'File',
    ): void {
        if (! $file->isValid()) {
            throw new DomainException("{$label} gagal diunggah.");
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, $extensions, true)) {
            throw new DomainException("{$label} harus bertipe: ".implode(', ', $extensions).'.');
        }

        if (! in_array($file->getMimeType(), $mimes, true)) {
            throw new DomainException("{$label} memiliki tipe MIME yang tidak diizinkan.");
        }

        if ($file->getSize() > $maxKilobytes * 1024) {
            throw new DomainException("{$label} maksimal {$maxKilobytes} KB.");
        }
    }

    public static function assertImage(UploadedFile $file, string $label = 'Gambar', int $maxKilobytes = 2048): void
    {
        self::assertValid(
            $file,
            ['jpg', 'jpeg', 'png', 'webp'],
            ['image/jpeg', 'image/png', 'image/webp'],
            $maxKilobytes,
            $label,
        );
    }

    public static function assertKycDocument(UploadedFile $file, string $label = 'Dokumen KYC', int $maxKilobytes = 2048): void
    {
        self::assertValid(
            $file,
            ['jpg', 'jpeg', 'png', 'pdf'],
            ['image/jpeg', 'image/png', 'application/pdf'],
            $maxKilobytes,
            $label,
        );
    }
}
