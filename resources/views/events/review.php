<?php /*
    Module 5: Event Proposal and Approval
    Author: Tang Jun Ping (Member C)
    Advisor or Student Affairs approves or rejects one proposal.
*/ ?>
<?php $pageTitle = $event->title; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs([(auth()->user()->role === 'admin' ? 'Event approvals' : 'Proposals to review') => route(auth()->user()->role === 'admin' ? 'admin.events.index' : 'advisor.proposals'), $event->title => '#']) ?>
		<h1><?= e($event->title) ?></h1>
		<?php if ($event->club->name.', submitted '.$event->updated_at->format('j M')): ?>
			<p><?= e($event->club->name.', submitted '.$event->updated_at->format('j M')) ?></p>
		<?php endif; ?>
	</div>
</div>
<div class="row">
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>Proposal</h2>
		</div>
		<div class="panel-body">
			<?= image_view($event->imageUrl(), 'Poster for '.$event->title, 'img-view img-wide') ?>
			<p class="m-0 pre-line"><?= e($event->description) ?></p>
			<dl class="m-0 d-grid grid-label gap-8-16">
				<dt class="muted">Date and time</dt>
				<dd class="m-0"><?= e($event->start_datetime->format('D j M Y, H:i')) ?> to <?= e($event->end_datetime->format('H:i')) ?></dd>
				<dt class="muted">Venue</dt>
				<dd class="m-0"><?= e($venue['facility']['name'] ?? 'Unknown') ?>, <?= e($venue['facility']['venue'] ?? '') ?></dd>
				<dt class="muted">Venue booking</dt>
				<dd class="m-0">
					<?php if ($venue): ?>
						<?= status_badge($venue['bookingStatus']) ?> with Facilities
					<?php else: ?>
						Facilities service unavailable
					<?php endif; ?>
				</dd>
				<dt class="muted">Quota and budget</dt>
				<dd class="m-0"><?= e($event->quota) ?> students, RM <?= e(number_format($event->budget, 2)) ?></dd>
				<dt class="muted">Merit</dt>
				<dd class="m-0"><?= e($event->merit_points) ?>, committee bonus <?= e(\App\Support\CampusSettings::rule('committee_bonus')) ?></dd>
				<dt class="muted">Club record</dt>
				<dd class="m-0"><?= e($history) ?> <?= e(\Illuminate\Support\Str::plural('event', $history)) ?> completed this year</dd>
			</dl>
		</div>
	</section>
	<section class="flex-300 min-w-0 maxw-380 overflow-hidden panel">
		<div class="panel-head">
			<h2>Your decision</h2>
		</div>
		<form method="post" action="<?= e(route('proposals.decide', $event)) ?>" class="panel-body">
			<?= csrf_field() ?>
			<label class="fld">
				<span>Comment to the club</span>
				<textarea class="inp" name="comment" rows="3" placeholder="Required when rejecting"></textarea>
				<?php if ($errors->has('comment')): $message = $errors->first('comment'); ?>
					<span class="err"><?= e($message) ?></span>
				<?php endif; ?>
			</label>
			<div class="d-flex gap-8 justify-end">
				<button class="btn btn-danger" name="decision" value="reject" type="submit">Reject</button>
				<button class="btn btn-primary" name="decision" value="approve" type="submit">Approve event</button>
			</div>
			<span class="fs-13 muted">Students can register once the venue is also approved.</span>
		</form>
	</section>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
