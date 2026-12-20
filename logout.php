<?php
require __DIR__ . '/includes/bootstrap.php';

$_SESSION = [];
session_destroy();

session_start();
flash('You have been signed out.', 'info');
redirect('');
