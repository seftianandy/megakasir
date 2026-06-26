<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PengaturanToko extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pengaturan_tokos';

    protected $fillable = [
        'nama_toko',
        'alamat',
        'telepon',
        'email',
        'logo',
        'logo_print_ready',
        'gunakan_opsi_pilihan_produk',
        'kasir_theme_id',
        'keterangan',
        'modal_awal'
    ];

    protected $casts = [
        'gunakan_opsi_pilihan_produk' => 'boolean',
        'kasir_theme_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $toko): void {
            if ($toko->wasChanged('logo') || blank($toko->logo_print_ready)) {
                $toko->syncPrintReadyLogo();
            }
        });
    }

    public function syncPrintReadyLogo(): void
    {
        if (blank($this->logo)) {
            $this->forceFill(['logo_print_ready' => null])->saveQuietly();

            return;
        }

        $preparedPath = $this->preparePrintReadyLogo();

        if (! $preparedPath) {
            return;
        }

        $this->forceFill(['logo_print_ready' => $preparedPath])->saveQuietly();
    }

    public function resolvePrintReadyLogoPath(): ?string
    {
        if (blank($this->logo)) {
            return null;
        }

        try {
            $absolutePath = Storage::disk('public')->path($this->logo);

            return file_exists($absolutePath) ? $absolutePath : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function resolveLogoPathOrFail(): string
    {
        $path = $this->resolvePrintReadyLogoPath();

        if (! $path) {
            throw new \RuntimeException('File logo toko tidak ditemukan.');
        }

        return $path;
    }

    public function kasirTheme(): BelongsTo
    {
        return $this->belongsTo(KasirTheme::class);
    }

    protected function preparePrintReadyLogo(): ?string
    {
        try {
            $sourcePath = Storage::disk('public')->path($this->logo);

            if (! file_exists($sourcePath)) {
                return null;
            }

            $relativePath = 'logos/print-ready/' . Str::slug(pathinfo($this->logo, PATHINFO_FILENAME) ?: 'logo') . '-' . $this->id . '.png';
            $absolutePath = Storage::disk('public')->path($relativePath);
            $directory = dirname($absolutePath);

            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            if (extension_loaded('imagick')) {
                $image = new \Imagick($sourcePath);
                $image->setBackgroundColor(new \ImagickPixel('white'));

                if ($image->getImageAlphaChannel()) {
                    $image = $image->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);
                }

                $image->thumbnailImage(384, 0, true);
                $image->setImageColorspace(\Imagick::COLORSPACE_GRAY);
                $image->setImageType(\Imagick::IMGTYPE_GRAYSCALE);
                $image->thresholdImage(0.62 * \Imagick::getQuantum());
                $image->setImageFormat('png');
                $image->writeImage($absolutePath);
                $image->clear();
                $image->destroy();

                return $relativePath;
            }

            if (! function_exists('imagecreatefromstring')) {
                return null;
            }

            $imageData = file_get_contents($sourcePath);
            $src = imagecreatefromstring($imageData);

            if (! $src) {
                return null;
            }

            $width = imagesx($src);
            $height = imagesy($src);
            $targetWidth = min(384, $width);
            $targetHeight = (int) max(1, round($height * ($targetWidth / max(1, $width))));
            $dst = imagecreatetruecolor($targetWidth, $targetHeight);
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefill($dst, 0, 0, $white);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
            imagefilter($dst, IMG_FILTER_GRAYSCALE);
            imagefilter($dst, IMG_FILTER_CONTRAST, -60);

            for ($y = 0; $y < $targetHeight; $y++) {
                for ($x = 0; $x < $targetWidth; $x++) {
                    $rgb = imagecolorat($dst, $x, $y);
                    $gray = ($rgb >> 16) & 0xFF;
                    $color = $gray < 160 ? imagecolorallocate($dst, 0, 0, 0) : imagecolorallocate($dst, 255, 255, 255);
                    imagesetpixel($dst, $x, $y, $color);
                }
            }

            imagepng($dst, $absolutePath);
            imagedestroy($src);
            imagedestroy($dst);

            return $relativePath;
        } catch (\Throwable) {
            return null;
        }
    }
}
