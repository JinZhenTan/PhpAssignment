<?php /*
    Shared UI component (all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Page numbers under long lists.
*/ ?>
<?php if ($paginator->hasPages()): ?>
	<span class="muted">Showing <?= e($paginator->firstItem()) ?> to <?= e($paginator->lastItem()) ?> of <?= e($paginator->total()) ?></span>
	<span class="d-flex gap-4">
		<?php if ($paginator->onFirstPage()): ?>
			<button class="btn btn-sm" disabled>Previous</button>
		<?php else: ?>
			<a class="btn btn-sm" href="<?= e($paginator->previousPageUrl()) ?>">Previous</a>
		<?php endif; ?>
		<?php if ($paginator->hasMorePages()): ?>
			<a class="btn btn-sm" href="<?= e($paginator->nextPageUrl()) ?>">Next</a>
		<?php else: ?>
			<button class="btn btn-sm" disabled>Next</button>
		<?php endif; ?>
	</span>
<?php endif; ?>
