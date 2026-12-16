<?php /*
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    The signed-in user's profile and password.
*/ ?>
<?php $pageTitle = 'My profile'; ?>
<?php $pageInlineErrors = 'current_password,image,password,phone'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>My profile</h1>
		<p>Name, ID and programme come from the university record. Ask Student Affairs to correct them.</p>
	</div>
</div>
<div class="row">
	<section class="flex-360 maxw-480 min-w-0 panel">
		<div class="panel-head">
			<h2>University record</h2>
		</div>
		<div class="panel-body">
			<div class="d-flex gap-14 items-center">
				<span class="w-64 h-64 fs-22 avatar"><?= e($user->initials()) ?></span>
				<span><b class="fs-17 fw-semibold"><?= e($user->name) ?></b><br> <span class="muted"><?= e(ucfirst($user->role)) ?>, active since <?= e($user->created_at->format('M Y')) ?></span></span>
			</div>
			<dl class="m-0 d-grid grid-label gap-8-16">
				<?php if ($user->student): ?>
					<dt class="muted">Student ID</dt>
					<dd class="m-0"><?= e($user->student->student_no) ?></dd>
					<dt class="muted">Programme</dt>
					<dd class="m-0"><?= e($user->student->programme) ?>, Year <?= e($user->student->year_of_study) ?></dd>
				<?php endif; ?>
				<?php if ($user->staff): ?>
					<dt class="muted">Staff ID</dt>
					<dd class="m-0"><?= e($user->staff->staff_no) ?></dd>
					<dt class="muted">Department</dt>
					<dd class="m-0"><?= e($user->staff->department) ?></dd>
				<?php endif; ?>
				<dt class="muted">Email</dt>
				<dd class="m-0"><?= e($user->email) ?></dd>
				<dt class="muted">Campus</dt>
				<dd class="m-0">Penang Branch</dd>
			</dl>
			<span class="fs-13 muted">Locked. Only Student Affairs can change these.</span>
		</div>
	</section>
	<section class="flex-main-420 min-w-0 panel">
		<div class="panel-head">
			<h2>Your details</h2>
		</div>
		<form method="post" action="<?= e(route('profile.update')) ?>" class="panel-body" enctype="multipart/form-data" novalidate>
			<?= csrf_field() ?>
			<?= method_field('put') ?>
			<?= image_field('Profile photo (optional)', $user->imageUrl(), 'Shown beside your name. JPG, PNG or WebP, up to 4 MB.') ?>
			<label class="maxw-320 fld">
				<span>Phone number</span>
				<input class="inp <?php if ($errors->has('phone')): $message = $errors->first('phone'); ?> is-invalid <?php endif; ?>" name="phone" value="<?= e(old('phone', $user->phone)) ?>">
				<?php if ($errors->has('phone')): $message = $errors->first('phone'); ?>
					<span class="err"><?= e($message) ?></span>
				<?php else: ?>
					<small>Used by the counter if you are late returning equipment.</small>
				<?php endif; ?>
			</label>
			<div class="border-t-light pt-14 d-flex flex-column gap-14">
				<b class="fw-semibold">Change password</b>
				<div class="grid2">
					<label class="fld">
						<span>Current password</span>
						<input class="inp <?php if ($errors->has('current_password')): $message = $errors->first('current_password'); ?> is-invalid <?php endif; ?>" type="password" name="current_password" autocomplete="current-password">
						<?php if ($errors->has('current_password')): $message = $errors->first('current_password'); ?>
							<span class="err"><?= e($message) ?></span>
						<?php endif; ?>
					</label>
					<label class="fld">
						<span>New password</span>
						<input class="inp <?php if ($errors->has('password')): $message = $errors->first('password'); ?> is-invalid <?php endif; ?>" type="password" name="password" placeholder="At least 8 characters" autocomplete="new-password">
						<?php if ($errors->has('password')): $message = $errors->first('password'); ?>
							<span class="err"><?= e($message) ?></span>
						<?php endif; ?>
					</label>
					<label class="fld">
						<span>Confirm new password</span>
						<input class="inp" type="password" name="password_confirmation" autocomplete="new-password">
					</label>
				</div>
			</div>
			<div class="d-flex justify-end"><button class="btn btn-primary" type="submit">Save changes</button></div>
		</form>
	</section>
</div>
<?php if ($user->student): ?>
	<section class="panel">
		<div class="panel-head">
			<h2>At a glance</h2>
		</div>
		<div class="d-grid grid-fit-200">
			<div class="p-14-16"><span class="fs-13 muted">Clubs</span><br> <b class="fw-semibold"><?= e($memberships->map(fn ($m) => $m->club->name.', '.$m->position)->join('; ') ?: 'None') ?></b></div>
			<div class="p-14-16 border-l-light"><span class="fs-13 muted">Merit</span><br> <b class="fw-semibold"><?= e($merit) ?><?= e(is_numeric($merit) ? " points" : "") ?></b></div>
			<div class="p-14-16 border-l-light"><span class="fs-13 muted">Bans</span><br> <b class="fw-semibold"><?= e($bans->map(fn ($b) => str_replace('_', ' ', $b->type).' until '.$b->end_date?->format('j M'))->join(', ') ?: 'None') ?></b></div>
		</div>
	</section>
<?php endif; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
