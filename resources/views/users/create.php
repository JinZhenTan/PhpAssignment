<?php /*
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Student Affairs adds a staff account.
*/ ?>
<?php $pageTitle = 'Add staff account'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<?= breadcrumbs(['Users and roles' => route('users.index'), 'Add staff account' => '#']) ?>
		<h1>Add staff account</h1>
		<p>Students register themselves. Staff and admin accounts are created here.</p>
	</div>
</div>
<form method="post" action="<?= e(route('users.store')) ?>" class="row" novalidate>
	<?= csrf_field() ?>
	<section class="flex-main min-w-0 maxw-760 overflow-hidden panel">
		<div class="panel-head">
			<h2>New account</h2>
		</div>
		<div class="panel-body">
			<div class="grid2">
				<label class="fld">
					<span>Account type</span>
					<select class="inp" name="type">
						<option value="staff">Staff</option>
						<option value="admin" <?= (old('type') === 'admin') ? 'selected' : '' ?>>Admin (Student Affairs)</option>
					</select>
				</label>
				<label class="fld">
					<span>Full name</span>
					<input class="inp" name="name" value="<?= e(old('name')) ?>" required>
				</label>
				<label class="fld">
					<span>Staff email</span>
					<input class="inp" type="email" name="email" value="<?= e(old('email')) ?>" placeholder="name@tarc.edu.my" required>
				</label>
				<label class="fld">
					<span>Staff ID</span>
					<input class="inp" name="staff_no" value="<?= e(old('staff_no')) ?>" placeholder="S1234" required>
				</label>
				<label class="fld">
					<span>Department</span>
					<input class="inp" name="department" value="<?= e(old('department')) ?>" list="departments" required>
					<datalist id="departments">
						<option value="Division of Facilities Management">
						<option value="Division of Student Affairs">
						<option value="Faculty of Computing and Information Technology">
						<option value="Faculty of Accountancy, Finance and Business">
					</datalist>
					<small>Facility staff must be in the Division of Facilities Management.</small>
				</label>
				<label class="fld">
					<span>Position</span>
					<input class="inp" name="position" value="<?= e(old('position')) ?>" placeholder="Lecturer">
				</label>
			</div>
			<div class="d-flex gap-8 justify-end">
				<a class="btn" href="<?= e(route('users.index')) ?>">Cancel</a>
				<button class="btn btn-primary" type="submit">Create account</button>
			</div>
		</div>
	</section>
</form>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
