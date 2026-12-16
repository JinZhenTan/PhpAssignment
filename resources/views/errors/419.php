<?php /*
    Error page 419 (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
*/ ?>
<?php $pageCode = '419'; ?>
<?php $pageTitle = 'Your session timed out'; ?>
<?php ob_start(); ?>
Nothing was saved. Go back, reload the page and send the form again.
<?php $pageMessage = ob_get_clean(); ?>
<?php require view_file('errors.layout'); ?>
