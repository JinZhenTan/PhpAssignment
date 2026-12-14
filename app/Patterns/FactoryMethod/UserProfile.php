<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 * Design pattern: Factory Method (Product interface)
 */

namespace App\Patterns\FactoryMethod;

interface UserProfile
{
    /** Short identity line shown in headers and scanners, e.g. "24WMR01234, RSD Year 2". */
    public function identityLine(): string;
}
