<?php
if(isset($_REQUEST))
{
$name = $_POST['name'];
$email = $_POST['email'];
$message = $_POST['message'];

$to = "jsvking@gmail.com";
$subject = "Contact from sakthivel.raja.com website";
$txt = "<strong>Contact</strong><br /><br />Name: ".$name."<br />Email: ".$email."<br />Message: ".$message;
$headers = "MIME-Version: 1.0" . "\r\n";
$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
$headers .= "From: ". $email . "\r\n";

mail($to,$subject,$txt,$headers);
$res="Data Inserted Successfully:";
 echo json_encode($res);
}
?>