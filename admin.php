<?php
require_once 'config.php';

// Check if admin is logged in, if not redirect to admin_login.php
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    header('Location: admin_login.php');
    exit;
}
require_once 'config.php';

$conn = getDBConnection();
$login_error = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];
    
    // Check credentials
    if ($username === 'umadevi04' && $password === 'umadevi0408') {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
    } else {
        $login_error = 'Invalid username or password!';
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Handle status update
if (isset($_POST['update_status'])) {
    $applicant_id = intval($_POST['applicant_id']);
    $status = $conn->real_escape_string($_POST['status']);
    $conn->query("UPDATE applicants SET status = '$status' WHERE id = $applicant_id");
}

// Check if admin is logged in
$is_logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'];

if ($is_logged_in) {
    // Get current view (users or applications)
    $view = isset($_GET['view']) ? $_GET['view'] : 'applications';
    
    if ($view == 'users') {
        // Fetch all registered users
        $users_query = "SELECT r.*, 
                        COUNT(a.id) as total_applications,
                        SUM(CASE WHEN a.status = 'selected' THEN 1 ELSE 0 END) as selected_count
                        FROM registered_users r
                        LEFT JOIN applicants a ON r.id = a.user_id
                        GROUP BY r.id
                        ORDER BY r.created_at DESC";
        $users_result = $conn->query($users_query);
        
        // Get user statistics
        $user_stats_query = "SELECT 
                            COUNT(*) as total_users,
                            SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_users
                            FROM registered_users";
        $user_stats = $conn->query($user_stats_query)->fetch_assoc();
    } else {
        // Fetch all applicants with category info
        $filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'rate';
        
        $query = "SELECT a.*, c.category_name 
                  FROM applicants a 
                  JOIN job_categories c ON a.category_id = c.id";
        
        if ($filter != 'all') {
            $query .= " WHERE a.status = '$filter'";
        }
        
        if ($sort == 'rate') {
            $query .= " ORDER BY a.rate_per_day ASC, a.created_at DESC";
        } else if ($sort == 'date') {
            $query .= " ORDER BY a.created_at DESC";
        } else if ($sort == 'experience') {
            $query .= " ORDER BY a.experience_years DESC";
        }
        
        $applicants_result = $conn->query($query);
        
        // Get statistics
        $stats_query = "SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'shortlisted' THEN 1 ELSE 0 END) as shortlisted,
                        SUM(CASE WHEN status = 'selected' THEN 1 ELSE 0 END) as selected
                        FROM applicants";
        $stats = $conn->query($stats_query)->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Event Portal</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .login-box {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            width: 400px;
        }
        
        .login-box h2 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: #667eea;
            text-decoration: none;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar h1 {
            font-size: 24px;
        }
        
        .navbar a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            background: rgba(255,255,255,0.2);
            border-radius: 5px;
            margin-left: 10px;
        }
        
        .tabs {
            background: white;
            padding: 0 40px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .tabs a {
            display: inline-block;
            padding: 15px 30px;
            color: #666;
            text-decoration: none;
            border-bottom: 3px solid transparent;
            font-weight: 600;
        }
        
        .tabs a.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .dashboard {
            padding: 40px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        
        .filters {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .filters select {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e0e0e0;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-shortlisted { background: #d1ecf1; color: #0c5460; }
        .status-selected { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        .status-paid { background: #d4edda; color: #155724; }
        
        .action-select {
            padding: 6px 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 13px;
        }
        
        .view-btn {
            padding: 6px 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        
        .modal-content {
            background: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 10px;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <?php if (!$is_logged_in): ?>
        <div class="login-container">
            <div class="login-box">
                <h2>🔐 Admin Login</h2>
                
                <?php if ($login_error): ?>
                    <div class="alert-error"><?php echo $login_error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required placeholder="Enter username" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required placeholder="Enter password" autocomplete="off">
                    </div>
                    <button type="submit" name="login" class="btn">Login</button>
                </form>
                <div class="back-link">
                    <a href="login.php">← Back to User Login</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="navbar">
            <h1>📊 Management Dashboard</h1>
            <div>
                <span style="margin-right: 20px;">Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</span>
                <a href="?logout=1">Logout</a>
            </div>
        </div>
        
        <div class="tabs">
            <a href="?view=applications" class="<?php echo $view == 'applications' ? 'active' : ''; ?>">📋 Applications</a>
            <a href="?view=users" class="<?php echo $view == 'users' ? 'active' : ''; ?>">👥 Registered Users</a>
        </div>
        
        <div class="dashboard">
            <?php if ($view == 'users'): ?>
                <!-- REGISTERED USERS VIEW -->
                <div class="stats">
                    <div class="stat-card">
                        <h3>Total Registered Users</h3>
                        <div class="number"><?php echo $user_stats['total_users']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Paid Users</h3>
                        <div class="number"><?php echo $user_stats['paid_users']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Total Revenue</h3>
                        <div class="number">₹<?php echo number_format($user_stats['paid_users'] * 50, 2); ?></div>
                    </div>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>User ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Payment</th>
                                <th>Registered On</th>
                                <th>Applications</th>
                                <th>Selected</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($user = $users_result->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $user['id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['phone']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $user['payment_status']; ?>">
                                        <?php echo $user['payment_status'] == 'paid' ? '₹50 Paid' : 'Pending'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                <td><?php echo $user['total_applications']; ?></td>
                                <td><?php echo $user['selected_count']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php else: ?>
                <!-- APPLICATIONS VIEW -->
                <div class="stats">
                    <div class="stat-card">
                        <h3>Total Applications</h3>
                        <div class="number"><?php echo $stats['total']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Pending Review</h3>
                        <div class="number"><?php echo $stats['pending']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Shortlisted</h3>
                        <div class="number"><?php echo $stats['shortlisted']; ?></div>
                    </div>
                    <div class="stat-card">
                        <h3>Selected</h3>
                        <div class="number"><?php echo $stats['selected']; ?></div>
                    </div>
                </div>
                
                <div class="filters">
                    <label>Filter by Status:
                        <select onchange="window.location.href='?view=applications&filter=' + this.value + '&sort=<?php echo $sort; ?>'">
                            <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Applications</option>
                            <option value="pending" <?php echo $filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="shortlisted" <?php echo $filter == 'shortlisted' ? 'selected' : ''; ?>>Shortlisted</option>
                            <option value="selected" <?php echo $filter == 'selected' ? 'selected' : ''; ?>>Selected</option>
                            <option value="rejected" <?php echo $filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </label>
                    
                    <label>Sort by:
                        <select onchange="window.location.href='?view=applications&filter=<?php echo $filter; ?>&sort=' + this.value">
                            <option value="rate" <?php echo $sort == 'rate' ? 'selected' : ''; ?>>Rate (Low to High)</option>
                            <option value="date" <?php echo $sort == 'date' ? 'selected' : ''; ?>>Date Applied</option>
                            <option value="experience" <?php echo $sort == 'experience' ? 'selected' : ''; ?>>Experience</option>
                        </select>
                    </label>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Rate/Day</th>
                                <th>Experience</th>
                                <th>Contact</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($applicant = $applicants_result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($applicant['full_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($applicant['category_name']); ?></td>
                                <td><strong>₹<?php echo number_format($applicant['rate_per_day'], 2); ?></strong></td>
                                <td><?php echo $applicant['experience_years']; ?> years</td>
                                <td>
                                    📧 <?php echo htmlspecialchars($applicant['email']); ?><br>
                                    📱 <?php echo htmlspecialchars($applicant['phone']); ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $applicant['status']; ?>">
                                        <?php echo ucfirst($applicant['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="applicant_id" value="<?php echo $applicant['id']; ?>">
                                        <select name="status" class="action-select" onchange="this.form.submit()">
                                            <option value="">Change Status</option>
                                            <option value="pending">Pending</option>
                                            <option value="shortlisted">Shortlisted</option>
                                            <option value="selected">Selected</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                    <button class="view-btn" onclick='showDetails(<?php echo json_encode($applicant); ?>)'>View</button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <div id="detailsModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="document.getElementById('detailsModal').style.display='none'">&times;</span>
                <div id="modalBody"></div>
            </div>
        </div>
        
        <script>
        function showDetails(applicant) {
            const modal = document.getElementById('detailsModal');
            const modalBody = document.getElementById('modalBody');
            
            modalBody.innerHTML = `
                <h2>${applicant.full_name}</h2>
                <hr style="margin: 20px 0;">
                <p><strong>Email:</strong> ${applicant.email}</p>
                <p><strong>Phone:</strong> ${applicant.phone}</p>
                <p><strong>Category:</strong> ${applicant.category_name}</p>
                <p><strong>Experience:</strong> ${applicant.experience_years} years</p>
                <p><strong>Rate per Day:</strong> ₹${parseFloat(applicant.rate_per_day).toLocaleString()}</p>
                ${applicant.portfolio_url ? `<p><strong>Portfolio:</strong> <a href="${applicant.portfolio_url}" target="_blank">${applicant.portfolio_url}</a></p>` : ''}
                <p><strong>Description:</strong></p>
                <p style="background: #f8f9fa; padding: 15px; border-radius: 5px;">${applicant.description}</p>
                <p><strong>Applied on:</strong> ${new Date(applicant.created_at).toLocaleDateString()}</p>
                <p><strong>Status:</strong> <span class="status-badge status-${applicant.status}">${applicant.status.charAt(0).toUpperCase() + applicant.status.slice(1)}</span></p>
            `;
            
            modal.style.display = 'block';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('detailsModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
        </script>
    <?php endif; ?>
</body>
</html>

<?php $conn->close(); ?>