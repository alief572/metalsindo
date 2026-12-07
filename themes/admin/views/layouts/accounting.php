<?php
/*
 * Layout modul Accounting.
 * Header/navbar ada di modul: application/modules/accounting/views/layout/acc_header.php
 * Footer memakai footer tema admin.
 */
?>
<?php echo $this->template->load_view('layout/acc_header'); ?>
<?php echo Template::message(); ?>
<?php echo $template['body']; ?>
<?php echo $this->template->load_view('footer'); ?>
