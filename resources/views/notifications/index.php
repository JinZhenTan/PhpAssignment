<?php /*
    Notifications (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Everything that changed for the signed-in user, newest first.
*/ ?>
<?php $pageTitle = 'Notifications'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Notifications</h1>
		<p>Changes to your bookings, events, clubs, loans and bans.</p>
	</div>
	<?php if ($unread): ?>
		<div class="page-actions">
			<form method="post" action="<?= e(route('notifications.read-all')) ?>"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('check') ?>Mark all as read</button></form>
		</div>
	<?php endif; ?>
</div>
<div class="border-b tabs">
	<a href="<?= e(route('notifications.index')) ?>" <?php if (! $unreadOnly): ?> aria-current="page" <?php endif; ?>>All</a>
	<a href="<?= e(route('notifications.index', ['tab' => 'unread'])) ?>" <?php if ($unreadOnly): ?> aria-current="page" <?php endif; ?>>Unread <span class="badge badge-muted"><?= e($unread) ?></span></a>
</div>
<section class="flex-main min-w-0 overflow-hidden panel">
	<div class="list-tools"> <?= filter_pills('sort', ['' => 'Newest first', 'date-asc' => 'Oldest first'], request('sort'), 'Order') ?> </div>
	<ul class="notice-list">
		<?php if (count($list)): foreach ($list as $n): ?>
				<li class="notice <?= e($n->read_at ? '' : 'is-unread') ?>">
					<span class="notice-dot tone-<?= e($n->data['tone'] ?? 'info') ?>" aria-hidden="true"></span>
					<a class="notice-body" href="<?= e(route('notifications.open', $n->id)) ?>">
						<b><?= e($n->data['title'] ?? 'Notice') ?></b>
						<span><?= e($n->data['body'] ?? '') ?></span>
					</a>
					<time class="muted" datetime="<?= e($n->created_at->toIso8601String()) ?>" title="<?= e($n->created_at->format('j M Y H:i')) ?>"><?= e($n->created_at->diffForHumans()) ?></time>
				</li>
		<?php endforeach; else: ?>
			<li>
				<?= empty_state($unreadOnly ? 'No unread notifications.' : 'No notifications yet. Changes to your bookings, events, clubs and loans will appear here.') ?>
			</li>
		<?php endif; ?>
	</ul>
	<div class="panel-foot">
		<span></span>
		<?= e($list->links('partials.pager')) ?>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
