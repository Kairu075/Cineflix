<?php
require_once __DIR__ . '/../includes/functions.php';
session_destroy();
flashMessage('success', 'You have been logged out successfully.');
header('Location: /cineflix/index.php');
exit;
