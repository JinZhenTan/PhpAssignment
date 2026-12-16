<?php /*
    System settings (shared by all members).
    Author: Ng Shao Kang (Member A)
    Student Affairs edits booking, loan and club rules.
*/ ?>
<?php $pageTitle = 'System settings'; ?>
<?php $pageInlineErrors = 'equipment_categories,facility_types'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>System settings</h1>
		<p>Rules apply from the next booking, loan or proposal. Existing records keep their values.</p>
	</div>
</div>
<form method="post" action="<?= e(route('settings.update')) ?>" class="row" novalidate>
	<?= csrf_field() ?>
	<?= method_field('put') ?>
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>Rules</h2>
		</div>
		<div class="panel-body">
			<div class="grid2">
				<?php foreach (\App\Http\Controllers\SettingsController::RULES as $key => [$label, $min, $max, $unit]): ?>
					<label class="fld">
						<span><?= e($label) ?></span>
						<span class="d-flex gap-8 items-center">
							<input class="w-100 inp <?php if ($errors->has('rules.'.$key)): $message = $errors->first('rules.'.$key); ?> is-invalid <?php endif; ?>" type="number" name="rules[<?= e($key) ?>]" min="<?= e($min) ?>" max="<?= e($max) ?>" value="<?= e(old('rules.'.$key, $rules[$key])) ?>">
							<span class="muted"><?= e($unit) ?></span>
						</span>
						<?php if ($errors->has('rules.'.$key)): $message = $errors->first('rules.'.$key); ?>
							<span class="err"><?= e($message) ?></span>
						<?php endif; ?>
					</label>
				<?php endforeach; ?>
				<label class="fld">
					<span>Equipment due back by</span>
					<input class="w-140 inp" type="time" name="loan_return_time" value="<?= e(old('loan_return_time', $rules['loan_return_time'])) ?>">
				</label>
			</div>
		</div>
	</section>
	<div class="flex-340 maxw-460 d-flex flex-column gap-16 min-w-0">
		<section class="flex-fit min-w-0 overflow-hidden panel">
			<div class="panel-head">
				<h2>Lists</h2>
			</div>
			<div class="panel-body">
				<label class="fld">
					<span>Facility types</span>
					<textarea class="inp <?php if ($errors->has('facility_types')): $message = $errors->first('facility_types'); ?> is-invalid <?php endif; ?>" name="facility_types" rows="7"><?= e(old('facility_types', collect($types)->map(fn ($l, $k) => "$k = $l")->join("\n"))) ?></textarea>
					<?php if ($errors->has('facility_types')): $message = $errors->first('facility_types'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php else: ?>
						<small>One per line, key = label. Add a line to add a type.</small>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Equipment categories</span>
					<textarea class="inp <?php if ($errors->has('equipment_categories')): $message = $errors->first('equipment_categories'); ?> is-invalid <?php endif; ?>" name="equipment_categories" rows="6"><?= e(old('equipment_categories', collect($categories)->map(fn ($l, $k) => "$k = $l")->join("\n"))) ?></textarea>
					<?php if ($errors->has('equipment_categories')): $message = $errors->first('equipment_categories'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Equipment counter</span>
					<input class="inp" name="equipment_counter" value="<?= e(old('equipment_counter', $counter)) ?>">
				</label>
				<button class="self-end btn btn-primary" type="submit">Save settings</button>
			</div>
		</section>
		<section class="flex-fit min-w-0 overflow-hidden panel">
			<div class="panel-head">
				<h2>Campus map venues</h2>
			</div>
			<?php foreach ($venues as $n => $v): ?>
				<div class="p-6-16 border-b-light fs-13"><b><?= e($n) ?></b> <?= e($v['name']) ?></div>
			<?php endforeach; ?>
			<div class="panel-foot"><span class="muted">The 14 official venues of the Penang map.</span></div>
		</section>
	</div>
</form>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
