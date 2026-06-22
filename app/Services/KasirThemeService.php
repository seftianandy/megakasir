<?php

namespace App\Services;

use App\Models\KasirTheme;
use App\Models\PengaturanToko;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;

class KasirThemeService
{
    public function allThemes(): Collection
    {
        return KasirTheme::query()
            ->orderBy('sort_order')
            ->orderBy('nama_tema')
            ->get();
    }

    public function activeThemes(): Collection
    {
        return KasirTheme::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('nama_tema')
            ->get();
    }

    public function currentTheme(): ?KasirTheme
    {
        return KasirTheme::query()
            ->active()
            ->orderByRaw("CASE WHEN slug = 'kasir-v2' THEN 0 ELSE 1 END")
            ->orderBy('sort_order')
            ->orderBy('updated_at', 'desc')
            ->first()
            ?? $this->defaultTheme();
    }

    public function defaultTheme(): ?KasirTheme
    {
        return KasirTheme::query()
            ->where('slug', 'default')
            ->first()
            ?? KasirTheme::query()->active()->orderBy('sort_order')->first();
    }

    public function resolveViewPath(): string
    {
        $theme = $this->currentTheme() ?? $this->defaultTheme();
        $view = $theme?->view_path ?? 'filament.pages.kasir';

        return View::exists($view) ? $view : 'filament.pages.kasir';
    }

    public function activateTheme(KasirTheme $theme): void
    {
        KasirTheme::query()
            ->whereKeyNot($theme->id)
            ->update(['is_active' => false]);

        $theme->forceFill(['is_active' => true])->save();

        $pengaturan = PengaturanToko::query()->first();
        if ($pengaturan) {
            $pengaturan->forceFill([
                'kasir_theme_id' => $theme->id,
            ])->saveQuietly();
        }
    }

    public function setCurrentTheme(KasirTheme $theme): void
    {
        $this->activateTheme($theme);
    }

    public function deactivateTheme(KasirTheme $theme): void
    {
        $theme->forceFill(['is_active' => false])->save();

        if (KasirTheme::query()->active()->exists()) {
            return;
        }

        $fallback = $this->defaultTheme() ?? KasirTheme::query()->orderBy('sort_order')->first();

        if ($fallback) {
            $this->activateTheme($fallback);
        }
    }
}
