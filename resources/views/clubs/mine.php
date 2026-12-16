<?php /*
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    The clubs a student belongs to or has asked to join.
*/ ?>
<?php $pageTitle = 'My clubs'; ?>
<?php ob_start(); ?>
<?php
    $active = $memberships->where('status', 'approved');
    $waiting = $memberships->where('status', 'pending');
    $waitCount = $waiting->count() + ($application && $application->club->status === 'pending' ? 1 : 0);
    $initials = fn ($name) => collect(preg_split('/\s+/', $name))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');
?>
<div class="page-head">
	<div>
		<h1>My clubs</h1>
		<p>Clubs you belong to, requests still waiting for an answer, and clubs open for new members.</p>
	</div>
	<div class="page-actions"><a class="btn btn-primary" href="<?= e(route('clubs.create')) ?>"><?= icon('plus') ?>Start a new club</a></div>
</div>
<?php if ($errors->has('club')): ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($errors->first('club')) ?></span>
	</div>
<?php endif; ?>
<?php if ($application && $application->club->status !== 'pending'): ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span>Your application for <?= e($application->club->name) ?> was not approved by Student Affairs.</span>
	</div>
<?php endif; ?>
<?php if ($waitCount): ?>
	<section class="wait-card">
		<div class="wait-head">
			<?= icon('clock', 20) ?>
			<h2><?= e($waitCount) ?> <?= e(\Illuminate\Support\Str::plural('request', $waitCount)) ?> waiting</h2>
		</div>
		<?php foreach ($waiting as $m): ?>
			<div class="wait-row">
				<span class="flex-1 min-w-0"><a class="cell-title" href="<?= e(route('clubs.show', $m->club)) ?>"><?= e($m->club->name) ?></a><br><span class="muted">Join request sent <?= e($m->created_at->format('j M')) ?>, waiting for the committee</span></span>
				<span class="badge badge-warn">Pending</span>
				<form method="post" action="<?= e(route('clubs.withdraw', $m->club)) ?>"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Withdraw</button></form>
			</div>
		<?php endforeach; ?>
		<?php if ($application && $application->club->status === 'pending'): ?>
			<div class="wait-row">
				<span class="flex-1 min-w-0"><b class="cell-title"><?= e($application->club->name) ?></b><br><span class="muted">New club you proposed. Your application is waiting for Student Affairs. You become president if it is approved.</span></span>
				<span class="badge badge-warn">Pending</span>
			</div>
		<?php endif; ?>
	</section>
<?php endif; ?>
<section class="d-flex flex-column gap-14">
	<div class="section-head">
		<h2>Member of</h2>
	</div>
	<?php if ($active->isEmpty()): ?>
		<section class="panel"> <?= empty_state('You are not in a club yet. Ask to join one below.') ?> </section>
	<?php else: ?>
		<div class="club-cards">
			<?php foreach ($active as $m): ?>
				<?php $next = $nextEvents->get($m->club_id); ?>
				<article class="panel club-card">
					<div class="club-top">
						<?php if ($m->club->image_path): ?>
							<img class="club-mark club-mark-img" src="<?= e($m->club->imageUrl()) ?>" alt="">
						<?php else: ?>
							<span class="club-mark"><?= e(strtoupper($initials($m->club->name))) ?></span>
						<?php endif; ?>
						<span class="min-w-0">
							<h3><a href="<?= e(route('clubs.show', $m->club)) ?>"><?= e($m->club->name) ?></a></h3>
							<span class="muted"><?= e(ucfirst($m->position)) ?>, <?= e($m->club->members()->count()) ?> members</span>
						</span>
					</div>
					<div class="club-next">
						<span class="stat-label">Next event</span>
						<?php if ($next): ?>
							<a class="cell-title" href="<?= e(route('events.show', $next)) ?>"><?= e($next->title) ?>, <?= e($next->start_datetime->format('D j M')) ?></a>
						<?php else: ?>
							<span>None planned yet</span>
						<?php endif; ?>
					</div>
					<span class="muted">Advisor: <?= e($m->club->advisor?->user->name ?? 'None') ?>. Joined <?= e($m->joined_at?->format('M Y')) ?>.</span>
					<div class="club-actions">
						<a class="btn" href="<?= e(route('clubs.show', $m->club)) ?>">Open club</a>
						<?php if ($m->position !== 'member'): ?>
							<a class="btn" href="<?= e(route('committee.members')) ?>">Manage</a>
						<?php else: ?>
							<form method="post" action="<?= e(route('clubs.leave', $m->club)) ?>" onsubmit="return confirm(<?= js_value('Leave '.$m->club->name.'?') ?>)"><?= csrf_field() ?><button class="btn btn-danger" type="submit">Leave club</button></form>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
<?php if ($news->isNotEmpty()): ?>
	<section class="panel overflow-hidden">
		<div class="panel-head">
			<h2>Latest from your clubs</h2>
		</div>
		<ul class="news-list">
			<?php foreach ($news as $a): ?>
				<li class="news-item">
					<?php if ($a->image_path): ?>
						<?= image_view($a->imageUrl(), 'Picture for '.$a->title, 'img-view img-thumb') ?>
					<?php endif; ?>
					<div class="news-text">
						<b><?= e($a->title) ?></b>
						<p><?= e(\Illuminate\Support\Str::limit($a->body, 160)) ?></p>
						<span class="muted fs-13"><?= e($a->club->name) ?>, <span class="num"><?= e($a->created_at->format('j M')) ?></span></span>
					</div>
					<a class="btn btn-sm" href="<?= e(route('clubs.show', $a->club_id)) ?>#announcements">Read</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>
<section class="panel overflow-hidden">
	<div class="panel-head">
		<h2>Find a club</h2>
	</div>
	<div class="panel-toolbar">
		<form class="d-contents" method="get">
			<?= keep_query(['q', 'sort']) ?>
			<label class="search filter-search">
				<?= icon('search') ?>
				<input type="search" name="q" value="<?= e(request('q')) ?>" placeholder="Find a club by name" aria-label="Find a club by name">
			</label>
			<?= sort_select($sort) ?> <span class="fs-13 muted"><?= e($clubs->count()) ?> clubs</span>
		</form>
	</div>
	<div class="scroll-x">
		<table class="tbl stack-sm">
			<thead>
				<tr>
					<?= sort_th($sort, 'name') ?> <?= sort_th($sort, 'members') ?> <?= sort_th($sort, 'advisor') ?>
					<th class="text-end"><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($clubs)): foreach ($clubs as $c): ?>
						<tr>
							<td><a href="<?= e(route('clubs.show', $c)) ?>"><b class="fw-semibold"><?= e($c->name) ?></b></a><br><span class="fs-13 muted"><?= e($c->description) ?></span></td>
							<td><?= e($c->members_count) ?></td>
							<td><?= e($c->advisor?->user->name ?? 'None') ?></td>
							<td class="text-end">
								<?php if (isset($rejected[$c->id]) && $rejected[$c->id]->gt(now()->subDays(\App\Support\CampusSettings::rule('join_retry_days')))): ?>
									<span class="fs-13 muted">Ask again from <?= e($rejected[$c->id]->addDays(\App\Support\CampusSettings::rule('join_retry_days'))->format('j M')) ?></span>
								<?php else: ?>
									<form method="post" action="<?= e(route('clubs.join', $c)) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary" type="submit">Ask to join</button></form>
								<?php endif; ?>
							</td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="4"> <?= empty_state('No other clubs to join right now', 'Start a new club if yours is missing.', ['Start a club', route('clubs.create')], 'club') ?> </td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
