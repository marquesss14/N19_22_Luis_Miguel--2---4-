<?php
/**
 * logout.php - Terminar sessão do utilizador
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
logout();
header('Location: login.php');
exit;
