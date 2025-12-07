<?php

// Modify this its not strong enough
session_start();
unset($_SESSION['is_admin']);
header('Location: login.php');
exit;
