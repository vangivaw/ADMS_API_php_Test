<?php
require_once __DIR__.'/../services/AuthService.php';
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); exit; }
verifyCsrf(); logoutUser(); header('Location: login.php');
