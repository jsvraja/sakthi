<?php
error_reporting(0);
ob_start();
?>
<?php
$host = "localhost";
$uname = "sakthi_bday";
$pass = "Yla7X17Bqd";
$db = "sakthi_bday";
$cele = $_GET['celebrity'];

$con = mysqli_connect($host, $uname, $pass);
mysqli_select_db($con, $db);

  if (!$con->set_charset("utf8")) {
  } else {
  }
// Check connection
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
  }
?>

<?php
mysqli_query('SET character_set_results=utf8');
mysqli_query('SET names=utf8');
mysqli_query('SET character_set_client=utf8');
mysqli_query('SET character_set_connection=utf8');
mysqli_query('SET character_set_results=utf8');
mysqli_query('SET collation_connection=utf8_general_ci');
$ipaddress = $_POST['ipaddress'];
$dates = $_POST['dates'];
$selectip = "select * from `monkeysurprise` where `ipaddress` = '$ipaddress' and `celebrity` = '$cele'";
$selectqueryip = mysqli_query($con, $selectip);
$fetchip = mysqli_num_rows($selectqueryip);

$selectsta = "select * from `giftamount` where `result` = 'Win' and `cid` = '$cele'";
$selectquerysta = mysqli_query($con, $selectsta);
$fetchsta = mysqli_num_rows($selectquerysta);

$selectloss = "select * from `giftamount` where `result` = 'Loss' and `cid` = '$cele'";
$selectqueryloss = mysqli_query($con, $selectloss);
$fetchloss = mysqli_num_rows($selectqueryloss);

if($fetchip == "1")
{
    
}
else
{
if(isset($_POST['Submit1']))
  {
    $qns = $_POST['qns'];
    $csid - $_POST['id'];
    
    $selectid = "select *  from `questions` where `cans` = '$qns'";
    $selectqueryid = mysqli_query($con, $selectid);
    $fetchid = mysqli_num_rows($selectqueryid);
    
    if($fetchid == "0")
    {
        $resu = "Loss";
    }
    else if($fetchid == "1")
    {
        $resu = "Win";
    }
    else
    {
        $resu = "Loss";
    }
    
    $insert1 = "insert into giftamount(`cid`, `result`, `ipaddress`) values ('$cele', '$resu', '$ipaddress')";
    $insertquery1 = mysqli_query($con, $insert1);
    
    $insert = "insert into monkeysurprise(`dates`, `celebrity`, `result`, `ipaddress`) values ('$dates', '$cele', 'Monkey1', '$ipaddress')";
    $insertquery = mysqli_query($con, $insert);
  }
  if(isset($_POST['Submit2']))
  {
     $qns = $_POST['qns'];
    $csid - $_POST['id'];
    
    $selectid = "select *  from `questions` where `cans` = '$qns'";
    $selectqueryid = mysqli_query($con, $selectid);
    $fetchid = mysqli_num_rows($selectqueryid);
    
    if($fetchid == "0")
    {
        $resu = "Loss";
    }
    else if($fetchid == "1")
    {
        $resu = "Win";
    }
    else
    {
        $resu = "Loss";
    }
    
    $insert1 = "insert into giftamount(`cid`, `result`, `ipaddress`) values ('$cele', '$resu', '$ipaddress')";
    $insertquery1 = mysqli_query($con, $insert1);
    
    $insert = "insert into monkeysurprise(`dates`, `celebrity`, `result`, `ipaddress`) values ('$dates', '$cele', 'Monkey2', '$ipaddress')";
    $insertquery = mysqli_query($con, $insert);
  }
  if(isset($_POST['Submit3']))
  {
     $qns = $_POST['qns'];
    $csid - $_POST['id'];
    
    $selectid = "select *  from `questions` where `cans` = '$qns'";
    $selectqueryid = mysqli_query($con, $selectid);
    $fetchid = mysqli_num_rows($selectqueryid);
    
    if($fetchid == "0")
    {
        $resu = "Loss";
    }
    else if($fetchid == "1")
    {
        $resu = "Win";
    }
    else
    {
        $resu = "Loss";
    }
    
    $insert1 = "insert into giftamount(`cid`, `result`, `ipaddress`) values ('$cele', '$resu', '$ipaddress')";
    $insertquery1 = mysqli_query($con, $insert1);
    $insert = "insert into monkeysurprise(`dates`, `celebrity`, `result`, `ipaddress`) values ('$dates', '$cele', 'Monkey3', '$ipaddress')";
    $insertquery = mysqli_query($con, $insert);
  }
  if(isset($_POST['Submit4']))
  {
      $qns = $_POST['qns'];
    $csid - $_POST['id'];
    
    $selectid = "select *  from `questions` where `cans` = '$qns'";
    $selectqueryid = mysqli_query($con, $selectid);
    $fetchid = mysqli_num_rows($selectqueryid);
    
    if($fetchid == "0")
    {
        $resu = "Loss";
    }
    else if($fetchid == "1")
    {
        $resu = "Win";
    }
    else
    {
        $resu = "Loss";
    }
    
    $insert1 = "insert into giftamount(`cid`, `result`, `ipaddress`) values ('$cele', '$resu', '$ipaddress')";
    $insertquery1 = mysqli_query($con, $insert1);
    $insert = "insert into monkeysurprise(`dates`, `celebrity`, `result`, `ipaddress`) values ('$dates', '$cele', 'Monkey4', '$ipaddress')";
    $insertquery = mysqli_query($con, $insert);
  }
}

