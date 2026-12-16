<?php /*
    Overview pages (shared by all members).
    Author: Ng Shao Kang (Member A)
    Dashboard for staff and Student Affairs: summary cards with icons, one strip for clubs without a president, and short lists.
*/ ?>
<?php $pageTitle = 'Dashboard'; ?>
<?php ob_start(); ?>
<?php include view_file('home._greeting'); ?>
<?php if (isset($clubApps)): ?>
	<section class="stats" aria-label="Student Affairs summary">
		<a class="stat stat-link" href="<?= e(route('club-applications.index')) ?>">
			<div class="stat-top">
				<span class="ico ico-brand"><?= icon('club') ?></span>
				<span class="stat-label">Club applications</span>
			</div>
			<b class="stat-value"><?= e($clubApps) ?></b>
		</a>
		<a class="stat stat-link" href="<?= e(route('admin.events.index')) ?>">
			<div class="stat-top">
				<span class="ico ico-brand"><?= icon('event') ?></span>
				<span class="stat-label">Event proposals waiting</span>
			</div>
			<b class="stat-value"><?= e($eventApps) ?></b>
		</a>
		<a class="stat stat-link" href="<?= e(route('restrictions.index')) ?>">
			<div class="stat-top">
				<span class="ico ico-warn"><?= icon('alert') ?></span>
				<span class="stat-label">Active bans</span>
			</div>
			<b class="stat-value"><?= e($bans) ?></b>
		</a>
	</section>
	<?php if (count($noPresident)): ?>
		<?= status_strip([[count($noPresident) === 1 ? '1 club has no active president:' : count($noPresident).' clubs have no active president:', collect($noPresident)->join(', ').'.']], 'warn', ['Appoint', route('admin.clubs.index')]) ?>
	<?php endif; ?>
<?php endif; ?>
<?php include view_file('calendar._strip'); ?>
<?php if (isset($today)): ?>
	<section class="stats" aria-label="Today">
		<div class="stat">
			<div class="stat-top">
				<span class="ico ico-brand"><?= icon('cal') ?></span>
				<span class="stat-label">Bookings today</span>
			</div>
			<b class="stat-value"><?= e($today->count()) ?></b>
			<span class="stat-sub"><?= e($today->where('status', 'checked_in')->count()) ?> checked in so far</span>
		</div>
		<div class="stat">
			<div class="stat-top">
				<span class="ico ico-<?= e($today->where('status', 'no_show')->count() ? 'warn' : 'ok') ?>"><?= icon('clock') ?></span>
				<span class="stat-label">No-shows today</span>
			</div>
			<b class="stat-value"><?= e($today->where('status', 'no_show')->count()) ?></b>
		</div>
		<a class="stat stat-link" href="<?= e(route('loans.counter')) ?>">
			<div class="stat-top">
				<span class="ico ico-<?= e($onLoan->where('status', 'overdue')->count() ? 'bad' : '') ?>"><?= icon('box') ?></span>
				<span class="stat-label">Equipment on loan</span>
			</div>
			<b class="stat-value"><?= e($onLoan->count()) ?></b>
			<span class="stat-sub"><?= e($onLoan->where('status', 'overdue')->count()) ?> overdue, <?= e($toCollect) ?> to collect</span>
		</a>
		<a class="stat stat-link" href="<?= e(route('faults.index')) ?>">
			<div class="stat-top">
				<span class="ico ico-<?= e($openFaults ? 'warn' : 'ok') ?>"><?= icon('wrench') ?></span>
				<span class="stat-label">Open fault reports</span>
			</div>
			<b class="stat-value"><?= e($openFaults) ?></b>
			<span class="stat-sub"><?= e($closed) ?> <?= e(Str::plural('facility', $closed)) ?> closed</span>
		</a>
	</section>
	<div class="row">
		<section class="flex-main min-w-0 overflow-hidden panel">
			<div class="panel-head">
				<h2>Venue requests from clubs</h2>
				<a href="<?= e(route('venue-requests.index')) ?>">All requests</a>
			</div>
			<table class="tbl">
				<thead>
					<tr>
						<th>Venue</th>
						<th>Date and time</th>
					</tr>
				</thead>
				<tbody>
					<?php if (count($venues)): foreach ($venues as $v): ?>
							<tr>
								<td><?= e($v->facility->name) ?></td>
								<td class="num"><?= e($v->start_datetime->format('D j M')) ?>, <?= e($v->timeRange()) ?></td>
							</tr>
					<?php endforeach; else: ?>
						<tr>
							<td colspan="2"> <?= empty_state('No venue requests waiting', 'Club event venues appear here for approval.') ?> </td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</section>
		<section class="flex-320 min-w-0 overflow-hidden panel">
			<div class="panel-head">
				<h2>Fault reports</h2>
				<a href="<?= e(route('faults.index')) ?>">View all</a>
			</div>
			<?php if (count($faults)): foreach ($faults as $f): ?>
					<a class="d-flex gap-10 p-10-16 border-b-light text-inherit no-underline" href="<?= e(route('faults.index')) ?>">
						<span class="<?= e('urg urg-'.$f->priority) ?>" title="<?= e(ucfirst($f->priority)) ?> urgency"></span>
						<span class="flex-1 min-w-0"><span class="d-flex justify-between gap-8"><b class="fw-semibold"><?= e($f->facility->name) ?></b><?= status_badge($f->status) ?></span><span class="d-block fs-13 muted"><?= e(\Illuminate\Support\Str::limit($f->description, 60)) ?></span></span>
					</a>
			<?php endforeach; else: ?>
				<?= empty_state('No open faults', 'Reports from students show up here.', null, 'wrench') ?>
			<?php endif; ?>
		</section>
	</div>
<?php endif; ?>
<?php if (isset($advised)): ?>
	<div class="row">
		<section class="flex-320 min-w-0 overflow-hidden panel">
			<div class="panel-head">
				<h2>Clubs I advise</h2>
			</div>
			<table class="tbl">
				<thead>
					<tr>
						<th>Club</th>
						<th>Members</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($advised as $c): ?>
						<tr>
							<td><?= e($c->name) ?></td>
							<td><?= e($c->members) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
		<section class="flex-320 min-w-0 overflow-hidden panel">
			<div class="panel-head">
				<h2>Proposals to review</h2>
				<a href="<?= e(route('advisor.proposals')) ?>">All proposals</a>
			</div>
			<?php if (count($toReview)): foreach ($toReview as $e): ?>
					<a class="d-block p-10-16 border-b-light text-inherit no-underline" href="<?= e(route('proposals.review', $e)) ?>"><b class="fw-semibold"><?= e($e->title) ?></b><br><span class="fs-13 muted"><?= e($e->club->name) ?>, <?= e($e->start_datetime->format('D j M')) ?></span></a>
			<?php endforeach; else: ?>
				<?= empty_state('Nothing to review', 'Proposals from your clubs appear here.', null, 'event') ?>
			<?php endif; ?>
		</section>
	</div>
<?php endif; ?>
<?php if (! isset($today) && ! isset($advised) && ! isset($clubApps)): ?>
	<section class="flex-main min-w-0 overflow-hidden panel"> <?= empty_state('No duties yet', 'You have no club or facility duties. Student Affairs sets these up.') ?> </section>
<?php endif; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
