<?php /*
    Module 6: Event Registration, Attendance and Merit
    Author: Tang Jun Ping (Member C)
    One event card: a light category header with the date, then time, place, a capacity bar and one action.
    Needs $e (an event with taken and quota counts) and $r (the student's registration or null).
*/ ?>
<?php
    $held = $r && $r->status !== 'cancelled';
    $full = $e->taken >= $e->quota;
    $pct = $e->quota ? min(100, round($e->taken / $e->quota * 100)) : 0;
    $href = $held ? route('events.ticket', $r) : route('events.show', $e);
?>
<article class="<?= e('panel event-card cat-'.$e->category) ?>">
	<?php if ($e->image_path): ?>
		<a class="event-cover" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e($e->imageUrl()) ?>" alt="" loading="lazy"></a>
	<?php endif; ?>
	<div class="event-top">
		<span class="date-tile">
			<small><?= e(strtoupper($e->start_datetime->format('M'))) ?></small>
			<b><?= e($e->start_datetime->format('j')) ?></b>
		</span>
		<span class="event-title">
			<span class="event-cat"><?= e(ucfirst($e->category)) ?></span>
			<h3><a href="<?= e($href) ?>"><?= e($e->title) ?></a></h3>
		</span>
		<?php if ($held): ?>
			<?= status_badge($r->status) ?>
		<?php elseif ($e->status === 'completed'): ?>
			<span class="badge badge-muted">Held</span>
		<?php endif; ?>
	</div>
	<div class="event-body">
		<span><?= e($e->start_datetime->format('D j M, H:i')) ?> to <?= e($e->end_datetime->format('H:i')) ?></span>
		<span class="muted"><?= e($e->venueBooking?->facility->name ?? 'Venue to be confirmed') ?>, <?= e($e->club->name) ?></span>
		<span class="event-places">
			<span><?= e($e->taken) ?> of <?= e($e->quota) ?> places taken<?= e(! empty($e->waiting) ? ', '.$e->waiting.' waiting' : '') ?></span>
			<span class="merit-plus">+<?= e($e->merit_points) ?> merit</span>
		</span>
		<span class="<?= e(css_class(['meter' => true, 'meter-full' => $full])) ?>" role="img" aria-label="<?= e($e->taken) ?> of <?= e($e->quota) ?> places taken"><span style="width: <?= e($pct) ?>%"></span></span>
	</div>
	<div class="event-act">
		<?php if ($held): ?>
			<a class="btn btn-block" href="<?= e($href) ?>"><?= e($r->status === 'waitlisted' ? 'On the waiting list' : 'View ticket') ?></a>
		<?php elseif ($e->status === 'completed'): ?>
			<a class="btn btn-block" href="<?= e($href) ?>">Details</a>
		<?php else: ?>
			<a class="btn btn-primary btn-block" href="<?= e($href) ?>"><?= e($full ? 'Join the waiting list' : 'Register') ?></a>
		<?php endif; ?>
	</div>
</article>
