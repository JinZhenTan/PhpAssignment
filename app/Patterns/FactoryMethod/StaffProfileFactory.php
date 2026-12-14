<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 * Design pattern: Factory Method (Concrete creator)
 */

namespace App\Patterns\FactoryMethod;

use App\Models\Staff;
use App\Models\User;

class StaffProfileFactory extends UserProfileFactory
{
    protected function role(): string
    {
        return 'staff';
    }

    protected function createProfile(User $user, array $data): UserProfile
    {
        return Staff::create([
            'user_id'    => $user->id,
            'staff_no'   => strtoupper($data['staff_no']),
            'department' => $data['department'],
            'position'   => $data['position'] ?? null,
        ]);
    }
}
