<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 * Design pattern: Factory Method (Concrete creator)
 *
 * Admin = Division of Student Affairs officer. Gets a staff profile too,
 * because approvals (approved_by) reference the staff table.
 */

namespace App\Patterns\FactoryMethod;

class AdminProfileFactory extends StaffProfileFactory
{
    protected function role(): string
    {
        return 'admin';
    }
}
