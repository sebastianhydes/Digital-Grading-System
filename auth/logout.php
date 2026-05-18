<?php
require_once __DIR__ . '/../config/functions.php';
startSession();
session_unset();
session_destroy();
redirect(BASE_URL . '/auth/login.php');
