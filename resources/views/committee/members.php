<?php /*
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Committee view of the club's members.
*/ ?>
<?php $pageTitle = 'Members'; ?>
<?php ob_start(); ?>
<?= partial('committee._head', ['title' => 'Members', 'sub' => $members->total().' members, advised by '.($club->advisor?->user->name ?? 'nobody').'. You are '.$mine->position.'.'] + get_defined_vars()) ?>
<?php foreach (['member', 'reason'] as $field): ?>
	<?php if ($errors->has($field)): $message = $errors->first($field); ?>
		<div class="note note-bad">
			<?= icon('alert') ?>
			<span><?= e($message) ?></span>
		</div>
	<?php endif; ?>
<?php endforeach; ?>
<?php if ($pendingCount): ?>
	<div class="note note-info">
		<?= icon('alert') ?>
		<span><?= e($pendingCount) ?> <?= e(\Illuminate\Support\Str::plural('join request', $pendingCount)) ?> waiting. <a href="<?= e(route('committee.requests')) ?>">Review them</a>.</span>
	</div>
<?php endif; ?>
<section class="flex-main min-w-0 overflow-hidden panel">
	<div class="panel-toolbar">
		<form class="d-contents" method="get">
			<label class="bg-white maxw-280 search">
				<?= icon('search') ?>
				<input type="search" name="q" value="<?= e(request('q')) ?>" placeholder="Find a member" aria-label="Find a member">
			</label>
			<select class="w-auto inp" name="position" onchange="this.form.submit()" aria-label="Position">
				<option value="">All positions</option>
				<option value="committee" <?= (request('position') === 'committee') ? 'selected' : '' ?>>Committee</option>
				<option value="member" <?= (request('position') === 'member') ? 'selected' : '' ?>>Member</option>
			</select>
			<?= sort_select($sort) ?>
		</form>
	</div>
	<div class="scroll-x">
		<table class="minw-720 tbl">
			<thead>
				<tr>
					<?= sort_th($sort, 'name') ?>
					<th>Student ID</th>
					<th>Programme</th>
					<?= sort_th($sort, 'position') ?> <?= sort_th($sort, 'joined') ?> <?= sort_th($sort, 'merit') ?>
					<?php if ($canRemove): ?>
						<th><span class="sr-only">Actions</span></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($members as $m): ?>
					<tr>
						<td>
							<span class="person"><?= avatar($m->student->user) ?><b class="fw-semibold"><?= e($m->student->user->name) ?></b></span>
							<?php if ($m->student->user->status === 'inactive'): ?>
								<span class="badge badge-muted">Graduated</span>
							<?php endif; ?>
						</td>
						<td class="muted"><?= e($m->student->student_no) ?></td>
						<td><?= e($m->student->programme) ?>, Year <?= e($m->student->year_of_study) ?></td>
						<td>
							<?php if ($m->position === 'member'): ?>
								Member
							<?php else: ?>
								<span class="badge badge-info"><?= e(ucfirst($m->position)) ?></span>
							<?php endif; ?>
						</td>
						<td><?= e($m->joined_at?->format('M Y')) ?></td>
						<td><?= e($m->merit) ?></td>
						<?php if ($canRemove): ?>
							<td class="text-end">
								<?php if ($m->position === 'member'): ?>
									<form method="post" action="<?= e(route('committee.remove', $m)) ?>" onsubmit="var r = prompt(<?= js_value('Why remove '.$m->student->user->name.' from the club? They will see this reason.') ?>); if (! r) return false; this.reason.value = r;">
										<?= csrf_field() ?>
										<input type="hidden" name="reason">
										<button class="btn btn-sm" type="submit">Remove</button>
									</form>
								<?php endif; ?>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<div class="panel-foot">
		<span class="muted">Position changes are made in Positions and handover, and logged.</span>
		<?= e($members->links('partials.pager')) ?>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
