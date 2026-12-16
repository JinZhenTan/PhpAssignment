<?php /*
    Module 5: Event Proposal and Approval
    Author: Tang Jun Ping (Member C)
    Proposals waiting for the advisor or Student Affairs.
*/ ?>
<?php $pageTitle = $admin ? 'Event approvals' : 'Proposals to review'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1><?= e($admin ? 'Event approvals' : 'Proposals to review') ?></h1>
		<?php if ($admin ? 'Usually the club advisor decides. You can decide when the advisor is away.' : 'Proposals from the clubs you advise.'): ?>
			<p><?= e($admin ? 'Usually the club advisor decides. You can decide when the advisor is away.' : 'Proposals from the clubs you advise.') ?></p>
		<?php endif; ?>
	</div>
	<div class="page-actions"><?= cal_link(['show' => ['club', 'event']]) ?></div>
</div>
<section class="flex-main min-w-0 overflow-hidden panel">
	<form method="get" class="list-tools">
		<?= keep_query(['sort']) ?>
		<?= sort_select($sort) ?>
		<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
	</form>
	<div class="scroll-x">
		<table class="minw-720 tbl">
			<thead>
				<tr>
					<?= sort_th($sort, 'title') ?> <?= sort_th($sort, 'club') ?> <?= sort_th($sort, 'date') ?>
					<th>Advisor</th>
					<?= sort_th($sort, 'waiting') ?>
					<th><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($events)): foreach ($events as $e): ?>
						<tr>
							<td><b class="fw-semibold"><?= e($e->title) ?></b><br><span class="fs-13 muted">Quota <?= e($e->quota) ?></span></td>
							<td><?= e($e->club->name) ?></td>
							<td><?= e($e->start_datetime->format('D j M')) ?></td>
							<td><?= e($e->club->advisor?->user->name) ?></td>
							<td><?= e($e->updated_at->diffForHumans(null, true)) ?></td>
							<td class="text-end"><a class="btn btn-sm btn-primary" href="<?= e(route('proposals.review', $e)) ?>">Review</a></td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="6">
							<?= empty_state('No proposals waiting', 'Proposals from the clubs you advise appear here.', null, 'event') ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
