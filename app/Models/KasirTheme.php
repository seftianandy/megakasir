<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\File;

class KasirTheme extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kasir_themes';

    protected $fillable = [
        'nama_tema',
        'slug',
        'deskripsi',
        'preview_image',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function getViewPathAttribute(): string
    {
        return $this->slug === 'default'
            ? 'filament.pages.kasir'
            : 'filament.pages.kasir.themes.' . $this->slug;
    }

    /**
     * Auto-resolve preview image path from public/images/theme/ based on slug.
     * Convention: images/theme/{slug}-preview.png  (e.g. theme-kasir-v2-preview.png)
     * Fallback: use the stored preview_image value.
     */
    public function getPreviewImagePathAttribute(): ?string
    {
        // Try auto-resolved path from public/images/theme/ based on slug
        $autoPath = "images/theme/{$this->slug}-preview.png";
        if (File::exists(public_path($autoPath))) {
            return $autoPath;
        }

        // Fallback to stored preview_image
        if (filled($this->preview_image) && File::exists(public_path($this->preview_image))) {
            return $this->preview_image;
        }

        return $this->preview_image;
    }

    public function getPreviewUrlAttribute(): ?string
    {
        $path = $this->preview_image_path;

        if (blank($path)) {
            return null;
        }

        if (File::exists(public_path($path))) {
            return asset($path);
        }

        return null;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
