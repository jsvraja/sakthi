
 <?php
include("include/connect.php");
include("include/session.php");
	if($username != '')
	{
		$login = "Yes";
	}
	else
	{
		$login = "No";
	}

 ?>
 <?php

$ipaddress = $_SERVER['REMOTE_ADDR'];
$date = date("d-m-Y");


 $selectmembers = "select * from `members`";
 $selectquerymembers = mysqli_query($con, $selectmembers);
 $fetchmembers = mysqli_num_rows($selectquerymembers);

 $selectonline = "select * from `members` where `online` = 'Yes'";
 $selectqueryonline = mysqli_query($con, $selectonline);
 $fetchonline = mysqli_num_rows($selectqueryonline);

 $selectjobs = "select * from `jobs` order by `id` desc limit 10";
 $selectqueryjobs = mysqli_query($con, $selectjobs);
 $fetchjobs = mysqli_num_rows($selectqueryjobs);

 $selectref = "select * from `members` where `referral` = '$username'";
 $selectqueryref = mysqli_query($con, $selectref);
 $fetchref = mysqli_num_rows($selectqueryref);

 $selectapprove = "select * from `members` where `status` = 'No' order by `id` desc";
 $selectqueryapprove = mysqli_query($con, $selectapprove);
 $fetchapprove = mysqli_num_rows($selectqueryapprove);

 $selecttype = "select * from `members` where `username` = '$username'";
 $selectquerytype = mysqli_query($con, $selecttype);
 $fetchtype = mysqli_fetch_array($selectquerytype);

 $selecttoday = "select * from `jobs` where `date` = '$date'";
 $selectquerytoday = mysqli_query($con, $selecttoday);
 $fetchtoday = mysqli_num_rows($selectquerytoday);



$success = $_GET['success'];
$error = $_GET['error'];

 if(isset($_POST["submit"]))
    {
	$username = $_POST['username'];
	$selval = "select * from `members` where `username` = '$username' and `status` = 'Yes'";
	$selvalquery = mysqli_query($con, $selval);
	$fetval = mysqli_fetch_array($selvalquery);
	$mid = $fetval["id"];

	$insertactivity = "insert into activity(`date`, `username`, `ipaddress`) values ('$date', '$username', '$ipaddress')";
	$insertactivityquery = mysqli_query($con, $insertactivity);

	$update = "update `members` set `online` = 'Yes' where `id` = '$mid'";
	$updatequery = mysqli_query($con, $update);

	$select = mysqli_query($con, "SELECT * FROM `members` WHERE `username` = '$username'");

	if(mysqli_num_rows($select) != 0)
	{
	$_SESSION['username'] = $username;
	$login = "Yes";
	}
	
	else
	  {
	   $login = "No";
      header("location:index.php?error=423");
	  }
   }

    if(isset($_POST["submit1"]))
    {
	$mobileno = $_POST['mobileno'];


	$seluser = "select * from `members` where `username` = '$mobileno'";
	$seluserquery = mysqli_query($con, $seluser);
	$fetuser = mysqli_num_rows($seluserquery);

	if($fetuser == 0)
	{
	$insertactivity = "insert into members(`username`, `online`, `status`, `referral`, `type`) values ('$mobileno', 'No', 'No','$username','user')";
	$insertactivityquery = mysqli_query($con, $insertactivity);
	header("location:index.php?success=888");
	}
	else
	{
		header("location:index.php?error=505");
	}


	if(mysqli_num_rows($select) != 0)
	{
	$_SESSION['username'] = $username;
	$login = "Yes";
	}
	
	else
	  {
	   $login = "No";
	  }
   }


if(isset($_POST["submit2"]))
    {
	$title = $_POST['title'];
	$qualification = $_POST['qualification'];
	$experience = $_POST['experience'];
	$year = $_POST['year'];
	$tdate = $_POST['tdate'];
	$jlocation = $_POST['jlocation'];
	$description = $_POST['description'];
	$link = $_POST['link'];


	$insertjob = "insert into `jobs`(`date`, `title`, `qualification`, `experience`, `year`,`tdate`,`jlocation`,`description`,`link`) values ('$date', '$title', '$qualification','$experience','$year','$tdate','$jlocation','$description','$link')";
	$insertjobquery = mysqli_query($con, $insertjob);
	header("location:index.php?success=788");
	}

 ?>
