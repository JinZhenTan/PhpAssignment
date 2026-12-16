<?php /*
    Module 2: Club Management
    Author: Ng Shao Kang (Member A)
    Committee announcements: write one with an optional picture, see what was sent,
    and (president or secretary) change the club logo.
*/ ?>
<?php $pageTitle = 'Announcements'; ?>
<?php $pageInlineErrors = 'title,body,image'; ?>
<?php ob_start(); ?>
<?= partial('committee._head', ['title' => 'Announcements', 'sub' => 'Every member gets a notification and can read it on the club page.'] + get_defined_vars()) ?>
<div class="form-layout">
	<div class="d-flex flex-column gap-16 min-w-0">
		<section class="panel">
			<div class="panel-head">
				<h2>New announcement</h2>
				<span class="muted fs-13">Goes to <?= e($memberCount) ?> <?= e(\Illuminate\Support\Str::plural('member', $memberCount)) ?></span>
			</div>
			<form class="panel-body d-flex flex-column gap-16" method="post" action="<?= e(route('committee.announcements.store')) ?>" enctype="multipart/form-data">
				<?= csrf_field() ?>
				<label class="fld">
					<span>Title</span>
					<input class="<?= e(css_class(['inp' => true, 'is-invalid' => $errors->has('title')])) ?>" name="title" maxlength="120" value="<?= e(old('title')) ?>" placeholder="For example: Training moves to Friday this week" required>
					<?php if ($errors->has('title')): ?>
						<span class="err"><?= e($errors->first('title')) ?></span>
					<?php endif; ?>
				</label>
				<label class="fld">
					<span>Message</span>
					<textarea class="<?= e(css_class(['inp' => true, 'is-invalid' => $errors->has('body')])) ?>" name="body" rows="5" maxlength="2000" required placeholder="What members need to know: what, when, where"><?= e(old('body')) ?></textarea>
					<?php if ($errors->has('body')): ?>
						<span class="err"><?= e($errors->first('body')) ?></span>
					<?php endif; ?>
				</label>
				<?= image_field('Picture (optional)', null, 'A poster or photo shown with the announcement. JPG, PNG or WebP, up to 4 MB.') ?>
				<div class="d-flex justify-end"> <button class="btn btn-primary" type="submit"><?= icon('megaphone') ?>Send to members</button> </div>
			</form>
		</section>
		<section class="panel overflow-hidden">
			<div class="panel-head">
				<h2>Sent</h2>
				<span class="muted fs-13"><?= e($announcements->total()) ?> in all</span>
			</div>
			<?php if ($announcements->isEmpty()): ?>
				<?= empty_state('Nothing sent yet', 'Announcements you send appear here and on the club page.', null, 'megaphone') ?>
			<?php else: ?>
				<ul class="news-list">
					<?php foreach ($announcements as $a): ?>
						<li class="news-item">
							<?php if ($a->image_path): ?>
								<?= image_view($a->imageUrl(), 'Picture for '.$a->title, 'img-view img-thumb') ?>
							<?php endif; ?>
							<div class="news-text">
								<b><?= e($a->title) ?></b>
								<p><?= e(\Illuminate\Support\Str::limit($a->body, 160)) ?></p>
								<span class="muted fs-13 num"><?= e($a->created_at->format('j M Y, H:i')) ?> by <?= e($a->author?->name ?? 'a former member') ?></span>
							</div>
							<?= row_menu([['label' => 'Delete', 'icon' => 'trash', 'bad' => true, 'post' => route('committee.announcements.destroy', $a), 'confirm' => 'Delete "'.$a->title.'"? Members will no longer see it.']], 'More actions for '.$a->title) ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<div class="panel-foot">
					<span></span>
					<?= e($announcements->links('partials.pager')) ?>
				</div>
			<?php endif; ?>
		</section>
	</div>
	<aside>
		<section class="panel">
			<div class="panel-head">
				<h2>Club logo</h2>
			</div>
			<?php if ($canEditLogo): ?>
				<form class="panel-body d-flex flex-column gap-16" method="post" action="<?= e(route('committee.logo')) ?>" enctype="multipart/form-data">
					<?= csrf_field() ?>
					<?= image_field('Logo or cover photo', $club->imageUrl(), 'Shown on the club page and in club lists. JPG, PNG or WebP, up to 4 MB.') ?>
					<button class="btn" type="submit">Save logo</button>
				</form>
			<?php else: ?>
				<div class="panel-body d-flex flex-column gap-10">
					<?php if ($club->image_path): ?>
						<?= image_view($club->imageUrl(), $club->name.' logo', 'img-view img-wide') ?>
					<?php endif; ?>
					<p class="m-0 muted fs-13">The president or secretary changes the logo.</p>
				</div>
			<?php endif; ?>
		</section>
	</aside>
</div>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
