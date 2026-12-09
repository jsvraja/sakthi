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

	$delete1 = "delete from `members` WHERE `id` = '$nid'";
	$deletequery1 = mysqli_query($con, $delete1);
	header("location:index.php?success=555")
?>