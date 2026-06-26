<?php
require_once dirname(__DIR__) . '/includes/auth.php';
csrf_check();
logout_user();
redirect(BASE_URL . '/auth/login.php');
