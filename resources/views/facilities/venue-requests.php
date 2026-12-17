<?php /*
    Module 4: Facility Booking
    Author: Tan Jin Zhen (Member B)
    Facility staff approve or reject venues requested for events.
*/ ?>
<?php $pageTitle = 'Venue requests'; ?>
<?php $pageInlineErrors = 'booking'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Venue requests</h1>
		<p>Club bookings wait here until you decide. Event details come from the events service.</p>
	</div>
	<div class="page-actions"><?= cal_link(['show' => ['booking'], 'view' => 'week']) ?></div>
</div>
<?php if ($errors->has('booking')): $message = $errors->first('booking'); ?>
	<div class="note note-bad">
		<?= icon('alert') ?>
		<span><?= e($message) ?></span>
	</div>
<?php endif; ?>
<div class="border-b tabs">
	<a href="<?= e(route('venue-requests.index')) ?>" <?php if ($tab === 'pending'): ?> aria-current="page" <?php endif; ?>>Pending <span class="badge badge-muted"><?= e($pendingCount) ?></span></a>
	<a href="<?= e(route('venue-requests.index', ['tab' => 'confirmed'])) ?>" <?php if ($tab === 'confirmed'): ?> aria-current="page" <?php endif; ?>>Approved</a>
	<a href="<?= e(route('venue-requests.index', ['tab' => 'rejected'])) ?>" <?php if ($tab === 'rejected'): ?> aria-current="page" <?php endif; ?>>Rejected</a>
</div>
<section class="flex-main min-w-0 overflow-hidden panel">
	<form method="get" class="list-tools">
		<?= keep_query(['sort']) ?>
		<?= sort_select($sort) ?>
		<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
	</form>
	<div class="scroll-x">
		<table class="minw-880 tbl">
			<thead>
				<tr>
					<th>Event</th>
					<?= sort_th($sort, 'date') ?>
					<th>Event approval</th>
					<th>Clashes</th>
					<th><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($requests)): foreach ($requests as $r): ?>
						<tr>
							<td>
								<?php if ($r->eventInfo): ?>
									<b class="fw-semibold"><?= e($r->eventInfo['title']) ?></b><br><span class="fs-13 muted"><?= e($r->eventInfo['clubName'] ?? '') ?></span>
								<?php else: ?>
									<span class="muted">Event #<?= e($r->event_id) ?> (events service unavailable)</span>
								<?php endif; ?>
							</td>
							<td><?= e($r->facility->name) ?>, venue <?= e($r->facility->location) ?><br><span class="fs-13 muted"><?= e($r->start_datetime->format('D j M')) ?>, <?= e($r->timeRange()) ?></span></td>
							<td>
								<?php if ($r->eventInfo): ?>
									<?= status_badge($r->eventInfo['eventStatus']) ?>
								<?php endif; ?>
							</td>
							<td>
								<?php if ($r->closureList->isNotEmpty()): ?>
									<span class="badge badge-warn">Maintenance</span> <span class="d-block fs-13 muted"><?= e($r->closureList->first()->window()) ?></span>
								<?php endif; ?>
								<?php if ($r->clashList->isEmpty()): ?>
									<?= e($r->closureList->isEmpty() ? 'None' : '') ?>
								<?php else: ?>
									<?= e($r->clashList->count()) ?>: <?= e($r->clashList->map(fn ($c) => $c->facility->name.' '.$c->start_datetime->format('H:i').' ('.$c->booking_type.')')->join(', ')) ?>
								<?php endif; ?>
							</td>
							<td class="text-end">
								<?php if ($r->can('approve')): ?>
									<form class="d-flex gap-6 justify-end" method="post" action="<?= e(route('venue-requests.decide', $r)) ?>">
										<?= csrf_field() ?>
										<button class="btn btn-sm" name="decision" value="reject" type="submit">Reject</button>
										<button class="btn btn-sm btn-primary" name="decision" value="approve" type="submit">Approve</button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="5"> <?= empty_state('No '.($tab === 'confirmed' ? 'approved' : $tab).' venue requests', 'Club event venues appear here for approval.') ?> </td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<div class="panel-foot">
		<span class="muted">Approving cancels clashing student bookings; they do not count as no-shows.</span>
		<?= e($requests->links('partials.pager')) ?>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
