<?php /*
    Search results (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Results from the top-bar search, grouped by what they are.
*/ ?>
<?php $pageTitle = $term === '' ? 'Search' : 'Search: '.$term; ?>
<?php ob_start(); ?>
<?php $sub = $term === '' ? 'Type at least 2 characters in the search box at the top.' : ($groups ? 'Results for "'.$term.'".' : null); ?>
<div class="page-head">
	<div>
		<h1>Search</h1>
		<?php if ($sub): ?>
			<p><?= e($sub) ?></p>
		<?php endif; ?>
	</div>
</div>
<?php if ($term !== '' && mb_strlen($term) < 2): ?>
	<section class="flex-main min-w-0 overflow-hidden panel"> <?= empty_state('Type at least 2 characters', 'Search finds facilities, clubs, events and, for staff, people.', null, 'search') ?> </section>
<?php elseif ($term !== '' && ! $groups): ?>
	<section class="flex-main min-w-0 overflow-hidden panel"> <?= empty_state('Nothing matches "'.$term.'"', 'Check the spelling or try a shorter word, such as part of a name.', null, 'search') ?> </section>
<?php endif; ?>
<?php foreach ($groups as $name => $rows): ?>
	<section class="flex-main min-w-0 overflow-hidden mb-16 panel">
		<div class="panel-head">
			<h2><?= e($name) ?></h2>
		</div>
		<ul class="search-list">
			<?php foreach ($rows as $row): ?>
				<li>
					<a href="<?= e($row['url']) ?>"><b><?= e($row['title']) ?></b><span class="muted"><?= e($row['meta']) ?></span></a>
					<?php if ($row['tag']): ?>
						<?= status_badge($row['tag']) ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if (count($rows) === 8): ?>
			<div class="panel-foot"><span class="muted">Showing the first 8. Type more of the name to narrow it down.</span></div>
		<?php endif; ?>
	</section>
<?php endforeach; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
