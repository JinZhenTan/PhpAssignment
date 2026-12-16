<?php /*
    Shared scanner part (Member B for bookings, Member C for event tickets).
    Author: Tan Jin Zhen (Member B)
    "Use camera" for a scanner form: reads a QR pass with the device camera, puts the code
    in the form's code box and submits it. A USB scanner or typing still works without it.
    Browsers only open the camera on https or on localhost.
*/ ?>
<button class="btn" type="button" data-camera-scan><?= icon('camera') ?>Use camera</button>
<dialog class="scan-dialog" aria-labelledby="scan-title">
	<div class="scan-head">
		<h2 id="scan-title">Point the camera at the QR pass</h2>
		<button class="btn btn-sm" type="button" data-scan-close><?= icon('x', 16) ?>Close</button>
	</div>
	<div class="scan-view">
		<video playsinline muted></video>
		<span class="scan-frame" aria-hidden="true"></span>
	</div>
	<p class="scan-msg" role="status">Starting the camera...</p>
</dialog>
<?php if (is_file(public_path('js/vendor/jsQR.js'))): ?>
	<script src="<?= e(asset('js/vendor/jsQR.js')) ?>"></script>
<?php endif; ?>
