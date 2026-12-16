<?php /*
    Error page 404 (shared by all members).
    Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
*/ ?>
<?php $pageCode = '404'; ?>
<?php $pageTitle = 'Page not found'; ?>
<?php ob_start(); ?>
The page may have moved, or the link is out of date. Use the menu or search to find it.
<?php $pageMessage = ob_get_clean(); ?>
<?php require view_file('errors.layout'); ?>
