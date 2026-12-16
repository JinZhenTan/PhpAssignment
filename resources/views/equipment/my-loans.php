<?php /*
    Module 8: Equipment Loan and Return
    Author: Ng Wei Hong (Member D)
    A student's current and past loans.
*/ ?>
<?php $pageTitle = 'My loans'; ?>
<?php ob_start(); ?>
<?php
    $rules = \App\Support\CampusSettings::class;
    $incidentLimit = $rules::rule('loan_incident_limit');
    $counter = $rules::get('equipment_counter');
?>
<div class="page-head">
	<div>
		<h1>My loans</h1>
		<p>Equipment you have requested or taken from the counter. Show the loan code at the counter to collect.</p>
	</div>
	<div class="page-actions">
		<?= cal_link(['show' => ['loan']]) ?>
		<a class="btn btn-primary" href="<?= e(route('loans.create')) ?>"><?= icon('plus') ?>Borrow equipment</a>
	</div>
</div>
<?php if ($errors->has('loan')): ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($errors->first('loan')) ?></span>
	</div>
<?php endif; ?>
<div class="border-b tabs">
	<a href="<?= e(route('loans.mine')) ?>" <?php if (! $history): ?> aria-current="page" <?php endif; ?>>Current <span class="badge badge-muted"><?= e($currentCount) ?></span></a>
	<a href="<?= e(route('loans.mine', ['tab' => 'history'])) ?>" <?php if ($history): ?> aria-current="page" <?php endif; ?>>History</a>
</div>
<div class="row">
	<div class="flex-main min-w-0 d-flex flex-column gap-16">
		<form method="get" class="panel filter-bar">
			<?= keep_query(['sort']) ?>
			<?php if ($history): ?>
				<?= filter_pills('status', ['' => 'All', 'returned' => 'Returned', 'cancelled' => 'Cancelled'], $status, 'Loan status') ?>
			<?php endif; ?>
			<?= sort_select($sort) ?>
			<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
		</form>
		<?php if (! $history): ?>
			<?php foreach ($loans as $l): ?>
				<?php
    $overdue = $l->status === 'overdue';
    $late = $overdue ? (int) $l->due_at->diffInDays(now()) : 0;
