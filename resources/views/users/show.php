<?php /*
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    One user's details, status and roles.
*/ ?>
<?php $pageTitle = $user->name; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs(['Users and roles' => route('users.index'), $user->name => '#']) ?>
		<h1 class="d-flex items-center gap-12">
			<?= image_view($user->imageUrl(), 'Photo of '.$user->name, 'img-view img-thumb img-round') ?>
			<?= e($user->name) ?>
		</h1>
		<p><?= e(ucfirst($user->role)) ?>, <?= e($user->student?->student_no ?? $user->staff?->staff_no) ?>. Every change here is logged with your name.</p>
	</div>
	<div class="page-actions">
		<form method="post" action="<?= e(route('users.reset', $user)) ?>"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('refresh') ?>Send password reset link</button></form>
	</div>
</div>
<?php foreach ($blockers as $b): ?>
	<div class="note note-warn">
		<?= icon('alert') ?>
		<span>Deactivate is blocked: <?= e($b) ?></span>
	</div>
<?php endforeach; ?>
<form method="post" action="<?= e(route('users.update', $user)) ?>" class="row" novalidate>
	<?= csrf_field() ?>
	<?= method_field('put') ?>
	<section class="flex-main min-w-0 overflow-hidden panel">
		<div class="panel-head">
			<h2>University record</h2>
		</div>
		<div class="panel-body">
			<div class="grid2">
				<label class="fld">
					<span>Full name</span>
					<input class="inp" name="name" value="<?= e(old('name', $user->name)) ?>" required>
				</label>
				<label class="fld">
					<span>Email</span>
					<input class="inp" type="email" name="email" value="<?= e(old('email', $user->email)) ?>" required>
				</label>
				<label class="fld">
					<span>Phone</span>
					<input class="inp" name="phone" value="<?= e(old('phone', $user->phone)) ?>">
					<small>The user can also change this.</small>
				</label>
				<?php if ($user->student): ?>
					<label class="fld">
						<span>Student ID</span>
						<input class="inp" name="student_no" value="<?= e(old('student_no', $user->student->student_no)) ?>">
					</label>
					<label class="fld">
						<span>Programme</span>
						<select class="inp" name="programme">
							<?php foreach ($programmes as $code => $label): ?>
								<option value="<?= e($code) ?>" <?= ($user->student->programme === $code) ? 'selected' : '' ?>><?= e($label) ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="fld">
						<span>Year</span>
						<select class="inp" name="year_of_study">
							<?php foreach ([1, 2, 3, 4] as $y): ?>
								<option value="<?= e($y) ?>" <?= ($user->student->year_of_study == $y) ? 'selected' : '' ?>>Year <?= e($y) ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>
				<?php if ($user->staff): ?>
					<label class="fld">
						<span>Staff ID</span>
						<input class="inp" name="staff_no" value="<?= e(old('staff_no', $user->staff->staff_no)) ?>">
					</label>
					<label class="fld">
						<span>Department</span>
						<input class="inp" name="department" value="<?= e(old('department', $user->staff->department)) ?>">
					</label>
					<label class="fld">
						<span>Position</span>
						<input class="inp" name="position" value="<?= e(old('position', $user->staff->position)) ?>">
					</label>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<section class="flex-320 min-w-0 maxw-420 overflow-hidden panel">
		<div class="panel-head">
			<h2>Access</h2>
		</div>
		<div class="panel-body">
			<label class="fld">
				<span>Role</span>
				<select class="inp" name="role">
					<?php foreach (['student', 'staff', 'admin'] as $r): ?>
						<option value="<?= e($r) ?>" <?= ($user->role === $r) ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
					<?php endforeach; ?>
				</select>
				<small>Committee positions are set by the club, not here.</small>
			</label>
			<label class="fld">
				<span>Account status</span>
				<select class="inp" name="status">
					<?php foreach (['active', 'inactive'] as $s): ?>
						<option value="<?= e($s) ?>" <?= ($user->status === $s) ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<dl class="m-0 d-grid grid-label gap-6-14 fs-13">
				<dt class="muted">Signed up</dt>
				<dd class="m-0"><?= e($user->created_at->format('j M Y')) ?></dd>
			</dl>
			<div class="d-flex justify-end"><button class="btn btn-primary" type="submit">Save record</button></div>
		</div>
	</section>
</form>
<?php if ($user->student): ?>
	<div class="row">
		<section class="flex-380 min-w-0 overflow-hidden panel">
			<div class="panel-head">
				<h2>Clubs and positions</h2>
			</div>
			<table class="tbl">
				<thead>
					<tr>
						<th>Club</th>
						<th>Position</th>
						<th>Status</th>
					</tr>
				</thead>
				<tbody>
					<?php if (count($user->student->memberships)): foreach ($user->student->memberships as $m): ?>
							<tr>
								<td><?= e($m->club->name) ?></td>
								<td><?= e(ucfirst($m->position)) ?></td>
								<td><?= status_badge($m->status) ?></td>
							</tr>
					<?php endforeach; else: ?>
						<tr>
							<td colspan="3">
								<?= empty_state('Not in any club', '', null, 'club') ?>
							</td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</section>
		<section class="flex-300 min-w-0 overflow-hidden panel">
			<div class="panel-head">
				<h2>Record</h2>
			</div>
			<div class="panel-body">
				<dl class="m-0 d-grid grid-label gap-8-16">
					<dt class="muted">Merit</dt>
					<dd class="m-0"><?= e($merit) ?> points</dd>
					<dt class="muted">No-shows, last 30 days</dt>
					<dd class="m-0"><?= e($noShows) ?> of <?= e(\App\Support\CampusSettings::rule('noshow_limit')) ?></dd>
					<dt class="muted">Equipment out</dt>
					<dd class="m-0"><?= e($loans === null ? 'Service unavailable' : (count($loans) ? count($loans).' '.\Illuminate\Support\Str::plural('loan', count($loans)) : 'None')) ?></dd>
					<dt class="muted">Bans</dt>
					<dd class="m-0"><?= e($user->restrictions->map(fn ($r) => str_replace('_', ' ', $r->type).' ('.$r->status.')')->join(', ') ?: 'None') ?></dd>
				</dl>
			</div>
		</section>
	</div>
<?php endif; ?>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
