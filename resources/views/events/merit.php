<?php /*
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    A student's merit record.
*/ ?>
<?php $pageTitle = 'Merit record'; ?>
<?php ob_start(); ?>
<?php
    $byCat = $records->groupBy(fn ($r) => $r->attendance->registration->event->category)->map->sum('points')->sortDesc();
    $catTotal = max(1, $byCat->sum());
?>
<div class="page-head">
	<div>
		<h1>Merit record</h1>
		<p>Points are added only when the club scans your ticket at an event.</p>
	</div>
	<div class="page-actions"><button class="btn" type="button" onclick="window.print()"><?= icon('download') ?>Print record</button></div>
</div>
<div class="stats">
	<div class="stat stat-main">
		<span class="stat-label">Total merit</span>
		<b class="stat-value"><?= e($total) ?> <?= e(\Illuminate\Support\Str::plural('point', $total)) ?></b>
		<span>This semester: <?= e($semester) ?>. From <?= e($records->count()) ?> <?= e(\Illuminate\Support\Str::plural('event', $records->count())) ?>.</span>
	</div>
	<?php foreach ($byCat as $cat => $points): ?>
		<div class="<?= e('stat cat-'.$cat) ?>"> <span class="stat-label cat-ink"><?= e(ucfirst($cat)) ?></span> <b class="stat-value"><?= e($points) ?> <?= e(\Illuminate\Support\Str::plural('point', $points)) ?></b> <span class="meter cat-meter" role="img" aria-label="<?= e(round($points / $catTotal * 100)) ?>% of your merit"><span style="width: <?= e(round($points / $catTotal * 100)) ?>%"></span></span> </div>
	<?php endforeach; ?>
	<?php if ($bonus): ?>
		<div class="stat">
			<span class="stat-label">Committee bonus</span>
			<b class="stat-value"><?= e($bonus) ?></b>
			<span>For committee members at their own club's events</span>
		</div>
	<?php endif; ?>
</div>
<section class="panel overflow-hidden">
	<div class="panel-head">
		<h2>Events attended</h2>
	</div>
	<form method="get" class="list-tools">
		<?= keep_query(['sort']) ?>
		<?= filter_pills('category', ['' => 'All'] + $categories, $category, 'Category') ?>
		<?= sort_select($sort) ?>
		<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
	</form>
	<div class="scroll-x">
		<table class="tbl stack-sm">
			<thead>
				<tr>
					<?= sort_th($sort, 'event') ?> <?= sort_th($sort, 'club') ?> <?= sort_th($sort, 'date') ?>
					<th>Role</th>
					<?= sort_th($sort, 'points', 'text-end') ?>
				</tr>
			</thead>
			<tbody>
				<?php if (count($shown)): foreach ($shown as $r): ?>
						<?php $e = $r->attendance->registration->event; ?>
						<tr>
							<td><b class="cell-title"><?= e($e->title) ?></b><br><span class="<?= e('cat-ink cat-'.$e->category) ?>"><?= e(ucfirst($e->category)) ?></span></td>
							<td><?= e($e->club->name) ?></td>
							<td><?= e($r->awarded_at->format('j M Y')) ?></td>
							<td><?= e($r->points > $e->merit_points ? 'Committee' : 'Participant') ?></td>
							<td class="text-end cell-title">+<?= e($r->points) ?></td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="5">
							<?= $category ? empty_state('No '.$category.' events yet', 'Try another category.', ['Show all', query_url(['category' => null])], 'award') : empty_state('No merit yet', 'Attend an event and get your ticket scanned to earn merit.', ['Find an event', route('events.index')], 'award') ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
			<?php if (count($shown)): ?>
				<tfoot>
					<tr>
						<td class="cell-title" colspan="4"><?= e($category ? 'Total, '.$category : 'Total') ?></td>
						<td class="text-end cell-title"><?= e($shown->sum('points')) ?></td>
					</tr>
				</tfoot>
			<?php endif; ?>
		</table>
	</div>
</section>
<section class="note note-info">
	<?= icon('event', 20) ?>
	<span class="note-text">
		<b>Want more merit?</b>
		<span>Register for an event and show your ticket at the door.</span>
	</span>
	<a class="btn btn-sm note-act" href="<?= e(route('events.index')) ?>">Browse events</a>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
