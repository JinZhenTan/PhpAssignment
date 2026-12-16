<?php /*
    Module 5: Event Proposal and Approval
    Author: Tang Jun Ping (Member C)
    Committee proposes or edits an event, which also requests the venue.
*/ ?>
<?php $pageTitle = $event->exists ? 'Edit proposal' : 'New event proposal'; ?>
<?php $pageInlineErrors = 'budget,date,description,end_time,facility_id,image,merit_points,quota,start_time,title'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs(['Event proposals' => route('proposals.index'), ($event->exists ? 'Edit' : 'New') => '#']) ?>
		<h1><?= e($event->exists ? $event->title : 'New event proposal') ?></h1>
		<?php if ($club->name): ?>
			<p><?= e($club->name) ?></p>
		<?php endif; ?>
	</div>
</div>
<?php
        $err = fn ($k) => $errors->has($k) ? ' is-invalid' : '';
        $date = old('date', request('date', $event->start_datetime?->toDateString()));
        $st = old('start_time', request('start_time', $event->start_datetime?->format('H:i')));
        $et = old('end_time', request('end_time', $event->end_datetime?->format('H:i')));
        $fac = old('facility_id', request('check_facility', $event->venueBooking?->facility_id));
?>
<form method="post" action="<?= e($event->exists ? route('proposals.update', $event) : route('proposals.store')) ?>" class="row" enctype="multipart/form-data" novalidate>
	<?= csrf_field() ?>
	<?php if ($event->exists): ?>
		<?= method_field('put') ?>
	<?php endif; ?>
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>Event</h2>
		</div>
		<div class="panel-body">
			<label class="fld">
				<span>Title</span>
				<input class="inp<?= e($err('title')) ?>" name="title" value="<?= e(old('title', $event->title)) ?>" maxlength="150">
				<?php if ($errors->has('title')): $message = $errors->first('title'); ?>
					<span class="err"><?= e($message) ?></span>
				<?php endif; ?>
			</label>
			<label class="fld">
				<span>Description</span>
				<textarea class="inp<?= e($err('description')) ?>" name="description" rows="3"><?= e(old('description', $event->description)) ?></textarea>
				<?php if ($errors->has('description')): $message = $errors->first('description'); ?>
					<span class="err"><?= e($message) ?></span>
				<?php endif; ?>
			</label>
			<?= image_field('Poster (optional)', $event->imageUrl(), 'Shown on the event card and event page. JPG, PNG or WebP, up to 4 MB.') ?>
			<div class="grid2">
				<label class="fld">
					<span>Category</span>
					<select class="inp" name="category">
						<?php foreach (['sports', 'academic', 'cultural', 'community'] as $c): ?>
							<option value="<?= e($c) ?>" <?= (old('category', $event->category) === $c) ? 'selected' : '' ?>><?= e(ucfirst($c)) ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="fld">
					<span>Date</span>
					<input class="inp<?= e($err('date')) ?>" type="date" name="date" value="<?= e($date) ?>" min="<?= e(today()->toDateString()) ?>">
					<?php if ($errors->has('date')): $message = $errors->first('date'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Starts</span>
					<input class="inp<?= e($err('start_time')) ?>" type="time" name="start_time" value="<?= e($st) ?>">
					<?php if ($errors->has('start_time')): $message = $errors->first('start_time'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Ends</span>
					<input class="inp<?= e($err('end_time')) ?>" type="time" name="end_time" value="<?= e($et) ?>">
					<?php if ($errors->has('end_time')): $message = $errors->first('end_time'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Places (quota)</span>
					<input class="inp<?= e($err('quota')) ?>" type="number" name="quota" min="1" value="<?= e(old('quota', $event->quota)) ?>">
					<?php if ($errors->has('quota')): $message = $errors->first('quota'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Budget (RM)</span>
					<input class="inp<?= e($err('budget')) ?>" type="number" name="budget" min="0" step="0.01" value="<?= e(old('budget', $event->budget)) ?>">
					<?php if ($errors->has('budget')): $message = $errors->first('budget'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Merit for attending</span>
					<input class="inp<?= e($err('merit_points')) ?>" type="number" name="merit_points" min="0" max="10" value="<?= e(old('merit_points', $event->merit_points)) ?>">
					<?php if ($errors->has('merit_points')): $message = $errors->first('merit_points'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php endif; ?>
					<small>Committee members get a bonus of <?= e(\App\Support\CampusSettings::rule('committee_bonus')) ?>.</small>
				</label>
			</div>
		</div>
	</section>
	<section class="flex-320 min-w-0 maxw-420 overflow-hidden panel">
		<div class="panel-head">
			<h2>Venue</h2>
		</div>
		<div class="panel-body">
			<label class="fld">
				<span>Venue</span>
				<select class="inp<?= e($err('facility_id')) ?>" name="facility_id">
					<?php foreach ($venues as $v): ?>
						<option value="<?= e($v->id) ?>" <?= ($fac == $v->id) ? 'selected' : '' ?>><?= e($v->name) ?>, venue <?= e($v->location) ?></option>
					<?php endforeach; ?>
				</select>
				<?php if ($errors->has('facility_id')): $message = $errors->first('facility_id'); ?>
					<span class="err"><?= e($message) ?></span>
				<?php else: ?>
					<small>Facilities Management approves every club venue.</small>
				<?php endif; ?>
			</label>
			<button class="btn" type="submit" formmethod="get" formaction="<?= e($event->exists ? route('proposals.edit', $event) : route('proposals.create')) ?>" formnovalidate name="check_facility" value="" onclick="this.value = this.form.facility_id.value">Check availability</button>
			<?php if ($availability): ?>
				<div class="note note-<?= e($availability['available'] ? 'ok' : 'warn') ?>">
					<?= icon('alert') ?>
					<span>
						<?php if ($availability['available']): ?>
							The venue is free at that time.
						<?php elseif (! empty($availability['maintenance'])): ?>
							The venue is closed for maintenance from <?= e(\Carbon\Carbon::parse($availability['maintenance'][0]['start'])->format('j M H:i')) ?> to <?= e(\Carbon\Carbon::parse($availability['maintenance'][0]['end'])->format('j M H:i')) ?>: <?= e($availability['maintenance'][0]['reason']) ?>. Pick another time or venue.
						<?php elseif ($availability['facilityStatus'] !== 'available'): ?>
							The venue is <?= e(str_replace('_', ' ', $availability['facilityStatus'])) ?>.
						<?php else: ?>
							<?= e(count($availability['clashes'])) ?> <?= e(count($availability['clashes']) === 1 ? 'booking overlaps' : 'bookings overlap') ?>: <?= e(collect($availability['clashes'])->map(fn ($c) => $c['facility'].' '.substr($c['start'], 11, 5).' ('.$c['bookingType'].')')->join(', ')) ?>. Student bookings are moved by Facilities if approved.
						<?php endif; ?>
					</span>
				</div>
			<?php endif; ?>
			<div class="d-flex gap-8 justify-end flex-wrap mt-auto">
				<button class="btn" type="submit" name="action" value="draft">Save draft</button>
				<button class="btn btn-primary" type="submit" name="action" value="submit">Submit for approval</button>
			</div>
		</div>
	</section>
</form>
<?php if ($event->exists && $event->status === 'draft'): ?>
	<form method="post" action="<?= e(route('proposals.destroy', $event)) ?>" onsubmit="return confirm('Delete this draft?')"><?= csrf_field() ?> <?= method_field('delete') ?><button class="btn btn-danger btn-sm" type="submit">Delete draft</button></form>
<?php endif; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
