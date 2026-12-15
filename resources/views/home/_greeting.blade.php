{{--
    Overview pages (shared by all members).
    Author: Ng Shao Kang (Member A)
    Greeting line at the top of each overview page.
--}}@php
    $line = match ($user->role) {
        'student' => 'Student, '.$user->student?->identityLine(),
        'admin'   => 'Student Affairs administrator, '.$user->staff?->identityLine(),
        default   => $user->staff?->identityLine(),
    };
@endphp
<x-page-head :title="'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening')).', '.\Illuminate\Support\Str::before($user->name, ' ')"
    :sub="$line.'.'.($committee ? ' '.ucfirst($committee->position).' of '.$committee->club->name.'.' : '').' '.now()->format('l, j F Y').'.'" />
