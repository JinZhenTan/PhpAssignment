<?php /*
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    The committee's list of who registered, who is waiting and who came, with a CSV download.
*/ ?>
<?php $pageTitle = 'Attendees: '.$event->title; ?>
<?php ob_start(); ?>
<?php $counts = $all->countBy('status'); $came = $all->filter(fn ($r) => $r->attendance)->count();
?>
<div class="page-head">
	<div>
		<?= breadcrumbs(['Event proposals' => route('proposals.index'), 'Attendees' => '#']) ?>
		<h1><?= e($event->title) ?></h1>
		<?php if ($event->start_datetime->format('D j M Y, H:i').' at '.($event->venueBooking?->facility->name ?? 'no venue')): ?>
			<p><?= e($event->start_datetime->format('D j M Y, H:i').' at '.($event->venueBooking?->facility->name ?? 'no venue')) ?></p>
		<?php endif; ?>
	</div>
	<div class="page-actions"><a class="btn" href="<?= e(query_url(['format' => 'csv'])) ?>"><?= icon('download') ?>Download CSV</a></div>
</div>
<div class="tiles">
	<div class="panel tile">
		<span class="muted">Registered</span>
		<b><?= e($counts['registered'] ?? 0) ?> of <?= e($event->quota) ?></b>
	</div>
	<div class="panel tile">
		<span class="muted">Waitlist</span>
		<b><?= e($counts['waitlisted'] ?? 0) ?></b>
	</div>
	<div class="panel tile">
		<span class="muted">Checked in</span>
		<b><?= e($came) ?></b>
	</div>
	<div class="panel tile">
		<span class="muted">Cancelled</span>
		<b><?= e($counts['cancelled'] ?? 0) ?></b>
	</div>
</div>
<section class="flex-main min-w-0 overflow-hidden panel">
	<form method="get" class="list-tools" role="search">
		<?= keep_query(['q', 'sort']) ?>
		<?= filter_pills('show', ['' => 'Everyone', 'registered' => 'Registered', 'waitlisted' => 'Waitlist', 'attended' => 'Checked in', 'absent' => 'Not yet in', 'cancelled' => 'Cancelled'], $show, 'Show') ?>
		<label class="search filter-search">
			<?= icon('search') ?>
			<input type="search" name="q" value="<?= e($search) ?>" placeholder="Name or student ID" aria-label="Find by name or student ID" maxlength="60">
		</label>
		<?= sort_select($sort) ?>
		<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
	</form>
	<div class="scroll-x">
		<table class="minw-680 tbl">
			<thead>
				<tr>
					<?= sort_th($sort, 'name') ?>
					<th>Student ID</th>
					<th>Programme</th>
					<?= sort_th($sort, 'status') ?> <?= sort_th($sort, 'registered') ?> <?= sort_th($sort, 'checked') ?>
				</tr>
			</thead>
			<tbody>
				<?php if (count($list)): foreach ($list as $r): ?>
						<tr>
							<td><b class="fw-semibold"><?= e($r->student->user->name) ?></b></td>
							<td class="muted"><?= e($r->student->student_no) ?></td>
							<td><?= e($r->student->programme) ?></td>
							<td><?= status_badge($r->status) ?></td>
							<td><?= e($r->registered_at?->format('j M H:i')) ?></td>
							<td><?= e($r->attendance?->check_in_time?->format('j M H:i') ?? '') ?></td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="6">
							<?= empty_state('Nobody has registered yet', 'Students register from the events page.', null, 'users') ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
