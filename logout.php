<?php
// logout.php - Ends the login session and returns to the login page.
require 'db.php';

$_SESSION = [];                 // remove all login data
session_regenerate_id(true);    // give the browser a fresh session ID
flash('success', 'You have been logged out.');
header('Location: index.php');
exit;
