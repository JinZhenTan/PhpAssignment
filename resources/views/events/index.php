<?php /*
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    Browse upcoming events.
*/ ?>
<?php $pageTitle = 'Events'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Events</h1>
		<p>Approved club events with a confirmed venue.</p>
	</div>
	<div class="page-actions"><?= cal_link(['show' => ['ticket', 'event']]) ?></div>
</div>
<div class="border-b tabs">
	<a href="<?= e(route('events.index')) ?>" <?php if ($tab === 'open'): ?> aria-current="page" <?php endif; ?>>Open for registration</a>
	<a href="<?= e(route('events.index', ['tab' => 'registered'])) ?>" <?php if ($tab === 'registered'): ?> aria-current="page" <?php endif; ?>>Registered <span class="badge badge-muted"><?= e($registeredCount) ?></span></a>
	<a href="<?= e(route('events.index', ['tab' => 'past'])) ?>" <?php if ($tab === 'past'): ?> aria-current="page" <?php endif; ?>>Past</a>
</div>
<form method="get" class="panel filter-bar">
	<?= keep_query(['q', 'category', 'sort', 'places']) ?>
	<label class="search filter-search">
		<?= icon('search') ?>
		<input type="search" name="q" value="<?= e($search) ?>" placeholder="Search events or clubs" aria-label="Search events or clubs" maxlength="100">
	</label>
	<select class="w-auto inp" name="category" aria-label="Category" onchange="this.form.submit()">
		<option value="">All categories</option>
		<?php foreach ($categories as $value => $label): ?>
			<option value="<?= e($value) ?>" <?= ($category === $value) ? 'selected' : '' ?>><?= e($label) ?></option>
		<?php endforeach; ?>
	</select>
	<label class="check-pick">
		<input type="checkbox" name="places" value="open" <?= $open ? 'checked' : '' ?> onchange="this.form.submit()">
		Only with places left
	</label>
	<?= sort_select($sort) ?>
	<button class="btn" type="submit">Search</button>
	<?php if ($search !== '' || $category || $open): ?>
		<a class="btn" href="<?= e(route('events.index', $tab !== 'open' ? ['tab' => $tab] : [])) ?>">Clear</a>
	<?php endif; ?>
</form>
<?php if (count($events)): ?>
	<div class="event-cards">
		<?php foreach ($events as $e): ?>
			<?php $r = $mine[$e->id] ?? null; ?>
			<?php include view_file('events._card'); ?>
		<?php endforeach; ?>
	</div>
<?php else: ?>
	<section class="panel">
		<?= empty_state($search !== '' || $category || $open ? 'No events match these filters.' : 'No events here yet.') ?>
	</section>
<?php endif; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
