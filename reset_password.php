<?php

$conn = new mysqli("localhost","root","","expense_tracker");

$message="";
$loading=false;

if(isset($_POST['password'])){

$password=$_POST['password'];
$confirm=$_POST['confirm'];
$token=$_POST['token'];

if($password!==$confirm){
$message="<p class='error'>Passwords do not match.</p>";
}
elseif(strlen($password)<8){
$message="<p class='error'>Password must be at least 8 characters.</p>";
}
else{

$stmt=$conn->prepare("SELECT user_id FROM users WHERE reset_token=? AND token_expiry > NOW()");
$stmt->bind_param("s",$token);
$stmt->execute();
$result=$stmt->get_result();

if($result->num_rows>0){

$hash=password_hash($password,PASSWORD_DEFAULT);

$stmt2=$conn->prepare("UPDATE users SET password_hash=?, reset_token=NULL, token_expiry=NULL WHERE reset_token=?");
$stmt2->bind_param("ss",$hash,$token);
$stmt2->execute();

$loading=true;

}

else{
$message="<p class='error'>Invalid or expired reset link.</p>";
}

}

}

$token=$_GET['token'] ?? "";

?>

<?php if($loading): ?>

<script>

document.body.innerHTML="<h2 style='text-align:center'>Resetting your password, please be patient...</h2>";

setTimeout(function(){

document.body.innerHTML="<h2 style='text-align:center;color:green'>
Password has been changed successfully. Please login now!
</h2>";

setTimeout(function(){
window.location.href="login.php";
},3000);

},2000);

</script>

<?php else: ?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Password - Expense Tracker</title>

<!-- Favicon -->
<link rel="icon" type="image/png" href="images/favicon/favicon.avif">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
body{
font-family:"Segoe UI",Arial,sans-serif;
margin:0;
background:#f9fafc;
display:flex;
justify-content:center;
align-items:center;
height:100vh;
}

.reset-container{
background:white;
padding:30px;
border-radius:10px;
box-shadow:0 6px 12px rgba(0,0,0,0.1);
width:100%;
max-width:400px;
text-align:center;
}

.reset-container h1{
color:#004aad;
margin-bottom:20px;
}

.form-group{
margin-bottom:15px;
text-align:left;
}

.form-group label{
display:block;
margin-bottom:5px;
font-weight:bold;
}

.form-group input{
width:100%;
padding:10px;
border-radius:6px;
border:1px solid #ccc;
}

.reset-btn{
width:100%;
padding:12px;
background:#004aad;
color:white;
border:none;
border-radius:6px;
font-size:1rem;
cursor:pointer;
}

.reset-btn:hover{
background:#0078d7;
}

.message{
margin-top:10px;
color:green;
}

.error{
margin-top:10px;
color:red;
}
</style>
</head>

<body>

<div class="reset-container">

<h1>Reset Your Password</h1>
<p>Please enter your new password below.</p>

<form method="POST">

<input type="hidden" name="token" value="<?php echo $token; ?>">

<label>New Password</label>
<input type="password" name="password" required>

<label>Confirm Password</label>
<input type="password" name="confirm" required>

<button type="submit">Reset Password</button>

</form>

<?php echo $message; ?>

<?php endif; ?>
</div>

</body>
</html>