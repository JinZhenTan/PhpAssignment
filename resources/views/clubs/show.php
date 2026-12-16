<?php /*
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    A club's own page: what it does, its committee and advisor, announcements for members, and its events.
*/ ?>
<?php $pageTitle = $club->name; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs($me->role === 'student' ? ['My clubs' => route('clubs.mine'), $club->name => '#'] : [$club->name => '#']) ?>
		<h1><?= e($club->name) ?></h1>
		<?php if ($memberCount.' members'.($club->advisor ? ', advised by '.$club->advisor->user->name : '')): ?>
			<p><?= e($memberCount.' members'.($club->advisor ? ', advised by '.$club->advisor->user->name : '')) ?></p>
		<?php endif; ?>
	</div>
	<?php if ($me->role === 'student' && $club->status === 'approved'): ?>
		<div class="page-actions">
			<?php if ($membership?->status === 'approved'): ?>
				<?php if ($membership->position === 'member'): ?>
					<form method="post" action="<?= e(route('clubs.leave', $club)) ?>" onsubmit="return confirm(<?= js_value('Leave '.$club->name.'?') ?>)"><?= csrf_field() ?><button class="btn" type="submit">Leave club</button></form>
				<?php else: ?>
					<a class="btn" href="<?= e(route('committee.members')) ?>">Manage club</a>
				<?php endif; ?>
			<?php elseif ($membership?->status === 'pending'): ?>
				<form method="post" action="<?= e(route('clubs.withdraw', $club)) ?>"><?= csrf_field() ?><button class="btn" type="submit">Withdraw request</button></form>
			<?php elseif ($askAgainOn): ?>
				<span class="muted">You can ask to join again from <?= e($askAgainOn->format('j M')) ?>.</span>
			<?php else: ?>
				<form method="post" action="<?= e(route('clubs.join', $club)) ?>"><?= csrf_field() ?><button class="btn btn-primary" type="submit"><?= icon('plus') ?>Ask to join</button></form>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
<?php if ($errors->has('club')): $message = $errors->first('club'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<?php if ($club->status !== 'approved'): ?>
	<div class="note note-warn">
		<?= icon('alert') ?>
		<span>This club is <?= e($club->status) ?>. It cannot take members or run events.</span>
	</div>
<?php endif; ?>
<?php if ($membership?->status === 'pending'): ?>
	<div class="note note-info">
		<?= icon('alert') ?>
		<span>Your request to join is waiting for the committee.</span>
	</div>
<?php endif; ?>
<div class="row">
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>About</h2>
		</div>
		<div class="panel-body">
			<?= image_view($club->imageUrl(), $club->name.' logo or photo', 'img-view img-wide') ?>
			<p class="m-0 pre-line"><?= e($club->description ?: 'No description yet.') ?></p>
			<dl class="m-0 d-grid grid-label gap-8-16">
				<dt class="muted">Members</dt>
				<dd class="m-0"><?= e($memberCount) ?></dd>
				<dt class="muted">Advisor</dt>
				<dd class="m-0"><?= e($club->advisor?->user->name ?? 'None') ?></dd>
				<dt class="muted">Started</dt>
				<dd class="m-0"><?= e($club->created_at->format('F Y')) ?></dd>
			</dl>
		</div>
	</section>
	<section class="flex-300 min-w-0 maxw-380 overflow-hidden panel">
		<div class="panel-head">
			<h2>Committee</h2>
		</div>
		<ul class="plain-list">
			<?php if (count($committee)): foreach ($committee as $c): ?>
					<li><span class="person"><?= avatar($c->student->user) ?><b class="fw-semibold"><?= e($c->student->user->name) ?></b></span> <span class="muted"><?= e(ucfirst($c->position)) ?></span></li>
			<?php endforeach; else: ?>
				<li class="muted">No committee yet.</li>
			<?php endif; ?>
		</ul>
	</section>
</div>
<section class="panel overflow-hidden" id="announcements">
	<div class="panel-head">
		<h2>Announcements</h2>
		<?php if ($membership?->status === 'approved' && $membership->position !== 'member'): ?>
			<a href="<?= e(route('committee.announcements')) ?>">Write one</a>
		<?php endif; ?>
	</div>
	<?php if ($announcements === null): ?>
		<?= empty_state('For members only', 'Join the club to read its announcements.', null, 'megaphone') ?>
	<?php elseif ($announcements->isEmpty()): ?>
		<?= empty_state('No announcements yet', 'News from the committee appears here.', null, 'megaphone') ?>
	<?php else: ?>
		<ul class="news-list">
			<?php foreach ($announcements as $a): ?>
				<li class="news-item">
					<div class="news-text">
						<b><?= e($a->title) ?></b>
						<span class="muted fs-13 num"><?= e($a->created_at->format('j M Y, H:i')) ?><?= e($a->author ? ', '.$a->author->name : '') ?></span>
						<p class="pre-line"><?= e($a->body) ?></p>
						<?php if ($a->image_path): ?>
							<?= image_view($a->imageUrl(), 'Picture for '.$a->title, 'img-view news-img') ?>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
<section class="flex-main min-w-0 overflow-hidden panel">
	<div class="panel-head">
		<h2>Upcoming events</h2>
	</div>
	<div class="scroll-x">
		<table class="minw-560 tbl">
			<thead>
				<tr>
					<th>Event</th>
					<th>Date</th>
					<th>Venue</th>
					<th>Merit</th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($upcoming)): foreach ($upcoming as $e): ?>
						<tr>
							<td><a href="<?= e(route('events.show', $e)) ?>"><b class="fw-semibold"><?= e($e->title) ?></b></a></td>
							<td><?= e($e->start_datetime->format('D j M, H:i')) ?></td>
							<td><?= e($e->venueBooking?->facility->name) ?></td>
							<td><?= e($e->merit_points) ?></td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="4"> <?= empty_state('No upcoming events', 'Events this club runs appear here once approved.', null, 'event') ?> </td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
<?php if ($past->isNotEmpty()): ?>
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>Recent events</h2>
		</div>
		<div class="scroll-x">
			<table class="minw-480 tbl">
				<thead>
					<tr>
						<th>Event</th>
						<th>Date</th>
						<th>Attended</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($past as $e): ?>
						<tr>
							<td><?= e($e->title) ?></td>
							<td><?= e($e->start_datetime->format('j M Y')) ?></td>
							<td><?= e($e->attended) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>
<?php endif; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
