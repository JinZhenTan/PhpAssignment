<?php /*
    Web services (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
    Traffic and health of the 11 IFA services, read from the services log.
*/ ?>
<?php $pageTitle = 'Web services'; ?>
<?php ob_start(); ?>
<div class="page-head">
	<div>
		<h1>Web services</h1>
		<p>Calls between the modules go through these 11 REST services. Every call carries a requestID and is logged.</p>
	</div>
	<div class="page-actions">
		<form method="post" action="<?= e(route('services.check')) ?>"><?= csrf_field() ?><button class="btn btn-primary" type="submit"><?= icon('refresh') ?>Check services now</button></form>
	</div>
</div>
<div class="border-b tabs">
	<?php foreach ([1 => 'Today', 7 => 'Last 7 days', 30 => 'Last 30 days'] as $d => $label): ?>
		<a href="<?= e(route('services.index', ['days' => $d])) ?>" <?php if ($days === $d): ?> aria-current="page" <?php endif; ?>><?= e($label) ?></a>
	<?php endforeach; ?>
</div>
<div class="tiles">
	<div class="panel tile">
		<span class="muted">Calls</span>
		<b><?= e(number_format($total)) ?></b>
	</div>
	<div class="panel tile">
		<span class="muted">Answered S (success)</span>
		<b><?= e(number_format(collect($stats)->sum('S'))) ?></b>
	</div>
	<div class="panel tile">
		<span class="muted">Answered F (refused)</span>
		<b><?= e(number_format(collect($stats)->sum('F'))) ?></b>
		<small>Expected answers, such as a clash or a ban</small>
	</div>
	<div class="panel tile">
		<span class="muted">Answered E (error)</span>
		<b style="color: <?= e($errorCount ? '#B91C1C' : 'inherit') ?>"><?= e(number_format($errorCount)) ?></b>
		<small>Service down or bad request</small>
	</div>
</div>
<section class="flex-main min-w-0 overflow-hidden panel">
	<div class="panel-head">
		<h2>Services</h2>
	</div>
	<div class="scroll-x">
		<table class="minw-980 tbl">
			<thead>
				<tr>
					<th>Service</th>
					<th>Request</th>
					<th>Owner</th>
					<th>Calls</th>
					<th>S / F / E</th>
					<th>Last call</th>
					<?php if ($checks): ?>
						<th>Live check</th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($services as [$name, $method, $pattern, $owner, $doc]): ?>
					<?php $s = $stats[$name];
?>
					<tr>
						<td><b class="fw-semibold"><?= e($name) ?></b></td>
						<td class="text-nowrap"><code><?= e($method) ?> /api/v1/<?= e($pattern) ?></code></td>
						<td class="text-nowrap"><?= e($owner) ?></td>
						<td><?= e($s['total']) ?></td>
						<td class="text-nowrap"><?= e($s['S']) ?> / <?= e($s['F']) ?> / <span <?php if ($s['E']): ?> class="err" <?php endif; ?>><?= e($s['E']) ?></span></td>
						<td class="text-nowrap">
							<?php if ($s['last']): ?>
								<?= e(\Illuminate\Support\Carbon::parse($s['last']['at'])->diffForHumans()) ?> <span class="badge badge-<?= e(['S' => 'ok', 'F' => 'warn'][$s['last']['status']] ?? 'bad') ?>"><?= e($s['last']['status']) ?></span>
							<?php else: ?>
								<span class="muted">Not called</span>
							<?php endif; ?>
						</td>
						<?php if ($checks): ?>
							<?php $c = $checks[$name];
?>
							<td>
								<?php if ($c['status'] === '-'): ?>
									<span class="muted" title="<?= e($c['message']) ?>">Not run</span>
								<?php else: ?>
									<span class="badge badge-<?= e($c['status'] === 'S' ? 'ok' : 'bad') ?>"><?= e($c['status']) ?></span> <span class="muted"><?= e($c['ms']) ?> ms</span>
								<?php endif; ?>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<div class="panel-foot">
		<span class="muted">createRestriction and createBooking change data, so the live check does not call them. The IFA documents are in docs/ifa.</span>
		<span></span>
	</div>
</section>
<section class="flex-main min-w-0 overflow-hidden panel">
	<div class="panel-head">
		<h2>Recent calls</h2>
	</div>
	<div class="panel-toolbar">
		<div class="seg" role="group" aria-label="Filter by answer">
			<a href="<?= e(route('services.index', ['days' => $days])) ?>" <?php if (! $only): ?> aria-current="true" <?php endif; ?>>All</a>
			<?php foreach (['S', 'F', 'E'] as $st): ?>
				<a href="<?= e(route('services.index', ['days' => $days, 'only' => $st])) ?>" <?php if ($only === $st): ?> aria-current="true" <?php endif; ?>><?= e($st) ?></a>
			<?php endforeach; ?>
		</div>
	</div>
	<div class="scroll-x">
		<table class="minw-900 tbl">
			<thead>
				<tr>
					<th>Time</th>
					<th>Service</th>
					<th>Request</th>
					<th>Answer</th>
					<th>requestID</th>
				</tr>
			</thead>
			<tbody>
				<?php if (count($recent)): foreach ($recent as $c): ?>
						<tr>
							<td class="text-nowrap"><?= e($c['at']) ?></td>
							<td><?= e($c['service']) ?></td>
							<td><code><?= e($c['method']) ?> <?= e($c['path']) ?></code></td>
							<td><span class="badge badge-<?= e(['S' => 'ok', 'F' => 'warn'][$c['status']] ?? 'bad') ?>"><?= e($c['status']) ?></span> <span class="muted"><?= e(\Illuminate\Support\Str::limit($c['message'], 70)) ?></span></td>
							<td class="fs-12 muted"><?= e($c['requestID']) ?></td>
						</tr>
				<?php endforeach; else: ?>
					<tr>
						<td colspan="5">
							<?= empty_state('No calls in this period', 'Calls between modules are logged here as they happen.', null, 'clock') ?>
						</td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
<?php $pageContent = ob_get_clean(); ?>
<?php require view_file('layouts.app'); ?>
