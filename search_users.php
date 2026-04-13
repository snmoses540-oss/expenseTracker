<?php
require_once 'dbconnect.php';

$search = isset($_GET['q']) ? '%' . $_GET['q'] . '%' : '%';

$query = "
    SELECT u.*, r.role_name, t.tier_name 
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    JOIN subscription_tiers t ON u.tier_id = t.tier_id
    WHERE u.username LIKE ? OR u.email LIKE ? OR t.tier_name LIKE ?
    LIMIT 10
";
$stmt = $conn->prepare($query);
$stmt->bind_param("sss", $search, $search, $search);
$stmt->execute();
$result = $stmt->get_result();
?>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Role</th>
            <th>Tier</th>
            <th>Status</th>
            <th>Joined</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php while($user = $result->fetch_assoc()): 
            $statusClass = '';
            if($user['subscription_status'] == 'ACTIVE') $statusClass = 'status-active';
            elseif($user['subscription_status'] == 'EXPIRED') $statusClass = 'status-expired';
            else $statusClass = 'status-pending';
        ?>
        <tr>
            <td>#<?php echo $user['user_id']; ?></td>
            <td><?php echo htmlspecialchars($user['username']); ?></td>
            <td><?php echo htmlspecialchars($user['email']); ?></td>
            <td><?php echo $user['role_name']; ?></td>
            <td><?php echo $user['tier_name']; ?></td>
            <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $user['subscription_status']; ?></span></td>
            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
            <td>
                <a href="#" class="edit-link" onclick="editUser(<?php echo $user['user_id']; ?>)">
                    <i class="fas fa-edit"></i>
                </a>
                <a href="#" class="action-link" onclick="deleteUser(<?php echo $user['user_id']; ?>)">
                    <i class="fas fa-trash"></i>
                </a>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>