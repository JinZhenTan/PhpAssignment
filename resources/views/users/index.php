<?php /*
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Users and roles list.
*/ ?>
<?php $pageTitle = 'Users and roles'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Users and roles</h1>
		<p>Names and IDs come from university records. Deactivating is blocked while a user is president or has equipment out.</p>
	</div>
	<div class="page-actions">
		<a class="btn" href="<?= e(route('users.index', request()->only('q', 'role', 'status', 'sort') + ['format' => 'csv'])) ?>"><?= icon('download') ?>Export CSV</a>
		<a class="btn btn-primary" href="<?= e(route('users.create')) ?>"><?= icon('plus') ?>Add staff account</a>
	</div>
</div>
<section class="flex-main min-w-0 overflow-hidden panel">
	<div class="panel-toolbar">
		<form class="d-contents" method="get">
			<label class="bg-white maxw-320 search">
				<?= icon('search') ?>
				<input type="search" name="q" value="<?= e(request('q')) ?>" placeholder="Find by name, email or ID" aria-label="Find by name, email or ID">
			</label>
			<select class="w-auto inp" name="role" aria-label="Role" onchange="this.form.submit()">
				<option value="">All roles</option>
				<?php foreach (['student', 'staff', 'admin'] as $r): ?>
					<option value="<?= e($r) ?>" <?= (request('role') === $r) ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
				<?php endforeach; ?>
			</select>
			<select class="w-auto inp" name="status" aria-label="Status" onchange="this.form.submit()">
				<option value="">All statuses</option>
				<?php foreach (['active', 'inactive'] as $s): ?>
					<option value="<?= e($s) ?>" <?= (request('status') === $s) ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
				<?php endforeach; ?>
			</select>
			<?= sort_select($sort) ?> <span class="ms-auto fs-13 muted"><?= e($users->total()) ?> users</span>
		</form>
	</div>
	<div class="scroll-x">
		<table class="minw-820 tbl">
			<thead>
				<tr>
					<?= sort_th($sort, 'name') ?>
					<th>ID</th>
					<?= sort_th($sort, 'role') ?>
					<th>Department or programme</th>
					<?= sort_th($sort, 'status') ?>
					<th><span class="sr-only">Actions</span></th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($users)): foreach ($users as $u): ?>
						<tr>
							<td><span class="person"><?= avatar($u) ?><span><b class="fw-semibold"><?= e($u->name) ?></b><br><span class="fs-13 muted"><?= e($u->email) ?></span></span></span></td>
							<td class="muted num"><?= e($u->student?->student_no ?? $u->staff?->staff_no) ?></td>
							<td><?= e(ucfirst($u->role)) ?></td>
							<td><?= e($u->student ? $u->student->programme.', Year '.$u->student->year_of_study : $u->staff?->department) ?></td>
							<td><?= status_badge($u->status) ?></td>
							<td class="text-end"><a class="btn btn-sm" href="<?= e(route('users.show', $u)) ?>">Open</a></td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="6">
							<?= empty_state('No users match these filters', 'Try another role, status or name.', ['Clear filters', route('users.index')], 'search') ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<div class="panel-foot"><?= e($users->links('partials.pager')) ?></div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
