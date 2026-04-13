<?php
session_start();
include("dbconnect.php");

$user_id = $_SESSION['user_id'];

$query = "
SELECT e.expense_id, e.amount, e.description, e.expense_date, c.name AS category
FROM expenses e
JOIN categories c ON e.category_id = c.category_id
WHERE e.user_id='$user_id'
ORDER BY e.expense_date DESC
LIMIT 10
";

$result = mysqli_query($conn,$query);

$expenses = [];

while($row = mysqli_fetch_assoc($result)){
$expenses[] = $row;
}

echo json_encode($expenses);