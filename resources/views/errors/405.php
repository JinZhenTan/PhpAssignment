<?php /*
    Error page 405 (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
*/ ?>
<?php $pageCode = '405'; ?>
<?php $pageTitle = 'That link does not work this way'; ?>
<?php ob_start(); ?>
Open the page from the menu instead of typing or reusing the address.
<?php $pageMessage = ob_get_clean(); ?>
<?php require view_file('errors.layout'); ?>
