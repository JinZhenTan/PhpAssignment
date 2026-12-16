<?php /*
    Calendar (shared feature).
    Author: Tan Jin Zhen (Member B)
    List of calendar entries, used by the list view and the day panel.
*/ ?>
<ul class="agenda">
	<?php foreach ($list as $e): ?>
		<li>
			<span class="when"><?= e($e['allDay'] ? 'All day' : $e['start']->format('H:i').($e['end'] ? ' to '.$e['end']->format('H:i') : '')) ?></span>
			<span class="what" style="--c: <?= e($e['color']) ?>">
				<span class="d-flex gap-8 items-center flex-wrap">
					<?php if ($e['href']): ?>
						<a href="<?= e($e['href']) ?>"><b><?= e($e['title']) ?></b></a>
					<?php else: ?>
						<b><?= e($e['title']) ?></b>
					<?php endif; ?>
					<?php if ($e['status']): ?>
						<span class="badge badge-<?= e($statusTone[$e['status']] ?? 'muted') ?>"><?= e(str_replace('_', ' ', ucfirst($e['status']))) ?></span>
					<?php endif; ?>
				</span>
				<small><?= e(\App\Support\CalendarFeed::KINDS[$e['kind']][0]) ?>. <?= e($e['sub']) ?></small>
			</span>
		</li>
	<?php endforeach; ?>
</ul>
