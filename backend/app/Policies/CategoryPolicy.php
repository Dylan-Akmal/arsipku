<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    /**
     * Hanya kategori buatan pengguna sendiri yang boleh diubah.
     * Kategori bawaan (user_id kosong) tidak bisa diubah siapa pun.
     */
    public function update(User $user, Category $category): bool
    {
        return $category->user_id !== null && (int) $category->user_id === (int) $user->id;
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->update($user, $category);
    }
}