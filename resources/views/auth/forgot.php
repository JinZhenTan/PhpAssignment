<?php /*
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Forgot password: asks for the email to send a reset link to.
*/ ?>
<?php $pageTitle = 'Forgot password'; ?>
<?php ob_start(); ?>
<h1>Forgot password</h1>
<p class="m-0 muted">Enter your TAR UMT email. We send a link to set a new password.</p>
<form class="d-flex flex-column gap-16" method="post" action="<?= e(route('password.email')) ?>" novalidate>
	<?= csrf_field() ?>
	<label class="fld">
		<span>Email</span>
		<input class="inp <?php if ($errors->has('email')): $message = $errors->first('email'); ?> is-invalid <?php endif; ?>" type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus>
		<?php if ($errors->has('email')): $message = $errors->first('email'); ?>
			<span class="err"><?= e($message) ?></span>
		<?php endif; ?>
	</label>
	<button class="h-36 justify-center btn btn-primary" type="submit">Send reset link</button>
</form>
<span class="fs-13 muted"><a href="<?= e(route('login')) ?>">Back to sign in</a></span>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.auth'); ?>
