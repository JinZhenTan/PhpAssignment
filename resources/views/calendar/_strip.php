<?php /*
    Calendar (shared feature).
    Author: Tan Jin Zhen (Member B)
*/ ?>
<?php /* Next seven days at a glance, used on every dashboard. Needs $week (entries grouped by Y-m-d). */ ?>
<section class="flex-fit min-w-0 overflow-hidden panel">
	<div class="panel-head">
		<h2>Your next 7 days</h2>
		<a href="<?= e(route('calendar', ['view' => 'week'])) ?>">Open calendar</a>
	</div>
	<div class="strip">
		<?php for ($day = today(); $day->lte(today()->addDays(6)); $day->addDay()): ?>
			<?php $list = $week->get($day->toDateString(), collect());
?>
			<div>
				<a class="<?= e(css_class(['d', 'today' => $day->isToday()])) ?>" href="<?= e(route('calendar', ['date' => $day->toDateString()])) ?>"><?= e($day->isToday() ? 'Today' : $day->format('D j M')) ?></a>
				<?php if (count($list->take(4))): foreach ($list->take(4) as $e): ?>
						<a <?php if ($e['href']): ?> href="<?= e($e['href']) ?>" <?php endif; ?> class="<?= e(css_class(['chip', 'cancel' => in_array($e['status'], ['cancelled', 'rejected', 'no_show'], true)])) ?>" style="--c: <?= e($e['color']) ?>" title="<?= e($e['title']) ?>: <?= e($e['sub']) ?>">
							<?php if (! ($e['allDay'])): ?>
								<time><?= e($e['start']->format('H:i')) ?></time>
							<?php endif; ?>
							<span><?= e($e['title']) ?></span>
						</a>
				<?php endforeach; else: ?>
					<span class="fs-12 muted">Free</span>
				<?php endif; ?>
				<?php if ($list->count() > 4): ?>
					<a class="more" href="<?= e(route('calendar', ['date' => $day->toDateString()])) ?>"><?= e($list->count() - 4) ?> more</a>
				<?php endif; ?>
			</div>
		<?php endfor; ?>
	</div>
</section>
