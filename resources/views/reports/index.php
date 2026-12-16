<?php /*
    Reports (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Usage figures for a period, each table with a CSV download.
*/ ?>
<?php $pageTitle = 'Reports'; ?>
<?php ob_start(); ?>
<?php
        $titles = ['facilities' => 'Facility use and no-shows', 'events' => 'Events and attendance', 'equipment' => 'Equipment loans', 'faults' => 'Fault reports', 'clubs' => 'Clubs'];
        $empty = ['facilities' => 'No bookings in this period.', 'events' => 'No events in this period.', 'equipment' => 'No loans in this period.', 'faults' => 'No faults reported in this period.', 'clubs' => 'No approved clubs.'];
        $range = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
        $f = $data['facilities'];
?>
<div class="page-head">
	<div>
		<h1>Reports</h1>
		<?php if ($from->format('j M Y').' to '.$to->format('j M Y')): ?>
			<p><?= e($from->format('j M Y').' to '.$to->format('j M Y')) ?></p>
		<?php endif; ?>
	</div>
</div>
<form method="get" class="p-12-16 d-flex gap-12 flex-wrap items-end panel">
	<label class="m-0 fld">
		From
		<input class="inp" type="date" name="from" value="<?= e($range['from']) ?>" required>
	</label>
	<label class="m-0 fld">
		To
		<input class="inp" type="date" name="to" value="<?= e($range['to']) ?>" required>
	</label>
	<button class="btn btn-primary" type="submit">Show</button>
	<span class="fs-13 muted">Quick: <a href="<?= e(route('reports.index', ['from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString()])) ?>">7 days</a>, <a href="<?= e(route('reports.index')) ?>">30 days</a>, <a href="<?= e(route('reports.index', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()])) ?>">this month</a> </span>
</form>
<div class="tiles">
	<div class="panel tile">
		<span class="muted">Student bookings</span>
		<b><?= e($f->sum('Student bookings')) ?></b>
		<small><?= e($f->sum('Checked in')) ?> checked in</small>
	</div>
	<div class="panel tile">
		<span class="muted">No-show rate</span>
		<b><?= e(($f->sum('Checked in') + $f->sum('No-shows')) ? round($f->sum('No-shows') * 100 / ($f->sum('Checked in') + $f->sum('No-shows'))) : 0) ?>%</b>
		<small><?= e($f->sum('No-shows')) ?> no-shows</small>
	</div>
	<div class="panel tile">
		<span class="muted">Equipment requests</span>
		<b><?= e($data['equipment']->sum('Requests')) ?></b>
		<small><?= e($data['equipment']->sum('Damaged') + $data['equipment']->sum('Lost')) ?> damaged or lost</small>
	</div>
	<div class="panel tile">
		<span class="muted">Faults reported</span>
		<b><?= e($data['faults']->sum('Reported')) ?></b>
		<small><?= e($data['faults']->sum('Still open')) ?> still open</small>
	</div>
	<?php if ($admin): ?>
		<div class="panel tile">
			<span class="muted">Events</span>
			<b><?= e($data['events']->count()) ?></b>
			<small><?= e($data['events']->sum('Attended')) ?> attendances</small>
		</div>
	<?php endif; ?>
</div>
<?php foreach ($data as $key => $rows): ?>
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2><?= e($titles[$key]) ?></h2>
			<a href="<?= e(route('reports.index', $range + ['export' => $key])) ?>"><?= icon('download') ?>CSV</a>
		</div>
		<div class="scroll-x">
			<table class="minw-720 tbl">
				<?php if ($rows->isEmpty()): ?>
					<tbody>
						<tr>
							<td>
								<?= empty_state($empty[$key]) ?>
							</td>
						</tr>
					</tbody>
				<?php else: ?>
					<thead>
						<tr>
							<?php foreach (array_keys($rows->first()) as $h): ?>
								<th><?= e($h) ?></th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($rows as $row): ?>
							<tr>
								<?php foreach ($row as $h => $v): ?>
									<td>
										<?php if (str_ends_with($h, '%') && $v !== ''): ?>
											<span class="d-flex items-center gap-8">
												<span class="bar" aria-hidden="true"><span style="width: <?= e(min(100, (int) $v)) ?>%"></span></span>
												<?= e($v) ?>
												%
											</span>
										<?php else: ?>
											<?= e($v) ?>
										<?php endif; ?>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				<?php endif; ?>
			</table>
		</div>
	</section>
<?php endforeach; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
