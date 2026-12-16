<?php /*
    Overview pages (shared by all members).
    Author: Ng Shao Kang (Member A)
    Greeting line at the top of each overview page.
*/ ?>
<?php
    $line = match ($user->role) {
        'student' => 'Student, '.$user->student?->identityLine(),
        'admin'   => 'Student Affairs administrator, '.$user->staff?->identityLine(),
        default   => $user->staff?->identityLine(),
    };
?>
<div class="page-head">
	<div>
		<h1><?= e('Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening')).', '.\Illuminate\Support\Str::before($user->name, ' ')) ?></h1>
		<?php if ($line.'.'.($committee ? ' '.ucfirst($committee->position).' of '.$committee->club->name.'.' : '').' '.now()->format('l, j F Y').'.'): ?>
			<p><?= e($line.'.'.($committee ? ' '.ucfirst($committee->position).' of '.$committee->club->name.'.' : '').' '.now()->format('l, j F Y').'.') ?></p>
		<?php endif; ?>
	</div>
	<?php if ($user->role === 'student'): ?>
		<div class="page-actions">
			<a class="btn" href="<?= e(route('loans.create')) ?>"><?= icon('box', 16) ?>Borrow equipment</a>
			<a class="btn btn-primary" href="<?= e(route('facilities.map')) ?>"><?= icon('cal', 16) ?>Book a facility</a>
		</div>
	<?php endif; ?>
</div>
