<?php
require 'config.php';
// Sign out only through the confirmation form (POST + CSRF token), so a stray link can't log anyone out.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf();
  $_SESSION = []; session_destroy(); session_start();
  flash('You have been signed out.', 'info');
  back('login.php');
}
back('index.php');
