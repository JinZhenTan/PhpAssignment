<?php /*
    Shared layout (all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    The links of one side-menu section.
*/ ?>
<?php foreach ($items as $item): ?>
	<?php if ($item['href']): ?>
		<a href="<?= e($item['href']) ?>" <?php if ($item['active']): ?> aria-current="page" <?php endif; ?>>
			<?= icon($item['icon'], 18) ?> <span class="nav-label"><?= e($item['label']) ?></span>
			<?php if ($item['count']): ?>
				<span class="nav-count" aria-label="<?= e($item['count']) ?> overdue"><?= e($item['count']) ?></span>
			<?php endif; ?>
		</a>
	<?php else: ?>
		<a class="text-faint cursor-default" aria-disabled="true" title="Coming in a later module"><?= icon($item['icon'], 18) ?><?= e($item['label']) ?></a>
	<?php endif; ?>
<?php endforeach; ?>
