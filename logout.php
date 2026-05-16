<?php
require_once 'includes/auth.php';
logoutUser();
header('Location: login.php?msg=logged_out');
exit();
