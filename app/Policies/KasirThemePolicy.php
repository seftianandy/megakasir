<?php

namespace App\Policies;

use App\Models\User;
use App\Models\KasirTheme;
use Illuminate\Auth\Access\HandlesAuthorization;

class KasirThemePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_kasir::theme');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('view_kasir::theme');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_kasir::theme');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('update_kasir::theme');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('delete_kasir::theme');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_kasir::theme');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('force_delete_kasir::theme');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_kasir::theme');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('restore_kasir::theme');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_kasir::theme');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, KasirTheme $kasirTheme): bool
    {
        return $user->can('replicate_kasir::theme');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_kasir::theme');
    }
}
