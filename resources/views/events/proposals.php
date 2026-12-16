<?php /*
    Module 5: Event Proposal and Approval
    Author: Tang Jun Ping (Member C)
    A club's event proposals and their status.
*/ ?>
<?php $pageTitle = 'Event proposals'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs([$club->name => route('committee.members'), 'Event proposals' => '#']) ?>
		<h1>Event proposals</h1>
		<p>Submitting a proposal also requests the venue. Students can register once both are approved.</p>
	</div>
	<div class="page-actions">
		<?= cal_link(['show' => ['club', 'event']]) ?>
		<?php if ($canPropose): ?>
			<a class="btn btn-primary" href="<?= e(route('proposals.create')) ?>"><?= icon('plus') ?>New proposal</a>
		<?php endif; ?>
	</div>
</div>
<?php foreach (['event', 'reason'] as $field): ?>
	<?php if ($errors->has($field)): $message = $errors->first($field); ?>
		<div class="note note-bad">
			<?= icon('alert') ?>
			<span><?= e($message) ?></span>
		</div>
	<?php endif; ?>
<?php endforeach; ?>
<?php if (! ($canPropose)): ?>
	<div class="note note-info">
		<?= icon('alert') ?>
		<span>Only the president or secretary proposes events. You can see your club's proposals here.</span>
	</div>
<?php endif; ?>
<section class="flex-main min-w-0 overflow-hidden panel">
	<form method="get" class="list-tools">
		<?= keep_query(['sort']) ?>
		<?= filter_pills('status', ['' => 'All', 'draft' => 'Drafts', 'pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected', 'completed' => 'Held', 'cancelled' => 'Cancelled'], $status, 'Proposal status') ?>
		<?= sort_select($sort) ?>
		<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
	</form>
	<div class="scroll-x">
		<table class="minw-960 tbl">
			<thead>
				<tr>
					<?= sort_th($sort, 'title') ?> <?= sort_th($sort, 'date') ?>
					<th>Venue</th>
					<?= sort_th($sort, 'stage') ?>
					<th>Venue booking</th>
					<th><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($events)): foreach ($events as $e): ?>
						<tr>
							<td>
								<b class="fw-semibold"><?= e($e->title) ?></b><br><span class="fs-13 muted"><?= e($e->status === 'completed' ? 'Held, '.$e->attended.' attended' : 'Quota '.$e->quota) ?></span>
								<?php if ($e->rejection_reason): ?>
									<br><span class="err"><?= e($e->rejection_reason) ?></span>
								<?php endif; ?>
							</td>
							<td class="text-nowrap"><?= e($e->start_datetime->format('D j M')) ?><br><span class="fs-13 muted"><?= e($e->start_datetime->format('H:i')) ?> to <?= e($e->end_datetime->format('H:i')) ?></span></td>
							<td><?= e($e->venueBooking?->facility->name ?? 'Not requested') ?></td>
							<td>
								<?php if ($e->status === 'pending'): ?>
									<span class="badge badge-warn">With advisor</span>
								<?php else: ?>
									<?= status_badge($e->status) ?>
								<?php endif; ?>
							</td>
							<td>
								<?php if ($e->venueBooking): ?>
									<?= status_badge($e->venueBooking->status) ?>
								<?php else: ?>
									<span class="muted">Not requested</span>
								<?php endif; ?>
							</td>
							<td class="text-end text-nowrap">
								<?php
									$canCancel = $canPropose && in_array($e->status, ['pending', 'approved'], true) && $e->start_datetime->isFuture();
									$main = null;
									$more = [];
									if ($e->status === 'draft' && $canPropose) {
										$main = ['Edit', route('proposals.edit', $e)];
									} elseif ($e->status === 'approved') {
										$main = ['Scan tickets', route('attendance.scanner', ['event' => $e->id])];
										$more[] = ['label' => 'Attendees', 'icon' => 'users', 'href' => route('proposals.attendees', $e)];
									} elseif ($e->status === 'completed') {
										$main = ['Attendees', route('proposals.attendees', $e)];
									}
									if ($canCancel) {
										$more[] = ['label' => 'Cancel event', 'icon' => 'x', 'bad' => true, 'drawer' => 'cancel-'.$e->id];
									}
								?>
								<span class="row-act">
									<?php if ($main): ?>
										<a class="btn btn-sm" href="<?= e($main[1]) ?>"><?= e($main[0]) ?></a>
									<?php endif; ?>
									<?php if ($more): ?>
										<?= row_menu($more, 'More actions for '.$e->title) ?>
									<?php endif; ?>
								</span>
								<?php if ($canCancel): ?>
									<?= drawer_start('cancel-'.$e->id, 'Cancel '.$e->title, $e->start_datetime->format('D j M Y, H:i')) ?>
									<p class="m-0">Students with a place are told, every registration is cancelled and the venue is released. This cannot be undone.</p>
									<form class="d-flex flex-column gap-16" id="cancel-form-<?= e($e->id) ?>" method="post" action="<?= e(route('proposals.cancel', $e)) ?>">
										<?= csrf_field() ?>
										<label class="fld">
											<span>Reason</span>
											<textarea class="inp" name="reason" rows="3" required placeholder="Students with a place will see this reason"></textarea>
										</label>
									</form>
									<?= drawer_foot() ?>
									<button class="btn" type="button" data-close>Keep event</button>
									<button class="btn btn-danger" type="submit" form="cancel-form-<?= e($e->id) ?>">Cancel event</button>
									<?= drawer_end() ?>
								<?php endif; ?>
							</td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="6">
							<?= empty_state('No proposals yet', 'Propose an event and it goes to your advisor, then Student Affairs.', $canPropose ? ['New proposal', route('proposals.create')] : null, 'event') ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
