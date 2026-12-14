<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 * Students self-register; staff accounts are created by Student Affairs (admin).
 */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Patterns\FactoryMethod\UserProfileFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public const PROGRAMMES = [
        'RSD' => 'RSD, Software Systems Development',
        'RIS' => 'RIS, Information Security',
        'RDS' => 'RDS, Data Science',
        'RSW' => 'RSW, Software Engineering',
        'RIT' => 'RIT, Internet Technology',
    ];

    public function show(): View
    {
        return view('auth.register', ['programmes' => self::PROGRAMMES]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'student_no'    => ['required', 'regex:/^\d{2}[A-Z]{3}\d{5}$/i', 'unique:students,student_no'],
            'email'         => ['required', 'email', 'max:255', 'regex:/@student\.tarc\.edu\.my$/i', 'unique:users,email'],
            'programme'     => ['required', 'in:'.implode(',', array_keys(self::PROGRAMMES))],
            'year_of_study' => ['required', 'integer', 'between:1,4'],
            'password'      => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'email.regex'      => 'Use your TAR UMT student email (name@student.tarc.edu.my).',
            'student_no.regex' => 'Student ID looks like 25WMR01234.',
        ]);

        $user = UserProfileFactory::for('student')->createAccount($data);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', 'Welcome to Campus Hub.');
    }
}
