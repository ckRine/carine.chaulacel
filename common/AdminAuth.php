<?php

function cv_admin_start_session($cookiePath)
{
  if (session_status() === PHP_SESSION_ACTIVE) {
    return;
  }

  ini_set('session.use_strict_mode', '1');
  session_set_cookie_params([
    'lifetime' => 0,
    'path' => $cookiePath,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}

function cv_admin_is_authenticated()
{
  if (empty($_SESSION['cv_admin_authenticated']) || empty($_SESSION['cv_admin_last_activity'])) {
    return false;
  }

  if (time() - $_SESSION['cv_admin_last_activity'] > 3600) {
    unset($_SESSION['cv_admin_authenticated'], $_SESSION['cv_admin_last_activity'], $_SESSION['cv_admin_csrf']);
    session_regenerate_id(true);
    return false;
  }

  $_SESSION['cv_admin_last_activity'] = time();
  return true;
}

function cv_admin_csrf_token()
{
  if (empty($_SESSION['cv_admin_csrf'])) {
    $_SESSION['cv_admin_csrf'] = bin2hex(random_bytes(32));
  }

  return $_SESSION['cv_admin_csrf'];
}

function cv_admin_verify_csrf($token)
{
  if (!is_string($token) || empty($_SESSION['cv_admin_csrf']) || !hash_equals($_SESSION['cv_admin_csrf'], $token)) {
    throw new InvalidArgumentException('La session du formulaire a expiré. Recharge la page et réessaie.');
  }
}

function cv_admin_login_attempts()
{
  $cutoff = time() - 900;
  $attempts = isset($_SESSION['cv_admin_login_attempts']) ? $_SESSION['cv_admin_login_attempts'] : [];
  $attempts = array_values(array_filter($attempts, function ($attempt) use ($cutoff) {
    return is_int($attempt) && $attempt >= $cutoff;
  }));
  $_SESSION['cv_admin_login_attempts'] = $attempts;

  return $attempts;
}
