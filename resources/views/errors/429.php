<?php /*
    Error page 429 (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
*/ ?>
<?php $pageCode = '429'; ?>
<?php $pageTitle = 'Too many tries'; ?>
<?php ob_start(); ?>
Wait a minute, then try again.
<?php $pageMessage = ob_get_clean(); ?>
<?php require view_file('errors.layout'); ?>
