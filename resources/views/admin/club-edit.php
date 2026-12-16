<?php /*
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Student Affairs edits a club: advisor, status and details.
*/ ?>
<?php $pageTitle = $club->name; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs(['Clubs' => route('admin.clubs.index'), $club->name => '#']) ?>
		<h1><?= e($club->name) ?></h1>
		<p>Changes are logged with your name.</p>
	</div>
</div>
<div class="row">
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>Club details</h2>
		</div>
		<div class="panel-body">
			<form class="d-flex flex-column gap-14" method="post" action="<?= e(route('admin.clubs.update', $club)) ?>" enctype="multipart/form-data">
				<?= csrf_field() ?>
				<?= method_field('put') ?>
				<label class="fld">
					<span>Name</span>
					<input class="inp" name="name" value="<?= e(old('name', $club->name)) ?>" required>
				</label>
				<label class="fld">
					<span>Description</span>
					<textarea class="inp" name="description" rows="3"><?= e(old('description', $club->description)) ?></textarea>
				</label>
				<div class="grid2">
					<label class="fld">
						<span>Advisor</span>
						<select class="inp" name="advisor_id">
							<?php foreach ($advisors as $a): ?>
								<option value="<?= e($a->user_id) ?>" <?= ($club->advisor_id === $a->user_id) ? 'selected' : '' ?>><?= e($a->user->name) ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="fld">
						<span>Status</span>
						<select class="inp" name="status">
							<option value="approved">Active</option>
							<option value="inactive" <?= ($club->status === 'inactive') ? 'selected' : '' ?>>Closed</option>
						</select>
					</label>
				</div>
				<?= image_field('Club logo or photo', $club->imageUrl()) ?>
				<button class="self-end btn btn-primary" type="submit">Save club</button>
			</form>
		</div>
	</section>
	<section class="flex-300 min-w-0 maxw-400 overflow-hidden panel">
		<div class="panel-head">
			<h2>President</h2>
		</div>
		<div class="panel-body">
			<span>
				Current: <b class="fw-semibold"><?= e($president?->student->user->name ?? 'None') ?></b> <?php if ($president && $president->student->user->status !== 'active'): ?> <span class="badge badge-warn">Graduated</span><?php endif; ?>
			</span>
			<form class="d-flex flex-column gap-14" method="post" action="<?= e(route('admin.clubs.appoint', $club)) ?>">
				<?= csrf_field() ?>
				<label class="fld">
					<span>Appoint a new president</span>
					<select class="inp" name="membership_id">
						<?php foreach ($members as $m): ?>
							<option value="<?= e($m->id) ?>"><?= e($m->student->user->name) ?> (<?= e($m->position) ?>)</option>
						<?php endforeach; ?>
					</select>
					<small>Use this only when the president left without handing over.</small>
				</label>
				<button class="self-end btn" type="submit">Appoint president</button>
			</form>
		</div>
	</section>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
