<?php /*
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Committee positions and the president's handover.
*/ ?>
<?php $pageTitle = 'Positions and handover'; ?>
<?php $pageInlineErrors = 'membership_id,position'; ?>
<?php ob_start(); ?>
<?= partial('committee._head', ['title' => 'Positions and handover', 'sub' => 'A club always has exactly one president. Hand over before you graduate.'] + get_defined_vars()) ?>
<div class="row">
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>Committee</h2>
		</div>
		<table class="tbl">
			<thead>
				<tr>
					<th>Position</th>
					<th>Held by</th>
					<th><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach (['president', 'secretary', 'treasurer'] as $pos): ?>
					<?php $holder = $committee->firstWhere('position', $pos);
?>
					<tr>
						<td><b class="fw-semibold"><?= e(ucfirst($pos)) ?></b></td>
						<td>
							<?php if ($holder): ?>
								<?= e($holder->student->user->name) ?>
								<?php if ($holder->id === $mine->id): ?>
									<span class="badge badge-info">You</span>
								<?php endif; ?>
							<?php else: ?>
								<span class="muted">Vacant</span>
							<?php endif; ?>
						</td>
						<td class="text-end">
							<?php if ($isPresident && $pos !== 'president'): ?>
								<div class="d-flex gap-6 justify-end flex-wrap">
									<form class="d-flex gap-6" method="post" action="<?= e(route('committee.position', '__ID__')) ?>" onsubmit="this.action = this.action.replace('__ID__', this.who.value)">
										<?= csrf_field() ?>
										<input type="hidden" name="position" value="<?= e($pos) ?>">
										<select class="w-200 h-28 inp" name="who" aria-label="New <?= e($pos) ?>">
											<?php foreach ($members->where('position', '!=', 'president') as $m): ?>
												<option value="<?= e($m->id) ?>" <?= ($holder?->id === $m->id) ? 'selected' : '' ?>><?= e($m->student->user->name) ?></option>
											<?php endforeach; ?>
										</select>
										<button class="btn btn-sm" type="submit"><?= e($holder ? 'Change' : 'Appoint') ?></button>
									</form>
									<?php if ($holder): ?>
										<form method="post" action="<?= e(route('committee.position', $holder)) ?>" onsubmit="return confirm(<?= js_value('End '.$holder->student->user->name.' as '.$pos.'? They stay a member and the post becomes vacant.') ?>)">
											<?= csrf_field() ?>
											<input type="hidden" name="position" value="member">
											<button class="btn btn-sm btn-danger" type="submit" aria-label="Vacate the <?= e($pos) ?> post">Vacate</button>
										</form>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ($errors->has('position')): $message = $errors->first('position'); ?>
			<p class="p-8-16 m-0 err" role="alert"><?= e($message) ?></p>
		<?php endif; ?>
		<div class="panel-foot"><span class="muted">The previous holder becomes an ordinary member. Changes are logged.</span></div>
	</section>
	<?php if ($isPresident): ?>
		<section class="flex-320 min-w-0 maxw-420 overflow-hidden panel">
			<div class="panel-head">
				<h2>Hand over the presidency</h2>
			</div>
			<form method="post" action="<?= e(route('committee.handover')) ?>" class="panel-body" onsubmit="return confirm('Hand over the presidency? You become an ordinary member.')">
				<?= csrf_field() ?>
				<label class="fld">
					<span>New president</span>
					<select class="inp <?php if ($errors->has('membership_id')): $message = $errors->first('membership_id'); ?> is-invalid <?php endif; ?>" name="membership_id">
						<?php foreach ($members->filter(fn ($m) => $m->student->user->status === 'active') as $m): ?>
							<option value="<?= e($m->id) ?>"><?= e($m->student->user->name) ?><?= e($m->position !== 'member' ? ' ('.$m->position.')' : '') ?></option>
						<?php endforeach; ?>
					</select>
					<?php if ($errors->has('membership_id')): $message = $errors->first('membership_id'); ?>
						<span class="err"><?= e($message) ?></span>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Reason</span>
					<select class="inp" name="reason">
						<option>Graduating</option>
						<option>Stepping down</option>
						<option>Other</option>
					</select>
				</label>
				<span class="fs-13 muted">You become an ordinary member. The advisor, <?= e($club->advisor?->user->name ?? 'none') ?>, can see the change.</span>
				<button class="self-end btn btn-primary" type="submit">Hand over presidency</button>
			</form>
		</section>
	<?php endif; ?>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
