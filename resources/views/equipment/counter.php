<?php /*
    Module 8: Equipment Loan and Return
    Author: Ng Wei Hong (Member D)
    Loan counter: hand over and take back equipment.
*/ ?>
<?php $pageTitle = 'Loan counter'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Loan counter</h1>
		<?php if (\App\Support\CampusSettings::get('equipment_counter').'. Hand over after checking the loan code; record the condition on return.'): ?>
			<p><?= e(\App\Support\CampusSettings::get('equipment_counter').'. Hand over after checking the loan code; record the condition on return.') ?></p>
		<?php endif; ?>
	</div>
	<div class="page-actions"><?= cal_link(['show' => ['loan'], 'label' => 'Due-back calendar']) ?></div>
</div>
<?php if ($errors->has('loan')): $message = $errors->first('loan'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<?php if ($errors->has('note')): $message = $errors->first('note'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<form class="d-flex gap-8 maxw-520" method="get">
	<input class="inp" name="code" value="<?= e($code) ?>" placeholder="Loan code (LN-12) or student ID" autofocus aria-label="Loan code or student ID">
	<button class="btn btn-primary" type="submit"><?= icon('search') ?>Find</button>
	<?php if ($code !== ''): ?>
		<a class="btn" href="<?= e(route('loans.counter')) ?>">Clear</a>
	<?php endif; ?>
</form>
<?php if ($code === ''): ?>
	<div class="border-b tabs">
		<a href="<?= e(route('loans.counter')) ?>" <?php if ($tab === 'collect'): ?> aria-current="page" <?php endif; ?>>To collect <span class="badge badge-muted"><?= e($counts['requested'] ?? 0) ?></span></a>
		<a href="<?= e(route('loans.counter', ['tab' => 'out'])) ?>" <?php if ($tab === 'out'): ?> aria-current="page" <?php endif; ?>>On loan <span class="badge badge-muted"><?= e($counts['collected'] ?? 0) ?></span></a>
		<a href="<?= e(route('loans.counter', ['tab' => 'overdue'])) ?>" <?php if ($tab === 'overdue'): ?> aria-current="page" <?php endif; ?>>Overdue <span class="badge badge-bad"><?= e($counts['overdue'] ?? 0) ?></span></a>
	</div>
<?php endif; ?>
<section class="flex-main min-w-0 overflow-hidden panel">
	<form method="get" class="list-tools">
		<?= keep_query(['sort']) ?>
		<?= sort_select($sort) ?>
		<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
	</form>
	<div class="scroll-x">
		<table class="minw-860 tbl">
			<thead>
				<tr>
					<?= sort_th($sort, 'student') ?> <?= sort_th($sort, 'loan') ?>
					<th>Items</th>
					<?= sort_th($sort, 'due') ?>
					<th><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($loans)): foreach ($loans as $l): ?>
						<tr>
							<td><b class="fw-semibold"><?= e($l->student->user->name) ?></b><br><span class="fs-13 muted"><?= e($l->student->student_no) ?></span></td>
							<td>LN-<?= e($l->id) ?><br><?= status_badge($l->status) ?></td>
							<td>
								<?php foreach ($l->lines as $x): ?>
									<div class="d-flex gap-8 items-center p-3-0 flex-wrap">
										<span class="minw-190"><?= e($x->item ? $x->equipment->name.' '.$x->item->item_code : $x->quantity.' x '.$x->equipment->name) ?></span>
										<?php if ($x->return_condition): ?>
											<?= status_badge($x->return_condition) ?>
										<?php elseif ($x->item && in_array($l->status, ['collected', 'overdue'])): ?>
											<form class="d-flex gap-4" method="post" action="<?= e(route('loans.receive', $x)) ?>">
												<?= csrf_field() ?>
												<select class="w-110 h-28 inp" name="condition" aria-label="Condition of <?= e($x->item->item_code) ?>">
													<option value="good">Good</option>
													<option value="damaged">Damaged</option>
													<option value="lost">Lost</option>
												</select>
												<input class="w-130 h-28 inp" name="note" placeholder="Notes" aria-label="Notes">
												<button class="btn btn-sm" type="submit">Record return</button>
											</form>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</td>
							<td>
								<?= e($l->due_at->format('D j M H:i')) ?>
								<?php if ($l->status === 'overdue'): ?>
									<br><span class="err"><?= e($l->due_at->diffForHumans(null, true)) ?> late</span>
								<?php endif; ?>
							</td>
							<td class="text-end">
								<?php if ($l->status === 'requested'): ?>
									<form method="post" action="<?= e(route('loans.collect', $l)) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary" type="submit">Hand over</button></form>
								<?php endif; ?>
							</td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="5">
							<?= empty_state($tab === 'overdue' ? 'Nothing overdue' : ($tab === 'out' ? 'Nothing on loan' : 'Nothing to collect'), $tab === 'collect' ? 'Requests from students appear here, ready to hand over.' : 'Loans move here once items are handed over.', null, 'box') ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<div class="panel-foot"><span class="muted">Late, damaged or lost returns count toward a borrowing ban.</span></div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
