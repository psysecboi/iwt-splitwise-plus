<?php
session_start();
if(!isset($_SESSION['user_id'])){
  header('Location: login.html');
  exit;
}
header('Location: groups.php');
exit;

