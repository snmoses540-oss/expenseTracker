<?php
include("dbconnect.php");

$query = "
    SELECT activity_logs.*, users.username
    FROM activity_logs
    JOIN users ON users.user_id = activity_logs.user_id
    ORDER BY created_at DESC
    LIMIT 5
";
$result = mysqli_query($conn, $query);

while($row = mysqli_fetch_assoc($result)):
?>
<tr>
    <td><?php echo htmlspecialchars($row['username']); ?></td>
    <td><?php echo htmlspecialchars($row['action']); ?></td>
    <td><?php echo date('M d, H:i', strtotime($row['created_at'])); ?></td>
</tr>
<?php endwhile; ?>