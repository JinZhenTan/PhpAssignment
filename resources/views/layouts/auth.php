<?php /*
    Shared page layout (all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Layout for the sign-in, register and password pages.
*/ ?>
<!doctype html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<title><?= e($pageTitle ?? '') ?> - Campus Hub</title>
		<?= stylesheets() ?>
	</head>
	<body>
		<div class="auth">
			<div class="auth-brand">
				<span class="w-32 h-32 brand-mark"><?= icon('building', 18) ?></span>
				<span class="fs-18 fw-semibold">Campus Hub</span>
				<span class="fs-14 brand-org">TAR UMT Penang Branch</span>
			</div>
			<section class="panel auth-card">
				<?php if (session('status')): ?>
					<div class="note note-ok" role="status"><?= e(session('status')) ?></div>
				<?php endif; ?>
				<?php if ($errors->has('session')): $message = $errors->first('session'); ?>
					<div class="note note-warn" role="alert"><?= e($message) ?></div>
				<?php endif; ?>
				<?= $pageContent ?? '' ?>
			</section>
			<p class="m-0 fs-13 muted">Clubs, events, facilities and equipment for students and staff.</p>
		</div>
	</body>
</html>
