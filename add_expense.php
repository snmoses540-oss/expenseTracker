<?php
session_start();
include("dbconnect.php");

$user_id = $_SESSION['user_id'];

$date = $_POST['date'];
$category = $_POST['category'];
$description = $_POST['description'];
$amount = $_POST['amount'];

$receiptPath = NULL;

if(isset($_FILES['receipt']) && $_FILES['receipt']['error'] == 0){

$folder = "uploads/";
if(!is_dir($folder)){
mkdir($folder,0777,true);
}

$filename = time() . "_" . $_FILES['receipt']['name'];
$target = $folder . $filename;

move_uploaded_file($_FILES['receipt']['tmp_name'],$target);

$receiptPath = $target;

}

$query = "INSERT INTO expenses 
(user_id,expense_date,category,description,amount,receipt)
VALUES ('$user_id','$date','$category','$description','$amount','$receiptPath')";

mysqli_query($conn,$query);

echo "Expense added successfully!";

$notificationMessage = "New expense of $" . $amount . " added under " . $category;

$notifyQuery = "INSERT INTO notifications (user_id, message) 
VALUES ('$user_id', '$notificationMessage')";

mysqli_query($conn, $notifyQuery);
?>