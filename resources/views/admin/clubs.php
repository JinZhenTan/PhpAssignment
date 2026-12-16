<?php /*
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Student Affairs list of all clubs.
*/ ?>
<?php $pageTitle = 'Clubs'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Clubs</h1>
		<p>Change a club's name or advisor on its request, appoint a president if nobody handed over, or close it.</p>
	</div>
</div>
<section class="flex-main min-w-0 overflow-hidden panel">
	<form method="get" class="list-tools" role="search">
		<?= keep_query(['q', 'sort']) ?>
		<?= filter_pills('status', ['' => 'All', 'approved' => 'Active', 'inactive' => 'Closed'], $status, 'Club status') ?>
		<label class="search filter-search">
			<?= icon('search') ?>
			<input type="search" name="q" value="<?= e($search) ?>" placeholder="Find a club" aria-label="Find a club" maxlength="60">
		</label>
		<?= sort_select($sort) ?>
		<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
	</form>
	<div class="scroll-x">
		<table class="minw-760 tbl">
			<thead>
				<tr>
					<?= sort_th($sort, 'name') ?> <?= sort_th($sort, 'president') ?> <?= sort_th($sort, 'advisor') ?> <?= sort_th($sort, 'members') ?> <?= sort_th($sort, 'status') ?>
					<th><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($clubs as $c): ?>
					<?php $p = $presidents[$c->id] ?? null; $needs = $c->status === 'approved' && (! $p || $p->student->user->status !== 'active');
?>
					<tr>
						<td><b class="fw-semibold"><?= e($c->name) ?></b><br><span class="fs-13 muted">Since <?= e($c->created_at->format('M Y')) ?></span></td>
						<td><?= e($p?->student->user->name ?? 'None') ?></td>
						<td><?= e($c->advisor?->user->name ?? 'None') ?></td>
						<td><?= e($c->members_count) ?></td>
						<td>
							<?php if ($needs): ?>
								<span class="badge badge-warn">Needs president</span>
							<?php else: ?>
								<?= status_badge($c->status === 'approved' ? 'active' : 'inactive') ?>
							<?php endif; ?>
						</td>
						<td class="text-end"><a class="btn btn-sm <?= e($needs ? 'btn-primary' : '') ?>" href="<?= e(route('admin.clubs.edit', $c)) ?>"><?= e($needs ? 'Appoint president' : 'Manage') ?></a></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
