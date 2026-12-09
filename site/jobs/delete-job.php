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
	$jid = $_GET['delete'];

	$delete1 = "delete from `jobs` WHERE `id` = '$jid'";
	$deletequery1 = mysqli_query($con, $delete1);
	header("location:index.php?success=323")
?>