<?php ob_start(); ?>
<?php
	$host = "localhost";
	$uname = "sakthi_sakjobdb";
	//$pass = "Brc65Bsa";
	$pass = "ps4152O7";
	$db = "sakthi_sakjobdb";
	$con = mysqli_connect($host, $uname, $pass);
	mysqli_select_db($con, $db);
?>