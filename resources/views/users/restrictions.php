<?php /*
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Bans on students: create, view and lift.
*/ ?>
<?php $pageTitle = 'Bans'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Bans</h1>
		<p>Bans are created automatically by the no-show and loan rules, or by you with a reason.</p>
	</div>
	<div class="page-actions"><?= cal_link(['show' => ['ban'], 'label' => 'Ban end dates']) ?></div>
</div>
<div class="border-b tabs">
	<a href="<?= e(route('restrictions.index')) ?>" <?php if (! $ended): ?> aria-current="page" <?php endif; ?>>Active <span class="h-18 badge badge-muted"><?= e($activeCount) ?></span></a>
	<a href="<?= e(route('restrictions.index', ['tab' => 'ended'])) ?>" <?php if ($ended): ?> aria-current="page" <?php endif; ?>>Ended</a>
</div>
<div class="row">
	<section class="flex-main min-w-0 overflow-hidden panel">
		<form method="get" class="list-tools">
			<?= keep_query(['sort']) ?>
			<?= filter_pills('type', ['' => 'All bans', 'booking_ban' => 'Booking', 'borrowing_ban' => 'Borrowing'], $type, 'Ban type') ?>
			<?= sort_select($sort) ?>
			<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
		</form>
		<div class="scroll-x">
			<table class="minw-560 tbl">
				<thead>
					<tr>
						<?= sort_th($sort, 'student') ?>
						<th>Ban</th>
						<?= sort_th($sort, 'start') ?>
						<th><span class="sr-only">Actions</span></th>
					</tr>
				</thead>
				<tbody>
					<?php if (count($restrictions)): foreach ($restrictions as $r): ?>
							<tr>
								<td><b class="fw-semibold"><?= e($r->user->name) ?></b><br><span class="fs-13 muted"><?= e($r->user->student?->student_no) ?></span></td>
								<td><b class="fw-semibold"><?= e($r->type === 'booking_ban' ? 'Booking ban' : 'Borrowing ban') ?></b><br><span class="fs-13 muted" title="<?= e($r->reason) ?>"><?= e(\Illuminate\Support\Str::limit($r->reason, 60)) ?></span></td>
								<td class="text-nowrap num">
									<?= e($r->start_date->format('j M')) ?> to <?= e($r->end_date?->format('j M') ?? 'resolved') ?> <?php if ($r->status === 'lifted'): ?><br><?= status_badge('lifted') ?><?php endif; ?>
								</td>
								<td class="text-end">
									<?php if (! $ended): ?>
										<?= drawer_button('lift-'.$r->id, 'Lift ban') ?>
										<?= drawer_start('lift-'.$r->id, 'Lift '.($r->type === 'booking_ban' ? 'booking' : 'borrowing').' ban', $r->user->name) ?>
										<dl class="dl">
											<dt>Student</dt>
											<dd><?= e($r->user->name) ?>, <?= e($r->user->student?->student_no) ?></dd>
											<dt>Why it started</dt>
											<dd><?= e($r->reason) ?></dd>
											<dt>Runs</dt>
											<dd class="num"><?= e($r->start_date->format('j M')) ?> to <?= e($r->end_date?->format('j M') ?? 'resolved') ?></dd>
										</dl>
										<form class="d-flex flex-column gap-16" id="lift-form-<?= e($r->id) ?>" method="post" action="<?= e(route('restrictions.lift', $r)) ?>">
											<?= csrf_field() ?>
											<label class="fld">
												<span>Reason to lift</span>
												<textarea class="inp" name="reason" rows="3" required placeholder="Kept in the log and sent to the student"></textarea>
											</label>
										</form>
										<?= drawer_foot() ?>
										<button class="btn" type="button" data-close>Cancel</button>
										<button class="btn btn-primary" type="submit" form="lift-form-<?= e($r->id) ?>">Lift ban</button>
										<?= drawer_end() ?>
									<?php endif; ?>
								</td>
							</tr>
					<?php endforeach; else: ?>
						<tr>
							<td colspan="4">
								<?= empty_state('No '.($ended ? 'ended' : 'active').' bans', 'Bans start automatically after repeated no-shows or late returns, or when you add one.', null, 'alert') ?>
							</td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<div class="panel-foot">
			<span class="muted">Lifting a ban needs a reason and is logged.</span>
			<?= e($restrictions->links('partials.pager')) ?>
		</div>
	</section>
	<section class="flex-300 min-w-0 maxw-380 overflow-hidden panel">
		<div class="panel-head">
			<h2>Add ban</h2>
		</div>
		<form method="post" action="<?= e(route('restrictions.store')) ?>" class="panel-body" novalidate>
			<?= csrf_field() ?>
			<label class="fld">
				<span>Student</span>
				<select class="inp" name="user_id">
					<?php foreach ($students as $s): ?>
						<option value="<?= e($s->id) ?>"><?= e($s->name) ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label class="fld">
				<span>Type</span>
				<select class="inp" name="type">
					<option value="booking_ban">Booking ban</option>
					<option value="borrowing_ban">Borrowing ban</option>
				</select>
			</label>
			<label class="fld">
				<span>Days</span>
				<input class="inp" type="number" name="days" value="7" min="1" max="180">
			</label>
			<label class="fld">
				<span>Reason</span>
				<input class="inp" name="reason" required>
			</label>
			<button class="self-end btn btn-primary" type="submit">Add ban</button>
		</form>
	</section>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
