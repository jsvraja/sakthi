<?php
	ob_start();
?>
<?php
include("include/connect.php");
include("include/session.php"); 
?>
<?php
	if($username == '')
	{
		header("location:index.php");
	}
	$nid = $_GET['number'];

	$update = "update `members` set `status` = 'Yes' where `id` = '$nid'";
	$updatequery = mysqli_query($con, $update);
	header("location:index.php?success=345")
?>