<?php
$conn = mysqli_connect("localhost", "root", "", "mobilab");

if (!$conn) {
  die("❌ Connection failed: " . mysqli_connect_error());
}

?>