<!doctype html>
<html>
<head>
<meta charset="UTF-8">
<title>Jop Announcement | Sakthivel Raja | Zoho</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Oxygen:wght@400;700&display=swap" rel="stylesheet">
<style type="text/css">
@font-face {
	font-family: 'themify';
	src:url('fonts/themify.eot?-fvbane');
	src:url('fonts/themify.eot?#iefix-fvbane') format('embedded-opentype'),
		url('fonts/themify.woff?-fvbane') format('woff'),
		url('fonts/themify.ttf?-fvbane') format('truetype'),
		url('fonts/themify.svg?-fvbane#themify') format('svg');
	font-weight: normal;
	font-style: normal;
}
body{background:#fbfcfe;font-family: 'Oxygen', sans-serif;font-size:14px;transition:all .5s}
ul, ul li, body, h1, h3{margin:0;list-style:none;padding:0;}
h1{color:#0055fe;}
.navigation{background:#fff;box-shadow:0 0.5rem 1rem rgb(0 0 0 / 3%);left:0;padding:20px 0;position:fixed;top:0;width:100%;z-index:999}
.container{margin:0 auto;max-width:960px;}
.mainpart{margin:100px 0 0}
.mainpart .container{display:flex;}
.mainpart .lftpart{width:30%}
.mainpart .lftpart > ul > li{background:#fff;border-radius:15px;box-shadow:0 8px 30px rgb(0 0 0 / 5%);margin:0 0 1rem;}
.mainpart .lftpart > ul > li > h2{background:#fcd4d2;border-radius:15px 15px 0 0;margin:0;padding:30px 0;text-align:center;}
.mainpart .lftpart > ul > li > p{line-height:28px;margin:0;padding:1.5rem}
.mainpart .lftpart .othLnk{display:flex;padding:10px 1.5rem}
.mainpart .lftpart .othLnk li{background:#FE9431;border-radius:0.3rem;color:#fff !important;cursor:pointer;font-size:14px !important;font-weight:normal !important;margin:0 0 10px 20px !important;padding:10px 0;position:relative;text-align:center;transition:all .5s;width:100%;}
.mainpart .lftpart .othLnk li:nth-child(1){margin-left:0 !important;}
.mainpart .lftpart .othLnk li:hover{box-shadow:0 5px 15px rgb(254 148 49 / 40%);transition:all .5s;}
.mainpart .lftpart .botstr{padding:0 1.5rem 1.5rem;position:relative;}
.mainpart .lftpart .botstr span{background:#10d876;border-radius:0.3rem;color:#fff;cursor:pointer;display:inline-block;padding:1rem;position:relative;}
.mainpart .lftpart .botstr span:hover{box-shadow: 0 5px 15px rgba(19, 216, 118, .4);transition:all .5s}
.mainpart .lftpart .botstr a{background:#f5f5f5;border-radius:0.3rem;color:#000;padding:1rem;position:absolute;right:1.5rem;text-decoration:none;}
.mainpart .lftpart .botstr a:hover{box-shadow: 0 5px 15px rgba(245, 245, 245, .4);transition:all .5s}
.mainpart .lftpart .botstr .friPopup,
.appPopup{background:#fff;border-radius:15px;box-shadow:0 1rem 3rem rgb(0 0 0 / 18%);display:none;left:0;padding:2.5rem 1.5rem 1.5rem;position:absolute;top:60px;z-index:9}
.mainpart .lftpart .botstr .friPopup i,
.appPopup{cursor:pointer;font-family:themify;font-style:normal;height:13px;position:absolute;top:15px;right:18px;width:13px;}
.mainpart .lftpart .botstr .friPopup i:before,
.appPopup{content:"\e646";}
.mainpart .lftpart .botstr .friPopup input[type="number"]{border:solid 2px #f1f1f1;border-radius:15px;font-size:18px;margin:0 0 20px 0;padding:10px 20px;width:300px}
.mainpart .lftpart .botstr .friPopup input[type="submit"]{background:#13d876;border:none;border-radius:15px;cursor:pointer;font-size:18px;padding:10px 20px;transition:all .5s;width:339px;}
.mainpart .lftpart .botstr .friPopup input[type="submit"]:hover{box-shadow: 0 5px 15px rgba(19, 216, 118, .4);transition:all .5s}

.mainpart .lftpart > ul > li:nth-child(2){padding:1.5rem}
.mainpart .lftpart > ul > li ul li{color:#adb5bd;margin:0 0 20px;}
.mainpart .lftpart > ul > li ul li a{color:#adb5bd;position:relative;text-decoration:none;transition:all .5s}
.mainpart .lftpart > ul > li ul li a:before{bottom:0;content:"";background:#13d876;left:50%;height:1px;position:absolute;transition:all .5s;width:0}
.mainpart .lftpart > ul > li ul li a:hover:before{bottom:0;content:"";background:#13d876;left:0;height:1px;position:absolute;transition:all .5s;width:100%}
.mainpart .lftpart > ul > li ul li a:hover, .mainpart .lftpart > ul > li ul li:hover{color:#13d876;transition:all .5s}
.mainpart .lftpart > ul > li ul li:nth-child(1){color:#000;font-size:16px;font-weight:bold;margin:0 0 25px;}
.mainpart .rgtpart{margin:0 0 0 25px;width:65%}
.mainpart .rgtpart > ul > li > h3{margin:20px 0 0 0}
.mainpart .rgtpart > ul > li{background:#fff;border-radius:15px;box-shadow:0 8px 30px rgb(0 0 0 / 5%);margin:0 0 1rem;padding:1.5rem;position:relative;}
.mainpart .rgtpart > ul > li p{color:#adb5bd;}
.mainpart .rgtpart > ul > li a{color:#1E74FD;text-decoration:none;}
.mainpart .rgtpart > ul > li a span{display:none;}

.loginpage{background:#0d6efd;height:100%;left:0;position:fixed;top:0;width:100%;}
.loginpage h1{color:#fff;margin:100px 0 30px;}
.loginpage input[type="text"]{border:none;border-radius:15px;font-size:18px;margin:0 0 30px 0;padding:10px 20px;width:300px;}
.loginpage input[type="submit"]{background:#13d876;border:none;border-radius:15px;cursor:pointer;font-size:18px;padding:10px 20px;transition:all .5s;width:339px;}
.loginpage input[type="submit"]:hover{box-shadow: 0 5px 15px rgba(19, 216, 118, .4);transition:all .5s}

.referral{background:#fff;border-radius:15px;box-shadow:0 8px 30px rgb(0 0 0 / 5%);height:100%;margin:0 0 1rem;overflow:auto;padding:1.5rem;position:fixed;right:1rem;top:90px;transition:all .5s;width:200px;}
.referral ul li{margin:0 0 25px;padding:0 0 0 40px;position:relative;}
.referral ul li:before{background:#edeff1;border-radius:20px;color:#ff9431;content:"\e602";font-family:themify;left:0;padding:7px;position:absolute;top:-6px;}
.referral ul li:nth-child(1){font-weight:bold;padding:0;}
.referral ul li:nth-child(1):before{display:none}

.mfBar{background:#10d876;bottom:0;display:none;left:0;position:fixed;width:100%}
.mfBar ul{display:flex;font-family:themify}
.mfBar ul li{color:#fff;font-size:20px;height:50px;text-align:center;width:25%;}
.mfBar ul li:before{position:relative;top:14px;}
.mfBar ul li:nth-child(1):before{content:"\e69b";}
.mfBar ul li:nth-child(2):before{content:"\e602";}
.mfBar ul li:nth-child(3):before{content:"\e62d";}
.mfBar ul li:nth-child(4):before{content:"\e668";}

.jobPopup{background:#fff;display:none;height:100%;left:0;position:fixed;top:0;width:100%;z-index:9999}
.jobPopup ul li{background:#fff !important;cursor:default;margin:10px 0 !important;text-align:center;}
.jobPopup ul li:hover{box-shadow:0 0 0}
.jobPopup ul li input[type="text"]{border:solid 1px #d0cfcf;border-radius:3px;font-size:16px;padding:10px;width:280px}
.jobPopup ul li textarea{border:solid 1px #d0cfcf;border-radius:3px;font-family:'Oxygen';font-size:16px;padding:10px;width:280px}
.jobPopup span{height:30px;position:fixed;top:30px;right:30px;width:30px}
.jobPopup span:before{content:"\e646";color:#000;font-family:themify;height:30px;text-align:center;top:30px;right:30px;width:30px}
.jobPopup input[type="submit"]{background:#10d876;border:none;border-radius:0.3rem;color:#fff;cursor:pointer;display:inline-block;padding:.5rem 2rem;}
.jobPopup input[type="submit"]:hover{box-shadow:0 5px 15px rgb(19 216 118 / 40%);transition:all .5s;}
.jobPopup input[type="reset"]{background:#f5f5f5;border:none;border-radius:0.3rem;color:#000;padding:.5rem 2rem;}
.jobPopup input[type="reset"]:hover{box-shadow:0 5px 15px rgb(245 245 245 / 40%);transition:all .5s;}

.befLnk span{background:#FE9431 !important}
.appPopup{display:block;height:200px;margin:23px 0 0 0;overflow:auto;padding:1.5rem;position:absolute;width:100%;z-index:9}
.mainpart .lftpart .othLnk .appPopup i{font-style:normal;height:20px;position:absolute;right:5px;top:12px;width:20px;z-index:99}
.mainpart .lftpart .othLnk .appPopup i:before{color:#000;content:"\e646";font-family:themify;left:0;position:absolute;top:0;}
.mainpart .lftpart .othLnk .appPopup ul li{background:#fff;color:#000 !important;margin:0 !important;text-align:left;}
.mainpart .lftpart .othLnk .appPopup ul li:hover{box-shadow:0 0 0 #fff}
.mainpart .lftpart .othLnk .appPopup ul li a{background:#fff !important;color:#000;font-family:themify;height:20px;position:absolute;right:-15px;width:20px;}
.mainpart .lftpart .othLnk .appPopup ul li a:hover{box-shadow:0 0 0 #fff !important;}
.mainpart .lftpart .othLnk .appPopup ul li a:nth-child(2){right:9px;}
.mainpart .lftpart .othLnk .appPopup ul li a:nth-child(1):before{background:#fff;color:#f00;content:"\e646";height:14px;left:0;position:absolute;text-align:center;top:3px;width:20px;z-index:9}
.mainpart .lftpart .othLnk .appPopup ul li a:nth-child(2):before{background:#fff;color:#0c710c;content:"\e64c";height:14px;left:0;position:absolute;text-align:center;top:3px;width:20px;z-index:9}

.tac{text-align:center;}
.msg{font-weight:bold;left:0;padding:1rem 0;position:fixed;top:0;transition:all .5s;width:100%;z-index:9999}
.err{background:#fcecec;border:solid 1px #e0aaaa;color:#ff0000}
.succ{background:#cbf3dc;border:solid 1px #97e6b8;color:#3c763d;}
.moveup{top:-70px;transition:all .5s;}
.sta{color:#f00;font-size:11px;}
.delTxt{color:#f00 !important;font-size:12px;position:absolute;right:10px;top:12px;}
  .dateCont{background:#f5ed88;padding:5px 20px;position:absolute;top:0}


@media screen and (max-width:1490px) {
.referral{cursor:pointer;height:13px;right:-190px;}
.referral:after{content:"\e662";font-family:themify;position:absolute;}
.referral:before{display:none}
.referral.hreferral:before{content:"\e661";display:block;font-family:themify;position:absolute;right:17px;}
.referral ul{display:none;}
.referral.hreferral:after{display:none}
}
@media screen and (max-width:900px) {
h1{font-size:18px}
.referral,
.referral:after,
.navigation{display:none;}
.mainpart{margin:28px 0 0 0;}
.mainpart .lftpart .botstr a{display:inline-block;margin:20px 0 0 20px;position:unset;text-align:center;width:97px}
.referral{height:auto;margin:30px auto 0;position:unset;width:80%;}
.referral ul{display:block;}
.mainpart .lftpart > ul > li > h2{display:none}
.mainpart .lftpart{margin:0 auto;width:90%;}
.mfBar{display:block;}
}
@media screen and (max-width:900px) {
.mainpart .lftpart{display:none}
.mainpart .rgtpart{margin:0 auto;width:90%;}
  .mainpart .rgtpart{margin-bottom:80px}
}
</style>
 <!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=UA-127031905-1"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'UA-127031905-1');
</script>

</head>
<body>
<?php if($login == "No" || $login == "" || $login == null) { ?>
 <?php if($error == "423") { ?><div class="msg err tac">The mobile number is not found</div><?php } ?>
<div class="loginpage tac">
	<h1><?php if($fetchtoday == "0") { ?>No<?php } else { echo $fetchtoday; }  ?> job alert</h1>
	<form method="POST" action="">
	<input type="text" name="username" placeholder="Enter your mobile number" /><br />
	<input type="submit" name="submit" value="View my job">
</form>
</div>
<?php } else if($login == "Yes") { ?>
<?php if($error == "505") { ?><div class="msg err tac">The mobile number already exists</div><?php } ?>
<?php if($success == "888") { ?><div class="msg succ tac">The mobile number successfully added</div><?php } ?>
<?php if($success == "788") { ?><div class="msg succ tac">New job has been posted</div><?php } ?>
<?php if($success == "323") { ?><div class="msg succ tac">Successfully deleted</div><?php } ?>
<?php if($success == "555") { ?><div class="msg succ tac">The mobile number successfully removed</div><?php } ?>
<?php if($success == "345") { ?><div class="msg succ tac">The mobile number successfully activated</div><?php } ?>
<?php if($fetchref == 0) { } else { ?>
<!-- Job popup -->
<div class="jobPopup">
	<span class="ti-close"></span>
	<form method="POST">
		<ul>
			<li><input type="text" name="title" placeholder="Title" required="required" /></li>
			<li><input type="text" name="qualification" placeholder="Qualification" /></li>
			<li><input type="text" name="experience" placeholder="Experience" /></li>
			<li><input type="text" name="year" placeholder="Passout years" /></li>
			<li><input type="text" name="tdate" placeholder="Test date" /></li>
			<li><input type="text" name="jlocation" placeholder="Job Location" /></li>
			<li><textarea name="description" placeholder="Description"></textarea></li>
			<li><input type="text" name="link" placeholder="Website URL" /></li>
			<li>
				<input type="submit" name="submit2" value="Submit" />
				<input type="reset" name="reset" value="Reset" />
			</li>
		</ul>
	</form>
</div>
<!-- Job Approve Popup -->
<div class="jobPopup">
	<span class="ti-close"></span>
	<form method="POST">
		<ul>
			<li><input type="text" name="title" placeholder="Title" required="required" /></li>
			<li><input type="text" name="qualification" placeholder="Qualification" /></li>
			<li><input type="text" name="experience" placeholder="Experience" /></li>
			<li><input type="text" name="year" placeholder="Passout years" /></li>
			<li><input type="text" name="tdate" placeholder="Test date" /></li>
			<li><input type="text" name="jlocation" placeholder="Job Location" /></li>
			<li><textarea name="description" placeholder="Description"></textarea></li>
			<li><input type="text" name="link" placeholder="Website URL" /></li>
			<li>
				<input type="submit" name="submit2" value="Submit" />
				<input type="reset" name="reset" value="Reset" />
			</li>
		</ul>
	</form>
</div>

<div class="referral mreferral">
	<ul>
		<li>Your Referral</li>
		<?php while($fetchref = mysqli_fetch_array($selectqueryref)) { ?>
		<li><?php echo $fetchref['username']; ?> <?php if($fetchref['status'] == null || $fetchref['status'] == "No" ) { ?><span class="sta">(Not approved)</span><?php } ?></li>
	<?php } ?>
	</ul>
</div>
<?php } ?>
<div class="wrapper">
	<div class="navigation"><h1 class="tac">Job Announcement</h1></div>	
	<div class="mainpart">
		<div class="container">
			<div class="lftpart">
				<ul>
					<li>
						<h2>Welcome <?php echo $username; ?></h2>
						<p>Total group members: 5<?php echo $fetchmembers; ?><br />Online: <?php echo $fetchonline; ?></p>
						<?php if($fetchtype['type'] == "admin") { ?>
						<ul class="othLnk">
							<li>New job
							</li>
							<li>Approve (<?php echo $fetchapprove; ?>)
								<?php if($fetchapprove != 0){ ?>
								<div class="appPopup">
									<i class="ti-close"></i>
									<ul>
										<?php while( $fetchapprove = mysqli_fetch_array($selectqueryapprove)) { ?>
										<li><?php echo $fetchapprove['username']; ?> <a href="reject-number.php?number=<?php echo $fetchapprove['id']; ?>" class="ti-close" onclick="return delNum()">&nbsp;</a><a href="approve-number.php?number=<?php echo $fetchapprove['id']; ?>" class="ti-check">&nbsp;</a></li>
									<?php } ?>
									</ul>
								</div>
							<?php } ?>
							</li>
						</ul>
					<?php } ?>
						<div class="botstr">
							<span>Add your friend</span>
							<div class="friPopup">
									<i class="ti-close"></i>
									<form method="POST" onsubmit="return validateform()">
									<input type="number" name="mobileno" placeholder="Enter your friend's mobile number" required="" id="ph">
									<input type="submit" name="submit1">
								</form>
								</div>
							<a href="signout.php">Signout</a>
						</div>
					</li>
					<li>
						<ul>
							<li>Important Links</li>
							<li>&raquo; <a href="https://docs.google.com/forms/d/e/1FAIpQLScfHFL9v66XD3XaJDeFWLeqOKAAcdbU_mAHUHnJK5sqhVRMRQ/viewform?usp=sf_link" target="_blank">Learn Stock & Earn Money</a></li>
                            <li>&raquo; <a href="https://resumebuild.com/resume/choose_templates/new" target="_blank">Resume Builder</a></li>
							<li>&raquo; <a href="https://www.wikihow.com/Face-an-Interview">How to face an interview</a></li>
							<li>&raquo; <a href="https://www.geeksforgeeks.org/" target="_blank">Learn & Practice</li>
							<li>&raquo; <a href="https://www.geeksforgeeks.org/tag/zoho/" target="_blank">Zoho Interview Experience</a></li>
							<li>&raquo; <a href="https://www.zohocorp.com/" target="_blank">Zoho Divisions</a>
							<li>&raquo; <a href="https://www.techieno.com/submit-your-article?sakjobpor" target="_blank">Submit your article</a>
                            <li>&raquo; <a href="http://www.tamilnadustatus.com/coronastatus/?sakjobpor" target="_blank">Tamilnadu Corona Status</a>
						</ul>
					</li>
				</ul>
			</div>
			<div class="rgtpart">
				<ul>
					<?php while($fetchjobs = mysqli_fetch_array($selectqueryjobs)) { ?>
					<li>
                      <div class="dateCont">Published Date: <?php echo $fetchjobs['date']; ?></div>
                      	<?php if($fetchtype['type'] == "admin") { ?><a href="delete-job.php?delete=<?php echo $fetchjobs['id'] ?>" class="delTxt" onclick="return delPlans()">Delete</a><?php } ?>

						<?php if($fetchjobs['title'] != null) { ?><h3><?php echo $fetchjobs['title']; ?></h3><?php } ?>
						<?php if($fetchjobs['qualification'] != null) { ?><p><strong>Qualification:</strong> <?php echo $fetchjobs['qualification']; ?></p><?php } ?>
						<?php if($fetchjobs['experience'] != null) { ?><p><strong>Experience:</strong> <?php echo $fetchjobs['experience']; ?></p><?php } ?>
						<?php if($fetchjobs['year'] != null) { ?><p><strong>Year of completion:</strong> <?php echo $fetchjobs['year']; ?></p><?php } ?>
						<?php if($fetchjobs['tdate'] != null) { ?><p><strong>Test Date:</strong> <?php echo $fetchjobs['tdate']; ?></p><?php } ?>
						<?php if($fetchjobs['jlocation'] != null) { ?><p><strong>Job Location:</strong> <?php echo $fetchjobs['jlocation']; ?></p><?php } ?>
						<?php if($fetchjobs['description'] != null) { ?><p><strong>Description:</strong><br /><?php echo $fetchjobs['description']; ?></p><?php } ?>
						<?php if($fetchjobs['link'] != null) { ?><a href="<?php echo $fetchjobs['link']; ?>" target="_blank"><strong>Apply</strong></a><?php } else { ?>
						<a href="javascript:void(0)"<?php if($fetchjobs['link'] == null) { ?>class="nolnk"<?php } ?>><strong>Apply</strong><span>Send your resume to sakthivel.raja@zohocorp.com<br /><strong>Note:</strong> Do not spread this email elsewhere</span></a><?php } ?>
					</li>
				<?php } ?>
				</ul>
			</div>
		</div>
	</div>
</div>
<div class="mfBar">
<ul>
	<li data-menu="job"></li>
	<li data-menu="hom"></li>
	<li data-menu="lin"></li>
	<li data-menu="ref"></li>
</ul>
</div>
<?php } else { ?>
	<h1 class="tac">Some error occured! <br />Please check your username.</h1>
<?php } ?>
<script type="text/javascript" src="js/jquery-3.6.0.min.js"></script>
<script type="text/javascript">
// Show apply text
$( ".nolnk" ).click(function() {
  $(".nolnk strong").hide();
  $(".nolnk span").show();
});
// Show/Hide popup for add new mobile
$(".mainpart .lftpart .botstr span").click(function() {
	$(".friPopup").slideDown(500);
    $(".friPopup input[name=mobileno]").focus();
});
$(".friPopup i").click(function() {
	$(".friPopup").slideUp(500);
});
// Referrral full view in small display
//$(".referral.mreferral").click(function() {
//	alert("1");
//	$(".referral").css({"height":"100%", "right":"1rem"});
//	$(".referral ul").show();
//	$(".referral").removeClass("mreferral");
//	$(".referral").addClass("hreferral");
//});
//$(".referral.hreferral").click(function() {
//	alert("2");
//	$(".referral").css({"height":"13px", "right":"1rem"});
//	$(".referral ul").hide();
//	$(".referral").removeClass("hreferral");
//	$(".referral").addClass("mreferral");
//});
$(".mfBar ul li").click(function() {
	var menu = $(this).attr("data-menu");
	if(menu == "job")
	{
		$(".lftpart").hide();
		$(".lftpart ul li:nth-child(1)").hide();
		$(".lftpart ul li:nth-child(2)").hide();
		$(".rgtpart").show();
		$(".referral").hide();
	}
	else if(menu == "hom")
	{
		$(".lftpart").show();
		$(".lftpart ul li:nth-child(1)").show();
		$(".lftpart ul li:nth-child(2)").hide();
		$(".rgtpart").hide();
		$(".referral").hide();
	}
	else if(menu == "lin")
	{
		$(".lftpart").show();
		$(".lftpart ul li:nth-child(1)").hide();
		$(".lftpart ul li:nth-child(2)").show();
		$(".rgtpart").hide();
		$(".referral").hide();
	}
	else if(menu == "ref")
	{
		$(".lftpart").hide();
		$(".lftpart ul li:nth-child(1)").hide();
		$(".lftpart ul li:nth-child(2)").hide();
		$(".rgtpart").hide();
		$(".referral").show();
	}
});
// Job popup
$(".othLnk > li:nth-child(1)").click(function() {
	$(".jobPopup").show();
});

// Close Job popup
$(".jobPopup span").click(function() {
	$(".jobPopup").hide();
});

$(".appPopup .ti-close").click(function() {
	$(".appPopup").hide();
});

function delPlans(){return confirm("Really delete?");}
function delNum(){return confirm("Really delete?");}
function validateform(){
  var phoneno = /^\d{10}$/;
  var ph = $("#ph").val();

  if((ph.match(phoneno)))
        {
      return true;
        }
      else
        {
        alert("Please enter valid 10 digit phone number");
        return false;
        }
}
</script>
<script type="text/javascript">
function hidemsg(){
  $(".msg").addClass("moveup");
}
setTimeout(hidemsg, 3000);
</script>
</body>
</html>
