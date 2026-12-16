<?php /*
    Module 3: Facility Management and Fault Reporting
    Author: Tan Jin Zhen (Member B)
    Official Penang campus map with the numbered venues.
*/ ?>
<?php $pageTitle = 'Campus map'; ?>
<?php ob_start(); ?>
<?php
    $here = $facilities->get((string) $selected, collect());
    $bookableHere = $here->filter(fn ($f) => $f->status === 'available' && $f->bookable_by !== 'club')->count();
?>
<div class="page-head">
	<div>
		<h1>Campus map</h1>
		<p>The 14 numbered venues of the Penang Branch campus. Pick one to see what you can book there.</p>
	</div>
	<div class="page-actions"><a class="btn" href="<?= e(route('bookings.mine')) ?>"><?= icon('cal') ?>My bookings</a></div>
</div>
<div class="panel filter-bar"> <?= filter_pills('type', ['' => 'All spaces'] + $types, $type, 'Kind of space') ?> </div>
<div class="map-layout">
	<section class="panel map-card">
		<div class="map-frame">
			<img src="<?= e(asset('images/campus-map.png')) ?>" alt="Map of TAR UMT Penang Branch with 14 numbered venues">
			<?php foreach ($venues as $num => $v): ?>
				<?php $has = $facilities->has((string) $num); $on = (string) $selected === (string) $num; ?>
				<a class="<?= e(css_class(['map-pin' => true, 'is-bookable' => $has, 'is-on' => $on])) ?>" href="<?= e(query_url(['venue' => $num])) ?>" title="<?= e($v['name']) ?>" aria-label="Venue <?= e($num) ?>, <?= e($v['name']) ?><?= e($has ? ', has bookable spaces' : '') ?>" <?php if ($on): ?> aria-current="true" <?php endif; ?> style="left: <?= e($v['left']) ?>%; top: <?= e($v['top']) ?>%"><?= e($num) ?></a>
			<?php endforeach; ?>
		</div>
		<div class="map-key">
			<span><span class="map-key-dot is-bookable"></span><?= e($type ? 'Has '.strtolower($types[$type]).' spaces' : 'Has spaces you can book') ?></span>
			<span><span class="map-key-dot"></span><?= e($type ? 'None of this kind' : 'Not booked through Campus Hub') ?></span>
		</div>
	</section>
	<aside class="map-side">
		<section class="panel venue-card">
			<div class="venue-head">
				<span class="venue-num"><?= e($selected) ?></span>
				<div>
					<h2><?= e($venues[$selected]['name'] ?? 'Venue '.$selected) ?></h2>
					<span class="muted"><?= e($bookableHere ? $bookableHere.' '.\Illuminate\Support\Str::plural('space', $bookableHere).' you can book' : 'Nothing to book here') ?></span>
				</div>
			</div>
			<?php if (count($here)): foreach ($here as $f): ?>
					<div class="space-row">
						<?= image_view($f->imageUrl(), 'Photo of '.$f->name, 'img-view img-thumb') ?>
						<span class="flex-1 min-w-0">
							<b class="cell-title"><?= e($f->name) ?></b><br>
							<span class="muted">
								<?= e($f->typeLabel()) ?>, <?= e(substr($f->open_time, 0, 5)) ?> to <?= e(substr($f->close_time, 0, 5)) ?><?php if ($f->parent): ?>, inside <?= e($f->parent->name) ?><?php endif; ?>
							</span>
						</span>
						<?php if ($f->status !== 'available'): ?>
							<?= status_badge($f->status) ?>
						<?php elseif ($f->bookable_by === 'club'): ?>
							<span class="badge badge-muted">Clubs only</span>
						<?php else: ?>
							<a class="btn btn-sm btn-primary" href="<?= e(route('facilities.slot', $f)) ?>">Check times</a>
						<?php endif; ?>
					</div>
			<?php endforeach; else: ?>
				<?= empty_state('No bookable spaces here. Offices, classrooms and the canteen are not booked through Campus Hub.') ?>
			<?php endif; ?>
			<a class="venue-fault" href="<?= e(route('faults.create')) ?>"><?= icon('alert', 16) ?>Report a fault here</a>
		</section>
		<section class="panel overflow-hidden">
			<div class="panel-head">
				<h2>Venues with bookable spaces</h2>
			</div>
			<nav class="venue-list" aria-label="Venues with bookable spaces">
				<?php foreach ($facilities->sortKeys(SORT_NUMERIC) as $num => $list): ?>
					<?php $open = $list->filter(fn ($f) => $f->status === 'available' && $f->bookable_by !== 'club')->count(); ?>
					<a href="<?= e(query_url(['venue' => $num])) ?>" <?php if ((string) $selected === (string) $num): ?> aria-current="true" <?php endif; ?>> <span class="venue-num venue-num-sm"><?= e($num) ?></span> <span class="flex-1 cell-title"><?= e($venues[$num]['name'] ?? 'Venue '.$num) ?></span> <span class="<?= e($open ? 'text-ok' : 'muted') ?>"><?= e($open ? $open.' to book' : 'Clubs only') ?></span> </a>
				<?php endforeach; ?>
			</nav>
		</section>
	</aside>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
