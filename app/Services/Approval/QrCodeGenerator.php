<?php

namespace App\Services\Approval;

use App\Services\Concerns\BaseService;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QrCodeGenerator extends BaseService
{
    public function storePng(string $content, string $directory, ?string $disk = null): string
    {
        $path = trim($directory, '/').'/qr-'.Str::uuid().'.png';

        Storage::disk($disk ?? config('diklat.letter.disk', 'public'))->put($path, $this->pngString($content));

        return $path;
    }

    public function pngString(string $content): string
    {
        return Builder::create()
            ->writer(new PngWriter)
            ->data($content)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::Medium)
            ->size(220)
            ->margin(8)
            ->build()
            ->getString();
    }
}
