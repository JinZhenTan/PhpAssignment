<?php /*
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Committee approves or rejects join requests.
*/ ?>
<?php $pageTitle = 'Join requests'; ?>
<?php ob_start(); ?>
<?= partial('committee._head', ['title' => 'Join requests', 'sub' => 'The president or secretary decides. Approved students become members straight away.'] + get_defined_vars()) ?>
<section class="flex-main min-w-0 overflow-hidden panel">
	<div class="list-tools"> <?= filter_pills('sort', ['' => 'Oldest first', 'date-desc' => 'Newest first'], request('sort'), 'Order') ?> </div>
	<div class="scroll-x">
		<table class="minw-640 tbl">
			<thead>
				<tr>
					<th>Student</th>
					<th>Programme</th>
					<th>Requested</th>
					<th><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($requests)): foreach ($requests as $r): ?>
						<tr>
							<td><span class="person"><?= avatar($r->student->user) ?><span><b class="fw-semibold"><?= e($r->student->user->name) ?></b><br><span class="fs-13 muted num"><?= e($r->student->student_no) ?></span></span></span></td>
							<td><?= e($r->student->programme) ?>, Year <?= e($r->student->year_of_study) ?></td>
							<td><?= e($r->created_at->format('j M')) ?></td>
							<td class="text-end">
								<?php if ($canDecide): ?>
									<form class="d-flex gap-6 justify-end" method="post" action="<?= e(route('committee.decide', $r)) ?>">
										<?= csrf_field() ?>
										<button class="btn btn-sm" name="decision" value="reject" type="submit">Reject</button>
										<button class="btn btn-sm btn-primary" name="decision" value="approve" type="submit">Approve</button>
									</form>
								<?php else: ?>
									<span class="fs-13 muted">President or secretary decides</span>
								<?php endif; ?>
							</td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="4">
							<?= empty_state('No join requests waiting', 'Students who ask to join your club appear here.', null, 'users') ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<div class="panel-foot"><span class="muted">Rejected students can ask again after <?= e($retry) ?> days.</span></div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