$selectcel = "select * from `celebraties` where `alias` = '$cele' and `enable` = 'Yes'";
$selectquerycel = mysqli_query($con, $selectcel);
$fetchcel = mysqli_num_rows($selectquerycel);

?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">

  <title>Many many happy returns of the day <?php echo $fetchcel['name'];  ?> | <?php echo $fetchcel['name_tn'];  ?> </title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/normalize.min.css">
  <style type="text/css">
 body{background-image:-webkit-gradient(radial, 50% 50%, 0, 50% 50%, 100, color-stop(0%, #374566), color-stop(100%, #010203));
background-image:-webkit-radial-gradient(#374566, #010203);background-image:-moz-radial-gradient(#374566, #010203);background-image:-o-radial-gradient(#374566, #010203);background-image:radial-gradient(#374566, #010203);}
.cake{height:200px;left:42%;margin-top:220px;position:absolute;top:50%;width:250px;}
.plate{background-color:#ccc;border-radius:50%;box-shadow:0 2px 0 #b3b3b3, 0 4px 0 #b3b3b3, 0 5px 40px rgba(0, 0, 0, 0.5);bottom:-10px;height:110px;left:-10px;position:absolute;width:270px;}
.cake > *{position:absolute;}
.layer{background-color:#553c13;border-radius:50%;display:block;height:100px;position:absolute;width:250px;
box-shadow: 0 2px 0px #6a4b18, 0 4px 0px #33240b, 0 6px 0px #32230b, 0 8px 0px #31230b, 0 10px 0px #30220b, 0 12px 0px #2f220b, 0 14px 0px #2f210a, 0 16px 0px #2e200a, 0 18px 0px #2d200a, 0 20px 0px #2c1f0a, 0 22px 0px #2b1f0a, 0 24px 0px #2a1e09, 0 26px 0px #2a1d09, 0 28px 0px #291d09, 0 30px 0px #281c09;}
.layer-top{top:0px;}
.layer-middle{top:33px;}
.layer-bottom{top:66px;}
.icing{background-color:#f0e4d0;border-radius:50%;height:90px;left:5px;top:2px;width:240px;}

.drip{background-color:#f0e4d0;border-bottom-left-radius:25px;border-bottom-right-radius:25px;display:block;height:60px;width:50px;}
.drip1{height:48px;left:5px;top:53px;transform:skewY(15deg);width:40px;}
.drip2{left:181px;top:69px;transform:skewY(-15deg);}
.drip3{border-bottom-left-radius:40px;border-bottom-right-radius:40px;left:90px;top:54px;width:80px;}
.candle{background-color:#7B020B;border-radius:8px / 4px;left:50%;height:50px;margin-left:-8px;top:-20px;width:16px;z-index:10;}
.candle:before{background-color:#ad030f;border-radius:50%;content:"";height:8px;left:0;position:absolute;top:0;width:16px;}
.flame{animation:flicker 1s ease-in-out alternate infinite;background-color:orange;border-radius:10px 10px 10px 10px / 25px 25px 10px 10px;box-shadow:0 0 10px rgba(255, 165, 0, 0.5), 0 0 20px rgba(255, 165, 0, 0.5), 0 0 60px rgba(255, 165, 0, 0.5), 0 0 80px rgba(255, 165, 0, 0.5);height:35px;left:50%;margin-left:-7.5px;position:absolute;top:-34px;transform-origin:50% 90%;width:15px;z-index:10;}
.celebrity{float:left;margin:120px 0 0 91px;width:70px;z-index:9}
.celebrity img{border-radius:100px;width:100%;}
@keyframes flicker {
0%{box-shadow:0 0 10px rgba(255, 165, 0, 0.2), 0 0 20px rgba(255, 165, 0, 0.2), 0 0 60px rgba(255, 165, 0, 0.2), 0 0 80px rgba(255, 165, 0, 0.2);transform:skewX(5deg);}
25%{box-shadow:0 0 10px rgba(255, 165, 0, 0.5), 0 0 20px rgba(255, 165, 0, 0.5), 0 0 60px rgba(255, 165, 0, 0.5), 0 0 80px rgba(255, 165, 0, 0.5);transform: skewX(-5deg);}
50%{box-shadow: 0 0 10px rgba(255, 165, 0, 0.3), 0 0 20px rgba(255, 165, 0, 0.3), 0 0 60px rgba(255, 165, 0, 0.3), 0 0 80px rgba(255, 165, 0, 0.3);transform:skewX(10deg);}
75%{box-shadow:0 0 10px rgba(255, 165, 0, 0.4), 0 0 20px rgba(255, 165, 0, 0.4), 0 0 60px rgba(255, 165, 0, 0.4), 0 0 80px rgba(255, 165, 0, 0.4);transform:skewX(-10deg);}
100%{box-shadow:0 0 10px rgba(255, 165, 0, 0.5), 0 0 20px rgba(255, 165, 0, 0.5), 0 0 60px rgba(255, 165, 0, 0.5), 0 0 80px rgba(255, 165, 0, 0.5);transform:skewX(5deg);}
}
span{text-transform:uppercase;}
.container{height:420px;margin:0 auto;padding:10px;position:relative;width:800px;}
.balloon{margin:0 auto;padding-top:30px;position: relative;width:738px;}
.balloon > div{background:rgba(182, 15, 97, 0.9);border-radius:0;border-radius:80% 80% 80% 80%;box-shadow:inset 17px 7px 10px rgba(182, 15, 97, 0.9);height:140px;margin:0 auto;padding:10px;position:absolute;width:104px;-webkit-transform-origin: bottom center;}
.balloon > div:nth-child(1){background:rgba(182, 15, 97, 0.9);box-shadow:inset 10px 10px 10px rgba(135, 11, 72, 0.9);left: 0;-webkit-animation:balloon1 6s ease-in-out infinite;-moz-animation:balloon1 6s ease-in-out infinite;-o-animation:balloon1 6s ease-in-out infinite;animation:balloon1 6s ease-in-out infinite;}
.balloon > div:nth-child(1):before{color:rgba(182, 15, 97, 0.9);}
.balloon > div:nth-child(2){background:rgba(242, 112, 45, 0.9);box-shadow:inset 10px 10px 10px rgba(222, 85, 14, 0.9);left:120px;-webkit-animation:balloon2 6s ease-in-out infinite;-moz-animation:balloon2 6s ease-in-out infinite;-o-animation:balloon2 6s ease-in-out infinite;animation:balloon2 6s ease-in-out infinite;}
.balloon > div:nth-child(2):before{color:rgba(242, 112, 45, 0.9);}
.balloon > div:nth-child(3){background:rgba(45, 181, 167, 0.9);box-shadow:inset 10px 10px 10px rgba(35, 140, 129, 0.9);left:240px;-webkit-animation:balloon4 6s ease-in-out infinite;-moz-animation:balloon4 6s ease-in-out infinite;-o-animation:balloon4 6s ease-in-out infinite;animation:balloon4 6s ease-in-out infinite;}
.balloon > div:nth-child(3):before{color:rgba(45, 181, 167, 0.9);}
.balloon > div:nth-child(4){background:rgba(190, 61, 244, 0.9);box-shadow:inset 10px 10px 10px rgba(173, 14, 240, 0.9);left:360px;-webkit-animation:balloon1 5s ease-in-out infinite;-moz-animation:balloon1 5s ease-in-out infinite;-o-animation:balloon1 5s ease-in-out infinite;animation:balloon1 5s ease-in-out infinite;}
.balloon > div:nth-child(4):before{color:rgba(190, 61, 244, 0.9);}
.balloon > div:nth-child(5){background:rgba(180, 224, 67, 0.9);box-shadow:inset 10px 10px 10px rgba(158, 206, 34, 0.9);left:480px;-webkit-animation:balloon3 5s ease-in-out infinite;-moz-animation:balloon3 5s ease-in-out infinite;-o-animation: balloon3 5s ease-in-out infinite;animation:balloon3 5s ease-in-out infinite;}
.balloon > div:nth-child(5):before{color:rgba(180, 224, 67, 0.9);}
 .balloon > div:nth-child(6){background:rgba(242, 194, 58, 0.9);box-shadow:inset 10px 10px 10px rgba(234, 177, 15, 0.9);left:600px;-webkit-animation:balloon2 3s ease-in-out infinite;-moz-animation:balloon2 3s ease-in-out infinite;-o-animation:balloon2 3s ease-in-out infinite;animation:balloon2 3s ease-in-out infinite;}
.balloon > div:nth-child(6):before{color:rgba(242, 194, 58, 0.9);}
.balloon > div:before{bottom:-11px;color:rgba(182, 15, 97, 0.9);content:"▲";font-size:1em;left:52px;position:absolute;}
span{color:white;font-size:4.8em;position:relative;top:30px;}
            /*BALLOON 1 4*/
@-webkit-keyframes balloon1{
0%, 100%{-webkit-transform:translateY(0) rotate(-6deg);}
50%{-webkit-transform:translateY(-20px) rotate(8deg);}
}
@-moz-keyframes balloon1{
0%, 100%{-moz-transform:translateY(0) rotate(-6deg);}
50%{-moz-transform:translateY(-20px) rotate(8deg);}
}
@-o-keyframes balloon1{
0%, 100%{-o-transform:translateY(0) rotate(-6deg);}
50%{-o-transform:translateY(-20px) rotate(8deg);}
}
@keyframes balloon1{
0%, 100%{transform:translateY(0) rotate(-6deg);}
50%{transform:translateY(-20px) rotate(8deg);}
}
/* BAllOON 2 5*/
@-webkit-keyframes balloon2{
0%, 100%{-webkit-transform:translateY(0) rotate(6deg);}
50%{-webkit-transform:translateY(-30px) rotate(-8deg);}
}
@-moz-keyframes balloon2{
0%, 100%{-moz-transform:translateY(0) rotate(6deg);}
50%{-moz-transform:translateY(-30px) rotate(-8deg);}
}
@-o-keyframes balloon2{
0%, 100%{-o-transform:translateY(0) rotate(6deg);}
50%{-o-transform: translateY(-30px) rotate(-8deg);}
}
@keyframes balloon2{
0%, 100%{transform:translateY(0) rotate(6deg);}
50%{transform:translateY(-30px) rotate(-8deg);}
}
/* BAllOON 0*/
@-webkit-keyframes balloon3{
0%, 100%{-webkit-transform:translate(0, -10px) rotate(6deg);}
50%{-webkit-transform:translate(-20px, 30px) rotate(-8deg);}
}
@-moz-keyframes balloon3{
0%, 100%{-moz-transform:translate(0, -10px) rotate(6deg);}
50%{-moz-transform:translate(-20px, 30px) rotate(-8deg);}
}
@-o-keyframes balloon3{
0%, 100%{-o-transform:translate(0, -10px) rotate(6deg);}
50%{-o-transform:translate(-20px, 30px) rotate(-8deg);}
}
@keyframes balloon3{
0%, 100%{transform:translate(0, -10px) rotate(6deg);}
50%{transform:translate(-20px, 30px) rotate(-8deg);}
}
/* BAllOON 3*/
@-webkit-keyframes balloon4{
0%, 100%{-webkit-transform:translate(10px, -10px) rotate(-8deg);}
50%{-webkit-transform:translate(-15px, 20px) rotate(10deg);}
}
@-moz-keyframes balloon4{
0%, 100%{-moz-transform:translate(10px, -10px) rotate(-8deg);}
50%{-moz-transform:translate(-15px, 10px) rotate(10deg);}
}
@-o-keyframes balloon4{
0%, 100%{-o-transform:translate(10px, -10px) rotate(-8deg);}
50%{-o-transform:translate(-15px, 10px) rotate(10deg);}
}
@keyframes balloon4{
0%, 100%{transform:translate(10px, -10px) rotate(-8deg);}
50%{transform:translate(-15px, 10px) rotate(10deg);}
}
h1{color:white;font-size:3.5em;position:relative;text-align:center;top:200px;}
h1 span{background-color:#ad35e3;color:#fff;cursor:pointer;display:block;font-size:18px;margin:30px auto 0;padding:10px 20px;width: 200px;}
.wrap{background:#fff;height:100%;left:0;opacity:.5;filter: alpha(opacity=50);position:fixed;top:0;width:100%;z-index:99}
.bx{background:#fff;box-shadow:0 0 5px #ccc;left:35%;top:50px;max-width:500px;padding:5px;position:fixed;z-index:99999}
.bx img{width:100%}
h2{color:#000;text-align:center;}
.bx h3{color:#000;text-align:center}
.bx .mk{position:relative;}
.bx span{box-shadow:3px 3px 4px #000;color:#000;font-size:34px;padding:3px 0;position:absolute;text-align:center;top:140px;}
.bx span.txt1{background:#a6125c;color:#fff;left:60px;width:90px}
.bx span.txt2{background:#dc662b;color:#fff;left:150px;width:87px}
.bx span.txt3{background:#2ba69b;color:#fff;left:237px;width:82px}
.bx span.txt4{background:#ae3be1;color:#fff;left:319px;width:90px}
@media screen and (max-width:1200px){
.bx{left:32%;}
}
@media screen and (max-width:1000px){
.bx{left:28%;}
}
@media screen and (max-width:1000px){
.bx{left:24%;}
}
@media screen and (max-width:800px){
.bx{left:19%;}
}
@media screen and (max-width:700px){
.bx{left:16%;}
}
@media screen and (max-width:600px){
.bx{left:10%;}
}
@media screen and (max-width:500px){
.bx{left:3%;}
}
@media screen and (max-width:450px){
.bx{left:0;width:450px;}
}
</style>
<script src="js/prefixfree.min.js"></script>
<!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=UA-127031905-1"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'UA-127031905-1');
</script>
</head>
<body style="color:#fff;">
<?php while($fetchcel = mysqli_fetch_array($selectquerycel)) { ?> 
<?php
$alias = $fetchcel['alias'];
echo " ";
$selectcel1 = "select * from `monkeysurprise` where `celebrity` = '$alias' and `result` = 'Monkey1'";
$selectquerycel1 = mysqli_query($con, $selectcel1);
$fetchcel1 = mysqli_num_rows($selectquerycel1);

$selectcel2 = "select * from `monkeysurprise` where `celebrity` = '$alias' and `result` = 'Monkey2'";
$selectquerycel2 = mysqli_query($con, $selectcel2);
$fetchcel2 = mysqli_num_rows($selectquerycel2);

$selectcel3 = "select * from `monkeysurprise` where `celebrity` = '$alias' and `result` = 'Monkey3'";
$selectquerycel3 = mysqli_query($con, $selectcel3);
$fetchcel3 = mysqli_num_rows($selectquerycel3);

$selectcel4 = "select * from `monkeysurprise` where `celebrity` = '$alias' and `result` = 'Monkey4'";
$selectquerycel4 = mysqli_query($con, $selectcel4);
$fetchcel4 = mysqli_num_rows($selectquerycel4);

?>
<div class="bx">
    <?php if($fetchsta >= 1) { ?>
    <h2><?php echo $fetchcel['name']; ?> wins 500 Rs gift amount</h2>
    <?php } ?>
    <?php if($fetchloss >= 3) { ?>
    <h2><?php echo $fetchcel['name']; ?> losts 500 Rs gift amount</h2>
    <?php } ?>
    <h3>&#129315 We believe that <?php echo $fetchcel['name']; ?> will make a way &#129315 </h3>
    <div class="mk">
      <img src="images/monkey.png">
      <span class="txt1"><?php echo $fetchcel1; ?></span>
      <span class="txt2"><?php echo $fetchcel2; ?></span>
      <span class="txt3"><?php echo $fetchcel3; ?></span>
      <span class="txt4"><?php echo $fetchcel4; ?></span>
    </div>
  </div>  
<?php } ?>
<script type="text/javascript">
//function pageRedirect() {
 //       window.location.replace("http://sakthivelraja.com/tools/birthday/bday-wishes.php?celebrity=6326");
 //   }      
  //  setTimeout("pageRedirect()", 5000);
</script>
</body>
</html>