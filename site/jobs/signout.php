<?php

	session_start();
	include("include/connect.php");
	include("include/session.php");
	$selval = "select * from `members` where `username` = '$username' and `status` = 'Yes'";
	$selvalquery = mysqli_query($con, $selval);
	$fetval = mysqli_fetch_array($selvalquery);
	$mid = $fetval["id"];
	$update = "update `members` set `online` = 'No' where `id` = '$mid'";
	$updatequery = mysqli_query($con, $update);
	
	session_destroy();
	
	
	header("location:index.php");
?>