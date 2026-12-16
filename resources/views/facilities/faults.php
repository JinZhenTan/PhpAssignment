<?php /*
    Module 3: Facility Management and Fault Reporting
    Author: Tan Jin Zhen (Member B)
    Fault reports: start the repair, close the facility, mark fixed.
*/ ?>
<?php $pageTitle = 'Fault reports'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Fault reports</h1>
		<p>Closing a facility cancels its future bookings; they do not count as no-shows.</p>
	</div>
	<div class="page-actions"><?= cal_link(['show' => ['fault']]) ?></div>
</div>
<div class="border-b tabs">
	<a href="<?= e(route('faults.index')) ?>" <?php if (! $fixed): ?> aria-current="page" <?php endif; ?>>Open <span class="badge badge-muted"><?= e($openCount) ?></span></a>
	<a href="<?= e(route('faults.index', ['tab' => 'fixed'])) ?>" <?php if ($fixed): ?> aria-current="page" <?php endif; ?>>Fixed</a>
</div>
<section class="flex-main min-w-0 overflow-hidden panel">
	<form method="get" class="list-tools">
		<?= keep_query(['sort']) ?>
		<?= filter_pills('priority', ['' => 'All urgencies', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'], $priority, 'Urgency') ?>
		<?= sort_select($sort) ?>
		<noscript><button class="btn btn-sm" type="submit">Apply</button></noscript>
	</form>
	<div class="scroll-x">
		<table class="minw-860 tbl">
			<thead>
				<tr>
					<?= sort_th($sort, 'facility') ?>
					<th>Problem</th>
					<?= sort_th($sort, 'reported') ?> <?= sort_th($sort, 'status') ?>
					<th>Facility status</th>
					<th><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($faults)): foreach ($faults as $f): ?>
						<tr>
							<td><span class="d-flex gap-10"><span class="<?= e('urg urg-'.$f->priority) ?>" title="<?= e(ucfirst($f->priority)) ?> urgency"><span class="sr-only"><?= e(ucfirst($f->priority)) ?> urgency</span></span><span><b class="fw-semibold"><?= e($f->facility->name) ?></b><br><span class="fs-13 muted">venue <?= e($f->facility->location) ?></span></span></span></td>
							<td class="maxw-280">
								<?php if ($f->image_path): ?>
									<div class="d-flex gap-8 items-start">
										<?= image_view($f->imageUrl(), 'Photo of the problem at '.$f->facility->name, 'img-view img-thumb') ?>
										<span><?= e($f->description) ?></span>
									</div>
								<?php else: ?>
									<?= e($f->description) ?>
								<?php endif; ?>
							</td>
							<td class="num">
								<?= e($f->created_at->format('j M H:i')) ?> <br><span class="fs-13 muted"><?= e($f->reporter->name) ?></span>
								<?php if ($f->supporters_count): ?>
									<br><span class="badge badge-warn" title="Other students who reported the same problem">+<?= e($f->supporters_count) ?> me too</span>
								<?php endif; ?>
							</td>
							<td>
								<?= status_badge($f->status) ?>
								<?php if ($f->assignee): ?>
									<br><span class="fs-13 muted"><?= e($f->assignee->user->name) ?></span>
								<?php endif; ?>
							</td>
							<td><?= status_badge($f->facility->status) ?></td>
							<td class="text-end text-nowrap">
								<?php if (! ($fixed)): ?>
									<span class="row-act">
										<?php if ($f->status === 'open'): ?>
											<form class="d-inline" method="post" action="<?= e(route('faults.start', $f)) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary" type="submit">Start repair</button></form>
										<?php else: ?>
											<?= drawer_button('fix-'.$f->id, 'Mark fixed', 'btn btn-sm btn-primary') ?>
										<?php endif; ?>
										<?php
											$more = [];
											if ($f->status === 'open') {
												$more[] = ['label' => 'Mark fixed', 'icon' => 'check', 'drawer' => 'fix-'.$f->id];
											}
											if ($f->facility->status === 'available') {
												$more[] = ['label' => 'Close facility', 'icon' => 'x', 'bad' => true, 'post' => route('faults.close', $f), 'confirm' => 'Close '.$f->facility->name.' and cancel its future bookings?'];
											}
										?>
										<?php if ($more): ?>
											<?= row_menu($more, 'More actions for '.$f->facility->name) ?>
										<?php endif; ?>
									</span>
									<?= drawer_start('fix-'.$f->id, 'Mark fixed', $f->facility->name) ?>
									<form id="<?= e('fix-form-'.$f->id) ?>" class="d-flex flex-column gap-12" method="post" action="<?= e(route('faults.resolve', $f)) ?>" enctype="multipart/form-data">
										<?= csrf_field() ?>
										<p class="m-0 muted"><?= e(\Illuminate\Support\Str::limit($f->description, 140)) ?></p>
										<label class="fld">
											<span>What was done (optional)</span>
											<textarea class="inp" name="repair_note" rows="3" maxlength="500" placeholder="Replaced two light tubes above court 2."></textarea>
										</label>
										<?= image_field('After photo (optional)', null, 'Shows the reporter the finished repair. JPG, PNG or WebP, up to 4 MB.', 'repair_image') ?>
										<span class="fs-13 muted">The reporter<?= e($f->supporters_count ? ' and '.$f->supporters_count.' '.\Illuminate\Support\Str::plural('student', $f->supporters_count).' who said Me too' : '') ?> will get a notification with this note and photo.</span>
									</form>
									<?= drawer_foot() ?> <button class="btn btn-primary" type="submit" form="<?= e('fix-form-'.$f->id) ?>">Mark fixed</button> <?= drawer_end() ?>
								<?php else: ?>
									<span class="fs-13 muted">Fixed <?= e($f->resolved_at?->format('j M')) ?></span> <?php if ($f->repair_image_path): ?> <?= image_view($f->repairImageUrl(), 'After the repair at '.$f->facility->name, 'img-view img-thumb') ?> <?php endif; ?> <?php if ($f->repair_note): ?> <span class="fix-note fs-13"><?= e($f->repair_note) ?></span> <?php endif; ?>
								<?php endif; ?>
							</td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="6"> <?= empty_state('No '.($fixed ? 'fixed' : 'open').' fault reports', $fixed ? 'Fixed reports are kept here.' : 'New reports from students show up here.', null, 'wrench') ?> </td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<div class="panel-foot">
		<span></span>
		<?= e($faults->links('partials.pager')) ?>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
