<?php /*
    Shared page layout (all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Top bar, left menu and content area for signed-in pages.
*/ ?>
<!doctype html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
		<title><?= e($pageTitle ?? 'Overview') ?> - Campus Hub</title>
		<?= stylesheets() ?>
	</head>
	<body>
		<?php $me = auth()->user(); ?>
		<header class="topbar">
			<a class="brand" href="<?= e(route('home')) ?>">
				<span class="brand-mark"><?= icon('building') ?></span>
				<span class="brand-text">
					<span class="brand-name">Campus Hub</span>
					<span class="brand-org">TAR UMT Penang</span>
				</span>
			</a>
			<form class="search" role="search" action="<?= e(route('search')) ?>" method="get">
				<?= icon('search') ?>
				<input type="search" name="q" placeholder="Search facilities, clubs, events" aria-label="Search" maxlength="80" value="<?= e(request()->routeIs('search') ? request('q') : '') ?>">
			</form>
			<div class="top-actions">
				<?php $unreadNotices = $me->unreadNotifications()->count(); ?>
				<a class="icon-btn" href="<?= e(route('notifications.index')) ?>" aria-label="Notifications<?= e($unreadNotices ? ', '.$unreadNotices.' unread' : '') ?>" title="Notifications">
					<?= icon('bell', 18) ?>
					<?php if ($unreadNotices): ?>
						<span class="bell-count"><?= e($unreadNotices > 9 ? '9+' : $unreadNotices) ?></span>
					<?php endif; ?>
				</a>
			</div>
		</header>
		<div class="shell">
			<nav class="sidenav nav" id="main-nav" aria-label="Main">
				<?php $menu = \App\Support\NavMenu::for($me); ?>
				<?php
					// Split the menu into sections at each group heading; every titled section can be folded away.
					$sections = [['title' => null, 'items' => []]];
					foreach ($menu as $item) {
						if (isset($item['group'])) {
							$sections[] = ['title' => $item['group'], 'items' => []];
						} else {
							$sections[array_key_last($sections)]['items'][] = $item;
						}
					}
				?>
				<?php foreach ($sections as $section): ?>
					<?php if ($section['title'] === null): ?>
						<?= partial('layouts._nav_items', ['items' => $section['items']]) ?>
					<?php else: ?>
						<?php
							$hasCurrent = collect($section['items'])->contains('active', true);
							// A long list (many clubs) starts folded unless the current page is in it.
							$startOpen = $hasCurrent || count($section['items']) <= 4;
						?>
						<details class="nav-sec" data-nav="<?= e(\Illuminate\Support\Str::slug($section['title'])) ?>" <?php if ($startOpen): ?> open <?php endif; ?>>
							<summary class="nav-group"><span><?= e($section['title']) ?></span><span class="nav-sec-count"><?= e(count($section['items'])) ?></span><?= icon('chev', 14) ?></summary>
							<?= partial('layouts._nav_items', ['items' => $section['items']]) ?>
						</details>
					<?php endif; ?>
				<?php endforeach; ?>
				<div class="nav-me">
					<a class="me" href="<?= e(Route::has('profile.edit') ? route('profile.edit') : '#') ?>" aria-label="Account: <?= e($me->name) ?>">
						<?php if ($me->image_path): ?>
							<img class="avatar" src="<?= e($me->imageUrl()) ?>" alt="">
						<?php else: ?>
							<span class="avatar"><?= e($me->initials()) ?></span>
						<?php endif; ?>
						<span class="me-text">
							<b><?= e($me->name) ?></b>
							<small><?= e(ucfirst($me->role)) ?></small>
						</span>
					</a>
					<form method="post" action="<?= e(route('logout')) ?>"> <?= csrf_field() ?> <button class="icon-btn" type="submit" aria-label="Sign out" title="Sign out"><?= icon('logout', 18) ?></button> </form>
				</div>
			</nav>
			<div class="main-col">
				<main class="content">
					<?php if (session('status')): ?>
						<div class="note note-ok" role="status">
							<?= icon('check') ?>
							<?= e(session('status')) ?>
						</div>
					<?php endif; ?>
					<?php /* A form lists the fields whose errors it shows beside the field; any other error shows here. */ ?>
					<?php $looseErrors = collect($errors->getMessages())->except(array_map('trim', explode(',', ($pageInlineErrors ?? ''))))->flatten(); ?>
					<?php if ($looseErrors->isNotEmpty()): ?>
						<div class="note note-bad" role="alert">
							<?= icon('alert') ?>
							<?= e($looseErrors->first()) ?>
						</div>
					<?php endif; ?>
					<?= $pageContent ?? '' ?>
				</main>
			</div>
		</div>
		<nav class="bottom-nav" aria-label="Quick links">
			<?php foreach (array_slice(array_values(array_filter($menu, fn ($i) => ! isset($i['group']) && $i['href'])), 0, 4) as $item): ?>
				<a href="<?= e($item['href']) ?>" <?php if ($item['active']): ?> aria-current="page" <?php endif; ?>><?= icon($item['icon'], 20) ?><?= e(ucfirst(preg_replace('/^My /', '', $item['label']))) ?></a>
			<?php endforeach; ?>
			<button type="button" aria-controls="main-nav" aria-expanded="false" onclick="this.setAttribute('aria-expanded', document.body.classList.toggle('nav-open'))"><?= icon('menu', 20) ?>More</button>
		</nav>
		<script src="<?= e(asset('js/app.js')) ?>?v=<?= e(filemtime(public_path('js/app.js'))) ?>"></script>
	</body>
</html>
