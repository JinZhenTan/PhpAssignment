<?php /*
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Student self-registration.
*/ ?>
<?php $pageTitle = 'Create a student account'; ?>
<?php ob_start(); ?>
<h1>Create a student account</h1>
<form class="d-flex flex-column gap-14" method="post" action="<?= e(url('/register')) ?>" novalidate>
	<?= csrf_field() ?>
	<label class="fld">
		<span>Full name</span>
		<input class="inp <?php if ($errors->has('name')): $message = $errors->first('name'); ?> is-invalid <?php endif; ?>" name="name" value="<?= e(old('name')) ?>" placeholder="As on your student card" required>
		<?php if ($errors->has('name')): $message = $errors->first('name'); ?>
			<span class="err"><?= e($message) ?></span>
		<?php endif; ?>
	</label>
	<div class="grid-2 grid2">
		<label class="fld">
			<span>Student ID</span>
			<input class="inp <?php if ($errors->has('student_no')): $message = $errors->first('student_no'); ?> is-invalid <?php endif; ?>" name="student_no" value="<?= e(old('student_no')) ?>" placeholder="25WMR01234" required>
			<?php if ($errors->has('student_no')): $message = $errors->first('student_no'); ?>
				<span class="err"><?= e($message) ?></span>
			<?php endif; ?>
		</label>
		<label class="fld">
			<span>Year</span>
			<select class="inp" name="year_of_study">
				<?php foreach ([1, 2, 3, 4] as $y): ?>
					<option value="<?= e($y) ?>" <?= (old('year_of_study') == $y) ? 'selected' : '' ?>>Year <?= e($y) ?></option>
				<?php endforeach; ?>
			</select>
		</label>
	</div>
	<label class="fld">
		<span>Student email</span>
		<input class="inp <?php if ($errors->has('email')): $message = $errors->first('email'); ?> is-invalid <?php endif; ?>" type="email" name="email" value="<?= e(old('email')) ?>" placeholder="name@student.tarc.edu.my" required>
		<?php if ($errors->has('email')): $message = $errors->first('email'); ?>
			<span class="err"><?= e($message) ?></span>
		<?php else: ?>
			<small>Only TAR UMT student emails are accepted.</small>
		<?php endif; ?>
	</label>
	<label class="fld">
		<span>Programme</span>
		<select class="inp" name="programme">
			<?php foreach ($programmes as $code => $label): ?>
				<option value="<?= e($code) ?>" <?= (old('programme') === $code) ? 'selected' : '' ?>><?= e($label) ?></option>
			<?php endforeach; ?>
		</select>
	</label>
	<label class="fld">
		<span>Password</span>
		<input class="inp <?php if ($errors->has('password')): $message = $errors->first('password'); ?> is-invalid <?php endif; ?>" type="password" name="password" placeholder="At least 8 characters, letters and numbers" autocomplete="new-password" required>
		<?php if ($errors->has('password')): $message = $errors->first('password'); ?>
			<span class="err"><?= e($message) ?></span>
		<?php endif; ?>
	</label>
	<label class="fld">
		<span>Confirm password</span>
		<input class="inp" type="password" name="password_confirmation" autocomplete="new-password" required>
	</label>
	<button class="h-36 justify-center btn btn-primary" type="submit">Create account</button>
</form>
<span class="fs-13 muted">Already registered? <a href="<?= e(route('login')) ?>">Sign in</a></span>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.auth'); ?>
