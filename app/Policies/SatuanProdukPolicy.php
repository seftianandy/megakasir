<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SatuanProduk;
use Illuminate\Auth\Access\HandlesAuthorization;

class SatuanProdukPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_satuan::produk');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, SatuanProduk $satuanProduk): bool
    {
        return $user->can('view_satuan::produk');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_satuan::produk');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, SatuanProduk $satuanProduk): bool
    {
        return $user->can('update_satuan::produk');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, SatuanProduk $satuanProduk): bool
    {
        return $user->can('delete_satuan::produk');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_satuan::produk');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, SatuanProduk $satuanProduk): bool
    {
        return $user->can('force_delete_satuan::produk');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_satuan::produk');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, SatuanProduk $satuanProduk): bool
    {
        return $user->can('restore_satuan::produk');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_satuan::produk');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, SatuanProduk $satuanProduk): bool
    {
        return $user->can('replicate_satuan::produk');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_satuan::produk');
    }
}
