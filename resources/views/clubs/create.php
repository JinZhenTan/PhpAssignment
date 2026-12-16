<?php /*
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    A student applies to found a new club.
*/ ?>
<?php $pageTitle = 'Start a new club'; ?>
<?php $pageInlineErrors = 'image,name,description,members'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs(['My clubs' => route('clubs.mine'), 'Start a new club' => '#']) ?>
		<h1>Start a new club</h1>
		<p>Student Affairs reviews every application. If approved, you become the first president.</p>
	</div>
</div>
<ol class="d-flex gap-24 flex-wrap m-0 ps-20 text-muted">
	<li><b class="text-dark fw-semibold">Fill in the application</b></li>
	<li>Student Affairs review</li>
	<li>Club opens, you are president</li>
</ol>
<form method="post" action="<?= e(route('clubs.store')) ?>" enctype="multipart/form-data" novalidate>
	<?= csrf_field() ?>
	<section class="flex-main min-w-0 maxw-760 overflow-hidden panel">
		<div class="panel-head">
			<h2>Application</h2>
		</div>
		<div class="panel-body">
			<label class="fld">
				<span>Club name</span>
				<input class="inp <?php if ($errors->has('name')): $message = $errors->first('name'); ?> is-invalid <?php endif; ?>" name="name" value="<?= e(old('name')) ?>" maxlength="100" required>
				<?php if ($errors->has('name')): $message = $errors->first('name'); ?>
					<span class="err"><?= e($message) ?></span>
				<?php endif; ?>
			</label>
			<label class="fld">
				<span>What the club will do</span>
				<textarea class="inp <?php if ($errors->has('description')): $message = $errors->first('description'); ?> is-invalid <?php endif; ?>" name="description" rows="3" maxlength="1000" required><?= e(old('description')) ?></textarea>
				<?php if ($errors->has('description')): $message = $errors->first('description'); ?>
					<span class="err"><?= e($message) ?></span>
				<?php endif; ?>
			</label>
			<label class="maxw-360 fld">
				<span>Proposed advisor</span>
				<select class="inp" name="advisor_id">
					<?php foreach ($advisors as $a): ?>
						<option value="<?= e($a->user_id) ?>" <?= (old('advisor_id') == $a->user_id) ? 'selected' : '' ?>><?= e($a->user->name) ?>, <?= e($a->department) ?></option>
					<?php endforeach; ?>
				</select>
				<small>Must be a TAR UMT Penang staff member who has agreed to advise.</small>
			</label>
			<label class="fld">
				<span>Founding members</span>
				<textarea class="inp <?php if ($errors->has('members')): $message = $errors->first('members'); ?> is-invalid <?php endif; ?>" name="members" rows="3" placeholder="25WMR02655, 25WMR03011, ..." required><?= e(old('members')) ?></textarea>
				<?php if ($errors->has('members')): $message = $errors->first('members'); ?>
					<span class="err"><?= e($message) ?></span>
				<?php else: ?>
					<small>Student IDs of the other founders, separated by commas. At least <?= e($min) ?> students, including you.</small>
				<?php endif; ?>
			</label>
			<?= image_field('Club logo or photo (optional)', null, 'Shown on the club page and club lists. JPG, PNG or WebP, up to 4 MB.') ?>
			<div class="d-flex gap-8 justify-end">
				<a class="btn" href="<?= e(route('clubs.mine')) ?>">Cancel</a>
				<button class="btn btn-primary" type="submit">Submit to Student Affairs</button>
			</div>
		</div>
	</section>
</form>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
