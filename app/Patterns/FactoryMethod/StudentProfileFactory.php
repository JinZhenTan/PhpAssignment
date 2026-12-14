<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 * Design pattern: Factory Method (Concrete creator)
 */

namespace App\Patterns\FactoryMethod;

use App\Models\Student;
use App\Models\User;

class StudentProfileFactory extends UserProfileFactory
{
    protected function role(): string
    {
        return 'student';
    }

    protected function createProfile(User $user, array $data): UserProfile
    {
        return Student::create([
            'user_id'        => $user->id,
            'student_no'     => strtoupper($data['student_no']),
            'programme'      => $data['programme'],
            'tutorial_group' => $data['tutorial_group'] ?? null,
            'year_of_study'  => $data['year_of_study'] ?? 1,
        ]);
    }
}
