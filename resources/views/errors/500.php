<?php /*
    Error page 500 (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
*/ ?>
<?php $pageCode = '500'; ?>
<?php $pageTitle = 'Something went wrong'; ?>
<?php ob_start(); ?>
The error has been logged for the team. Try again in a moment.
<?php $pageMessage = ob_get_clean(); ?>
<?php require view_file('errors.layout'); ?>
