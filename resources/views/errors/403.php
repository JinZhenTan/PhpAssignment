<?php /*
    Error page 403 (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
*/ ?>
<?php $pageCode = '403'; ?>
<?php $pageTitle = 'You cannot open this page'; ?>
<?php ob_start(); ?>
<?= e($exception->getMessage() ?: 'Your account does not have access to this page.') ?> If you think it should, ask Student Affairs.
<?php $pageMessage = ob_get_clean(); ?>
<?php require view_file('errors.layout'); ?>