?>
				<section class="<?= e(css_class(['panel loan-card' => true, 'is-bad' => $overdue, 'is-wait' => $l->status === 'requested'])) ?>">
					<div class="loan-head">
						<div class="flex-1 min-w-0">
							<span class="d-flex gap-10 items-center flex-wrap">
								<h2>Loan LN-<?= e($l->id) ?></h2>
								<?php if ($overdue): ?>
									<span class="badge badge-solid-bad"><?= e($late >= 1 ? $late.' '.\Illuminate\Support\Str::plural('day', $late).' overdue' : 'Overdue') ?></span>
								<?php else: ?>
									<?= status_badge($l->status) ?>
								<?php endif; ?>
							</span>
							<span>
								<?= e($overdue ? 'Was due back ' : 'Due back ') ?><?= e($l->due_at->format('D j M')) ?> at <?= e($l->due_at->format('H:i')) ?><?php if ($l->booking): ?>, for <?= e($l->booking->facility->name) ?><?php endif; ?>
							</span>
						</div>
						<span class="loan-where">
							<?= icon('map', 18) ?>
							<?= e($l->status === 'requested' ? 'Collect at the '.$counter : 'Return to the '.$counter) ?>
						</span>
					</div>
					<div class="scroll-x">
						<table class="tbl">
							<thead>
								<tr>
									<th>Item</th>
									<th>Code or quantity</th>
									<th>Status</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($l->lines as $x): ?>
									<tr>
										<td class="cell-title"><?= e($x->equipment->name) ?></td>
										<td><?= e($x->item ? $x->item->item_code : $x->quantity) ?></td>
										<td class="<?= e($overdue ? 'text-bad' : '') ?>"><?= e($l->status === 'requested' ? 'Waiting to collect' : ($overdue ? 'Not returned' : 'With you')) ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<div class="loan-foot">
						<span><?= e($l->status === 'requested' ? 'Collected: not yet.' : 'Collected '.$l->collected_at?->format('D j M, H:i').'.') ?> <?= e($overdue ? 'Each late return counts as an incident.' : '') ?></span>
						<?php if ($l->status === 'requested'): ?>
							<form method="post" action="<?= e(route('loans.cancel', $l)) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit">Cancel request</button></form>
						<?php endif; ?>
					</div>
				</section>
			<?php endforeach; ?>
			<?php if ($loans->isEmpty()): ?>
				<section class="empty-card">
					<?= icon('box', 36) ?>
					<h2>No current loans</h2>
					<p>Requests you make on the Borrow page show here until you return them.</p>
					<a class="btn btn-primary" href="<?= e(route('loans.create')) ?>">Borrow equipment</a>
				</section>
			<?php endif; ?>
		<?php else: ?>
			<section class="panel overflow-hidden">
				<div class="scroll-x">
					<table class="tbl stack-sm">
						<thead>
							<tr>
								<?= sort_th($sort, 'loan') ?>
								<th>Items</th>
								<?= sort_th($sort, 'due') ?> <?= sort_th($sort, 'status') ?>
							</tr>
						</thead>
						<tbody>
							<?php if (count($loans)): foreach ($loans as $l): ?>
									<tr>
										<td>
											<b class="cell-title">LN-<?= e($l->id) ?></b><?php if ($l->booking): ?><br><span class="muted"><?= e($l->booking->facility->name) ?></span><?php endif; ?>
										</td>
										<td><?= e($l->lines->map(fn ($x) => $x->item ? $x->equipment->name.' '.$x->item->item_code : $x->quantity.' x '.$x->equipment->name)->join(', ')) ?></td>
										<td><?= e($l->due_at->format('D j M, H:i')) ?></td>
										<td><?= status_badge($l->status) ?></td>
									</tr>
							<?php endforeach; else: ?>
								<tr>
									<td colspan="4">
										<?= empty_state('No past loans', 'Returned loans are kept here.', null, 'box') ?>
									</td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</section>
		<?php endif; ?>
		<?php if ($loans->hasPages()): ?>
			<div class="d-flex justify-end"><?= e($loans->links('partials.pager')) ?></div>
		<?php endif; ?>
	</div>
	<aside class="flex-260 min-w-0 maxw-340 d-flex flex-column gap-16">
		<section class="<?= e(css_class(['stat' => true, 'stat-warn' => $incidents > 0 && $incidents < $incidentLimit, 'stat-bad' => $incidents >= $incidentLimit])) ?>"> <span class="stat-label">Late or damaged returns</span> <b class="stat-value"><?= e($incidents) ?> of <?= e($incidentLimit) ?></b> <span class="<?= e(css_class(['meter' => true, 'meter-warn' => $incidents > 0 && $incidents < $incidentLimit, 'meter-full' => $incidents >= $incidentLimit])) ?>" role="img" aria-label="<?= e($incidents) ?> of <?= e($incidentLimit) ?> incidents"><span style="width: <?= e(min(100, round($incidents / max(1, $incidentLimit) * 100))) ?>%"></span></span> </section>
		<section class="panel">
			<div class="panel-head">
				<h2>Borrowing</h2>
				<?php if ($block): ?>
					<span class="badge badge-bad">Stopped</span>
				<?php else: ?>
					<span class="badge badge-ok">Allowed</span>
				<?php endif; ?>
			</div>
			<ul class="rule-list">
				<li>Up to <?= e($rules::rule('loan_max_tracked_items')) ?> tagged items at a time</li>
				<li>Return by <?= e($rules::rule('loan_return_time')) ?> the same day, or when your booking ends</li>
				<li><?= e($incidentLimit) ?> late or damaged returns within <?= e($rules::rule('noshow_period_days')) ?> days stop borrowing for <?= e($rules::rule('borrowing_ban_days')) ?> days</li>
			</ul>
		</section>
	</aside>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
