<?php
include("dbconnect.php");

if(isset($_POST['email'])){

    $email = $_POST['email'];

    $query = "SELECT user_id FROM users WHERE email=?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s",$email);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0){
        echo "exists";
    }else{
        echo "not_found";
    }

}
?>