<?php /*
    Error page 503 (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
*/ ?>
<?php $pageCode = '503'; ?>
<?php $pageTitle = 'Campus Hub is being updated'; ?>
<?php ob_start(); ?>
It will be back shortly. Try again in a few minutes.
<?php $pageMessage = ob_get_clean(); ?>
<?php require view_file('errors.layout'); ?>
