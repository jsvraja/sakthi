<?php
//error_reporting(0);
  ob_start();
?>


<?php
$host = "localhost";
$uname = "sakthi_bday";
$pass = "Yla7X17Bqd";
$db = "sakthi_bday";
$cele = $_GET['celebrity'];
$enable = $_GET['birthday'];

$con = mysqli_connect($host, $uname, $pass);
mysqli_select_db($con, $db);
//mysqli_set_charset('utf8', $con);
 /* change character set to utf8 */
  if (!$con->set_charset("utf8")) {
  } else {
  }
// Check connection
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
  }
?>
<?php

$selectceln = "select * from `celebraties` where `alias` = '$cele' and `enable` = 'Yes'";
$selectqueryceln = mysqli_query($con, $selectceln);
$fetchceln = mysqli_fetch_array($selectqueryceln);

$selectcel = "select * from `celebraties` where `alias` = '$cele' and `enable` = 'Yes'";
$selectquerycel = mysqli_query($con, $selectcel);
$fetchcel = mysqli_num_rows($selectquerycel);

$selectqn = "select * from `questions` ORDER BY RAND() LIMIT 1";
$selectqueryqn = mysqli_query($con, $selectqn);
$fetchqn = mysqli_fetch_array($selectqueryqn);

$selectgf = "select * from `giftamount` where `cid` = '$cele'";
$selectquerygf = mysqli_query($con, $selectgf);
$fetchgf = mysqli_num_rows($selectquerygf);

mysqli_query('SET character_set_results=utf8');
mysqli_query('SET names=utf8');
mysqli_query('SET character_set_client=utf8');
mysqli_query('SET character_set_connection=utf8');
mysqli_query('SET character_set_results=utf8');
mysqli_query('SET collation_connection=utf8_general_ci');

