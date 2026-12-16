<?php /*
    Error pages (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    One plain page for every error, with a way back, instead of a dead end.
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
			<a class="auth-brand no-underline" href="<?= e(url('/')) ?>">
				<span class="w-32 h-32 brand-mark"><?= icon('building', 18) ?></span>
				<span class="fs-18 fw-semibold">Campus Hub</span>
				<span class="fs-14 brand-org">TAR UMT Penang Branch</span>
			</a>
			<section class="panel auth-card" role="alert">
				<p class="m-0 fs-13 muted">Error <?= e($pageCode ?? '') ?></p>
				<h1 class="m-0 fs-20 fw-semibold"><?= e($pageTitle ?? '') ?></h1>
				<p class="m-0 lh-relaxed"><?= $pageMessage ?? '' ?></p>
				<div class="d-flex gap-8 flex-wrap">
					<a class="btn btn-primary" href="<?= e(url('/')) ?>">Go to overview</a>
					<a class="btn" href="<?= e(url()->previous() !== url()->current() ? url()->previous() : url('/')) ?>">Go back</a>
				</div>
			</section>
		</div>
	</body>
</html>
