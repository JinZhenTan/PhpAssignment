<?php /*
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Sign-in page.
*/ ?>
<?php $pageTitle = 'Sign in'; ?>
<?php ob_start(); ?>
<h1>Sign in</h1>
<form class="d-flex flex-column gap-16" method="post" action="<?= e(url('/login')) ?>" novalidate>
	<?= csrf_field() ?>
	<label class="fld">
		<span>Email</span>
		<input class="inp <?php if ($errors->has('email')): $message = $errors->first('email'); ?> is-invalid <?php endif; ?>" type="email" name="email" value="<?= e(old('email')) ?>" placeholder="you@student.tarc.edu.my" autocomplete="username" required autofocus>
		<?php if ($errors->has('email')): $message = $errors->first('email'); ?>
			<span class="err"><?= e($message) ?></span>
		<?php endif; ?>
	</label>
	<label class="fld">
		<span class="d-flex justify-between">Password <a class="fw-normal" href="<?= e(route('password.request')) ?>">Forgot password?</a></span>
		<input class="inp" type="password" name="password" autocomplete="current-password" required>
	</label>
	<label class="d-flex gap-8 items-center">
		<input class="accent-brand" type="checkbox" name="remember" value="1">
		Keep me signed in
	</label>
	<button class="h-36 justify-center btn btn-primary" type="submit">Sign in</button>
</form>
<span class="fs-13 muted">New student? <a href="<?= e(route('register')) ?>">Create an account</a>. Staff accounts are created by Student Affairs.</span>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.auth'); ?>
