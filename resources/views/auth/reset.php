<?php /*
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Set a new password from a reset link.
*/ ?>
<?php $pageTitle = 'Set a new password'; ?>
<?php ob_start(); ?>
<h1>Set a new password</h1>
<form class="d-flex flex-column gap-16" method="post" action="<?= e(route('password.update')) ?>" novalidate>
	<?= csrf_field() ?>
	<input type="hidden" name="token" value="<?= e($token) ?>">
	<label class="fld">
		<span>Email</span>
		<input class="inp <?php if ($errors->has('email')): $message = $errors->first('email'); ?> is-invalid <?php endif; ?>" type="email" name="email" value="<?= e(old('email', $email)) ?>" autocomplete="username" required>
		<?php if ($errors->has('email')): $message = $errors->first('email'); ?>
			<span class="err"><?= e($message) ?></span>
		<?php endif; ?>
	</label>
	<label class="fld">
		<span>New password</span>
		<input class="inp <?php if ($errors->has('password')): $message = $errors->first('password'); ?> is-invalid <?php endif; ?>" type="password" name="password" placeholder="At least 8 characters, letters and numbers" autocomplete="new-password" required>
		<?php if ($errors->has('password')): $message = $errors->first('password'); ?>
			<span class="err"><?= e($message) ?></span>
		<?php endif; ?>
	</label>
	<label class="fld">
		<span>Confirm new password</span>
		<input class="inp" type="password" name="password_confirmation" autocomplete="new-password" required>
	</label>
	<button class="h-36 justify-center btn btn-primary" type="submit">Save new password</button>
</form>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.auth'); ?>