function getUserIpAddr(){
    if(!empty($_SERVER['HTTP_CLIENT_IP'])){
        //ip from share internet
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    }elseif(!empty($_SERVER['HTTP_X_FORWARDED_FOR'])){
        //ip pass from proxy
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    }else{
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

$ipaddress = getUserIpAddr();
$dates = date("Y/m/d");

?>
<?php  header('Content-type: text/html; charset=UTF-8');   ?>
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html;charset=UTF-8">

  <title>Many many happy returns of the day <?php echo $fetchceln['name'];  ?> | <?php echo $fetchceln['name_tn'];  ?> </title>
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
.container{height:420px;margin:0 auto;padding:10px;position:relative;max-width:760px;}
.balloon{margin:0 auto;padding-top:30px;position: relative;max-width:738px;}
.balloon > div{background:rgba(182, 15, 97, 0.9);border-radius:0;border-radius:80% 80% 80% 80%;box-shadow:inset 17px 7px 10px rgba(182, 15, 97, 0.9);height:140px;margin:0 auto;padding:10px;position:absolute;transition:all .5s;width:104px;-webkit-transform-origin: bottom center;}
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
span{color:white;display:block;font-size:4.8em;position:relative;text-align:center;top:30px;width:100%;}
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
.wrap{background:#fff;display:none;height:100%;left:0;opacity:.5;filter: alpha(opacity=50);position:fixed;top:0;width:100%;z-index:99}
.bx{background:#fff;box-shadow:0 0 5px #ccc;display:none;left:35%;top:25px;max-width:500px;padding:5px;position:fixed;z-index:99999}
.bx img{width:100%}
.bx h3{color:#000;text-align:center}
.bx .mk{position:relative;}
.bx input[type="submit"]{background:#eed89c;border:none;cursor:pointer;height:200px;left:0;opacity:0;filter:alpha(opacity=0);position:absolute;top:0;transition:all .5s;width:104px}
.bx input[type="submit"]:hover{opacity:.5;filter:alpha(opacity=50);transition:all .5s}
.bx input[name="Submit1"]{left:66px;}
.bx input[name="Submit2"]{left:168px;top:0;width:94px}
.bx input[name="Submit3"]{left:263px;top:0;width:91px}
.bx input[name="Submit4"]{left:354px;top:0;}
.bx ul{margin:56px 20px 15px 20px;padding:0;}
.bx ul li{color:#000;font-size:14px;list-style:none;margin:0 0 5px;}
.bx ul li:nth-child(1){margin:0 0 15px 0;}
.bx ul li input[type="radio"]{float:left;margin:2px 10px 0 0;}
#timer{border:none;font-weight:bold;width:30px;}
.bx h3 span{color:#000;display:block;font-size:14px;margin:-20px 0 0 0;}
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
.balloon > div:nth-child(1){top:230px;}
.balloon > div:nth-child(6){left:inherit;right:0;top:230px;}
.cake{left:35%;}
.bx{left:19%;}
}
@media screen and (max-width:700px){
.balloon > div:nth-child(2){left:90px;}
.balloon > div:nth-child(3){left:217px}
.balloon > div:nth-child(4){left:336px}
.balloon > div:nth-child(5){left:460px}
.bx{left:16%;}
}
@media screen and (max-width:600px){
.cake{left:30%;}
.balloon > div:nth-child(1){left:10px;top:500px;}
.balloon > div:nth-child(2){left:10px;top:280px;}
.balloon > div:nth-child(3){left:120px;top:60px;}
.balloon > div:nth-child(4){left:336px;top:60px;}
.balloon > div:nth-child(5){right:40px;top:280px;}
.balloon > div:nth-child(6){right:10px;top:500px;}
.bx{left:10%;}
}
@media screen and (max-width:500px){
.balloon > div{filter:alpha(opacity=30);opacity:.3;}
.balloon > div:nth-child(1),
.balloon > div:nth-child(2){left:-40px;}
.balloon > div:nth-child(3){left:40px;}
.balloon > div:nth-child(4){left:195px;}
.balloon > div:nth-child(5),
.balloon > div:nth-child(6){left:inherit;right:-40px;}
.cake{left:20%;}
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
<?php if($fetchcel == "0") { ?>
<h1 class="tac">Please check another date!</h1>

<?php
}
else
{
  while($fetchcel = mysqli_fetch_array($selectquerycel)) {
?>
<!-- Popup -->
<div class="wrap">
</div>
<div class="bx">
    <form method="post" action="bday-surprise.php?celebrity=<?php echo $fetchcel['alias']; ?>">
    <?php if($fetchgf >= 3) { } else { ?>
    <h3>Help <?php echo $fetchceln['name']; ?> to get 500 Rs Gift amount
    <span><input type="text" name="timer" id="timer" readonly /> time to get gift amount</span>
    </h3>
    <ul>
        <li><?php echo $fetchqn['question']; ?></li>
        <li><input type="radio" name="qns" id="a1" value="<?php echo $fetchqn['ans1']; ?>"><label for="a1"><?php echo $fetchqn['ans1']; ?></label></li>
        <li><input type="radio" name="qns" id="a2" value="<?php echo $fetchqn['ans2']; ?>"><label for="a2"><?php echo $fetchqn['ans2']; ?></label></li>
        <li><input type="radio" name="qns" id="a3" value="<?php echo $fetchqn['ans3']; ?>"><label for="a3"><?php echo $fetchqn['ans3']; ?></label></li>
        <li><input type="radio" name="qns" id="a4" value="<?php echo $fetchqn['ans4']; ?>"><label for="a4"><?php echo $fetchqn['ans4']; ?></label></li>
        <?php if(($fetchqn['ans5']) == "") { } else { ?><li><input type="radio" name="qns" id="a5" value="<?php echo $fetchqn['ans5']; ?>"><label for="a5"><?php echo $fetchqn['ans5']; ?></label></li><?php } ?>
        <?php if(($fetchqn['ans6']) == "") { } else { ?><li><input type="radio" name="qns" id="a6" value="<?php echo $fetchqn['ans6']; ?>"><label for="a6"><?php echo $fetchqn['ans6']; ?></label></li><?php } ?>
    </ul>
    <?php } ?>
    <h3>Choose the image for <?php echo $fetchcel['name']; ?>.</h3>
    
    <div class="mk">
      <img src="images/monkey.png">
      <input type="hidden" name="ipaddress" value="<?php echo $ipaddress; ?>" readonly />
      <input type="hidden" name="id" value="<?php echo $fetchqn['id']; ?>" />
      <input type="hidden" name="dates" value="<?php echo $dates; ?>" readonly />
      <input type="submit" name="Submit1" value=" " />
      <input type="submit" name="Submit2" value=" " />
      <input type="submit" name="Submit3" value=" " />
      <input type="submit" name="Submit4" value=" " />
    </div>
    </form>
  </div>
 <!-- End -->
<style type="text/css">
.icing:before{background:url(images/<?php echo $fetchcel['imgname']; ?>) no-repeat;background-size:100% 100%;border-radius:50%;box-shadow:0 0 4px #f6efe3, 0 0 4px #f6efe3, 0 0 4px #f6efe3;bottom:6px;content:"";filter:alpha(opacity=40);left:5px;opacity:.4;position:absolute;right:5px;top:4px;z-index:1;}
</style>
<div class="cake">
    <div class="plate"></div>
    <div class="layer layer-bottom"></div>
    <div class="layer layer-middle"></div>
    <div class="layer layer-top"></div>
    <div class="icing"></div>
    <div class="drip drip1"></div>
    <div class="drip drip2"></div>
    <div class="drip drip3"></div>
    <div class="candle">
        <div class="flame"></div>
    </div>
</div>

 <link href="https://fonts.googleapis.com/css?family=Wendy+One" rel="stylesheet" type="text/css">
        <div class="container">
            <div class="balloon">
                <div><span>☺</span>
                </div>
                <div><span>B</span>
                </div>
                <div><span>D</span>
                </div>
                <div><span>A</span>
                </div>
                <div><span>Y</span>
                </div>
                <div><span>!</span>
                </div>
            </div>
             <h1><?php echo $fetchcel['name'] ?><span class="but">Give up</span></h1>
            
        </div>
<?php } } ?>
 <script src='js/jquery-3.4.1.min.js'></script>
 <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery-cookie/1.4.1/jquery.cookie.min.js"></script>
 <script type="text/javascript">
   $( "h1 span.but" ).click(function() {
      $(".wrap").show();
      $(".bx").show();
      if($.cookie("xjuakdfninjafajknfjanfjaknfakj") == "sakthivelraja.com")
      {
          $(".bx ul").hide();
          $(".bx h3:nth-child(1)").hide();
          
      } else {
        var timer2 = "0:20";
var interval = setInterval(function() {


  var timer = timer2.split(':');
  //by parsing integer, I avoid all extra string processing
  var minutes = parseInt(timer[0], 10);
  var seconds = parseInt(timer[1], 10);
  --seconds;
  minutes = (seconds < 0) ? --minutes : minutes;
  if (minutes < 0) clearInterval(interval);
  seconds = (seconds < 0) ? 59 : seconds;
  seconds = (seconds < 10) ? '0' + seconds : seconds;
  //minutes = (minutes < 10) ?  minutes : minutes;
  if(seconds == "00")
  {
      $(".bx ul").slideUp(500);
      $(".bx h3:nth-child(1)").slideUp(500);
      $("#timer").remove();
  }
  $.cookie("xjuakdfninjafajknfjanfjaknfakj", "sakthivelraja.com")
  
  $('#timer').val(minutes + ':' + seconds);
  timer2 = minutes + ':' + seconds;
}, 1000);
}
  });
 </script>
</body>
</html>