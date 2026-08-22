<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();

// Full teardown: wipes session data, expires the session cookie and destroys
// the session server-side (see session_destroy_full() in helpers.php).
session_destroy_full();

header("Location: ../index.php");
exit();
