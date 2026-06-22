<?php

namespace App\Policies;

use App\Models\KasirTheme;
use App\Models\User;

class KasirThemePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_kasir::theme');
    }

    public function view(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('view_kasir::theme');
    }

    public function create(User $user): bool
    {
        return $user->can('create_kasir::theme');
    }

    public function update(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('update_kasir::theme');
    }

    public function delete(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('delete_kasir::theme');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_kasir::theme');
    }

    public function forceDelete(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('force_delete_kasir::theme');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_kasir::theme');
    }

    public function restore(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('restore_kasir::theme');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_kasir::theme');
    }

    public function replicate(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('replicate_kasir::theme');
    }

    public function reorder(User $user): bool
    {
        return $user->can('reorder_kasir::theme');
    }
}
