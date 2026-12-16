<?php /*
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Page heading shared by the committee pages.
*/ ?>
<div class="page-head">
	<div>
		<?= breadcrumbs([$club->name => route('committee.members'), $title => '#']) ?>
		<h1><?= e($title) ?></h1>
		<?php if ($sub): ?>
			<p><?= e($sub) ?></p>
		<?php endif; ?>
	</div>
</div>
<div class="border-b tabs">
	<a href="<?= e(route('committee.members')) ?>" <?php if (request()->routeIs('committee.members')): ?> aria-current="page" <?php endif; ?>>Members</a>
	<a href="<?= e(route('committee.announcements')) ?>" <?php if (request()->routeIs('committee.announcements')): ?> aria-current="page" <?php endif; ?>>Announcements</a>
	<a href="<?= e(route('committee.requests')) ?>" <?php if (request()->routeIs('committee.requests')): ?> aria-current="page" <?php endif; ?>>Join requests</a>
	<a href="<?= e(route('committee.positions')) ?>" <?php if (request()->routeIs('committee.positions')): ?> aria-current="page" <?php endif; ?>>Positions and handover</a>
</div>
