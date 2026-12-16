<?php /*
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Student Affairs reviews applications to found a new club.
*/ ?>
<?php $pageTitle = 'Club applications'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Club applications</h1>
		<p>Approving opens the club, makes the founder president and the founding members members.</p>
	</div>
</div>
<?php if (count($apps) > 1): ?>
	<?= filter_pills('sort', ['' => 'Oldest first', 'date-desc' => 'Newest first'], request('sort'), 'Order') ?>
<?php endif; ?>
<?php if (count($apps)): foreach ($apps as $club): ?>
		<?php $founder = $club->memberships->firstWhere('position', 'president');
?>
		<div class="row">
			<section class="flex-main min-w-0 overflow-hidden panel">
				<div class="panel-head">
					<h2><?= e($club->name) ?></h2>
				</div>
				<div class="panel-body">
					<span class="muted">Application from <?= e($founder?->student->user->name) ?>, <?= e($club->created_at->format('j M')) ?></span>
					<?= image_view($club->imageUrl(), $club->name.' logo or photo', 'img-view img-wide') ?>
					<p class="m-0"><?= e($club->description) ?></p>
					<dl class="m-0 d-grid grid-label gap-8-16">
						<dt class="muted">Proposed advisor</dt>
						<dd class="m-0"><?= e($club->advisor?->user->name ?? 'None') ?></dd>
						<dt class="muted">Founder</dt>
						<dd class="m-0"><?= e($founder?->student->user->name) ?>, <?= e($founder?->student->student_no) ?>, <?= e(isset($bans[$founder?->student_id]) ? 'has an active '.str_replace('_', ' ', $bans[$founder->student_id]) : 'no bans') ?></dd>
						<dt class="muted">Founding members</dt>
						<dd class="m-0"><?= e($club->memberships->count()) ?> students: <?= e($club->memberships->map(fn ($m) => $m->student->user->name)->join(', ')) ?></dd>
					</dl>
				</div>
			</section>
			<section class="flex-300 min-w-0 maxw-380 overflow-hidden panel">
				<div class="panel-head">
					<h2>Decision</h2>
				</div>
				<form method="post" action="<?= e(route('club-applications.decide', $club)) ?>" class="panel-body">
					<?= csrf_field() ?>
					<label class="fld">
						<span>Comment</span>
						<textarea class="inp" name="comment" rows="3" placeholder="Required when rejecting"></textarea>
						<?php if ($errors->has('comment')): $message = $errors->first('comment'); ?>
							<span class="err"><?= e($message) ?></span>
						<?php endif; ?>
					</label>
					<div class="d-flex gap-8 justify-end">
						<button class="btn btn-danger" name="decision" value="reject" type="submit">Reject</button>
						<button class="btn btn-primary" name="decision" value="approve" type="submit">Approve club</button>
					</div>
				</form>
			</section>
		</div>
<?php endforeach; else: ?>
	<section class="flex-main min-w-0 overflow-hidden panel">
		<?= empty_state('No club applications waiting', 'New clubs that students start appear here for your decision.', null, 'club') ?>
	</section>
<?php endif; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
