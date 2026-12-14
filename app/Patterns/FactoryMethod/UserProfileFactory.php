<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 * Design pattern: Factory Method (Creator)
 */

namespace App\Patterns\FactoryMethod;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Creator. createAccount() is the shared algorithm: create the users row, then
 * call the factory method createProfile() that each subclass overrides to build
 * the right profile (students or staff row) and role.
 */
abstract class UserProfileFactory
{
    /** Factory method: build the role-specific profile for the new user. */
    abstract protected function createProfile(User $user, array $data): UserProfile;

    abstract protected function role(): string;

    public function createAccount(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name'     => $data['name'],
                'email'    => strtolower($data['email']),
                'password' => Hash::make($data['password']),
                'phone'    => $data['phone'] ?? null,
                'role'     => $this->role(),
                'status'   => 'active',
            ]);
            $this->createProfile($user, $data);

            return $user;
        });
    }

    /** Picks the concrete creator from the requested account type. */
    public static function for(string $type): self
    {
        return match ($type) {
            'student' => new StudentProfileFactory(),
            'staff'   => new StaffProfileFactory(),
            'admin'   => new AdminProfileFactory(),
            default   => throw new \InvalidArgumentException("Unknown account type: $type"),
        };
    }
}
