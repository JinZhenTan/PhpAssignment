<?php /*
    Module 3: Facility Management and Fault Reporting
    Author: Tan Jin Zhen (Member B)
    Anyone reports a fault in a facility, or says "Me too" on one already reported.
*/ ?>
<?php $pageTitle = 'Report a fault'; ?>
<?php $pageInlineErrors = 'description,facility_id,image'; ?>
<?php ob_start(); ?>
<?php $prio = old('priority', 'medium'); ?>
<div class="page-head">
	<div>
		<h1>Report a fault</h1>
		<p>Tell Facilities Management about anything broken, dirty or unsafe in a room or court.</p>
	</div>
</div>
<div class="row">
	<form method="post" action="<?= e(route('faults.store')) ?>" class="flex-main min-w-0 panel form-card" enctype="multipart/form-data" novalidate>
		<?= csrf_field() ?>
		<label class="fld">
			<span>Facility</span>
			<select class="inp <?php if ($errors->has('facility_id')): ?> is-invalid <?php endif; ?>" name="facility_id">
				<?php foreach ($facilities as $venue => $list): ?>
					<optgroup label="<?= e($venue) ?>">
						<?php foreach ($list as $f): ?>
							<option value="<?= e($f->id) ?>" <?= (old('facility_id', $preselect) == $f->id) ? 'selected' : '' ?>><?= e($f->name) ?></option>
						<?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
			</select>
			<?php if ($errors->has('facility_id')): ?>
				<span class="err">
					<?= icon('alert', 16) ?>
					<?= e($errors->first('facility_id')) ?>
				</span>
			<?php endif; ?>
		</label>
		<?php $me = auth()->id(); ?>
		<?php if ($open->isNotEmpty()): ?>
			<div class="dup-box" data-dup-box>
				<p class="m-0"><b>Already reported here</b><br><span class="fs-13 muted">If it is the same problem, press Me too instead of sending a new report. You will hear when it is fixed.</span></p>
				<ul class="dup-list">
					<?php foreach ($open as $o): ?>
						<li data-facility="<?= e($o->facility_id) ?>">
							<?= image_view($o->imageUrl(), 'Photo of the problem at '.$o->facility->name, 'img-view img-thumb') ?> <span class="flex-1 min-w-0"> <b class="fw-semibold"><?= e($o->facility->name) ?></b> <?= status_badge($o->status) ?> <br><span><?= e(\Illuminate\Support\Str::limit($o->description, 90)) ?></span> <br><span class="fs-13 muted">Reported <?= e($o->created_at->format('j M')) ?>, <?= e($o->supporters_count + 1) ?> <?= e($o->supporters_count ? 'people have' : 'person has') ?> this problem</span> </span> <?php if ($o->reported_by === $me): ?> <span class="fs-13 muted">Your report</span> <?php elseif (in_array($o->id, $supported, true)): ?> <span class="dup-done"><?= icon('check', 14) ?>Me too</span> <?php else: ?> <button class="btn btn-sm" type="submit" form="<?= e('support-'.$o->id) ?>">Me too</button> <?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<label class="fld">
			<span>What is wrong</span>
			<textarea class="inp <?php if ($errors->has('description')): ?> is-invalid <?php endif; ?>" name="description" rows="5" maxlength="1000" placeholder="Two lights above the right court are flickering."><?= e(old('description')) ?></textarea>
			<?php if ($errors->has('description')): ?>
				<span class="err">
					<?= icon('alert', 16) ?>
					<?= e($errors->first('description')) ?>
				</span>
			<?php else: ?>
				<small>Say where it is and what you saw.</small>
			<?php endif; ?>
		</label>
		<fieldset class="choice-set">
			<legend>How urgent</legend>
			<div class="choice-grid">
				<?php foreach (['low' => ['Low', 'Cosmetic'], 'medium' => ['Medium', 'Still usable'], 'high' => ['High', 'Unsafe or unusable']] as $value => [$label, $hint]): ?>
					<label class="choice">
						<input type="radio" name="priority" value="<?= e($value) ?>" <?= $prio === $value ? 'checked' : '' ?>>
						<span><b><?= e($label) ?></b><span class="muted"><?= e($hint) ?></span></span>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<?= image_field('Photo of the problem (optional)', null, 'A clear photo helps Facilities find and fix it faster. JPG, PNG or WebP, up to 4 MB.') ?>
		<div class="form-actions">
			<button class="btn btn-primary" type="submit">Send report</button>
			<a class="btn" href="<?= e(route('facilities.map')) ?>">Cancel</a>
		</div>
	</form>
	<?php foreach ($open as $o): ?>
		<?php if ($o->reported_by !== $me && ! in_array($o->id, $supported, true)): ?>
			<form id="<?= e('support-'.$o->id) ?>" method="post" action="<?= e(route('faults.support', $o)) ?>" hidden><?= csrf_field() ?></form>
		<?php endif; ?>
	<?php endforeach; ?>
	<aside class="flex-300 min-w-0 maxw-420 d-flex flex-column gap-16">
		<section class="panel">
			<div class="panel-head">
				<h2>What happens next</h2>
			</div>
			<ol class="steps">
				<li><b>Facilities Management sees it at once</b><span>If it is unsafe, they close the facility until it is fixed.</span></li>
				<li><b>Someone starts the repair</b><span>Your report changes to In progress.</span></li>
				<li><b>You get a notification</b><span>When the fault is marked fixed, with what was done.</span></li>
			</ol>
		</section>
		<section class="panel overflow-hidden">
			<div class="panel-head">
				<h2>Your reports</h2>
			</div>
			<div class="list-tools"> <?= filter_pills('status', ['' => 'All', 'open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Fixed'], $status, 'Report status') ?> </div>
			<?php if (count($mine)): foreach ($mine as $r): ?>
					<div class="report-row">
						<span class="d-flex justify-between gap-8 items-center">
							<b class="cell-title"><?= e($r->facility->name) ?></b>
							<?= status_badge($r->status) ?>
						</span>
						<span class="d-flex gap-8 items-start">
							<?= image_view($r->imageUrl(), 'Your photo of '.$r->facility->name, 'img-view img-thumb') ?>
							<span><?= e(\Illuminate\Support\Str::limit($r->description, 60)) ?></span>
						</span>
						<span class="muted"><?= e($r->reported_by === $me ? 'Reported' : 'You said Me too, reported') ?> <?= e($r->created_at->format('j M')) ?>, <?= e($r->priority) ?> urgency<?= e($r->supporters_count ? ', '.($r->supporters_count + 1).' people' : '') ?></span>
						<?php if ($r->status === 'resolved' && ($r->repair_note || $r->repair_image_path)): ?>
							<span class="repair-done">
								<?php if ($r->repair_image_path): ?>
									<?= image_view($r->repairImageUrl(), 'After the repair at '.$r->facility->name, 'img-view img-thumb') ?>
								<?php endif; ?>
								<span>
									<b class="fw-semibold">Fixed <?= e($r->resolved_at?->format('j M')) ?></b><?php if ($r->repair_note): ?><br><?= e($r->repair_note) ?><?php endif; ?>
								</span>
							</span>
						<?php endif; ?>
					</div>
			<?php endforeach; else: ?>
				<?= empty_state($status ? 'No reports with this status.' : 'You have not reported anything.') ?>
			<?php endif; ?>
		</section>
	</aside>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
