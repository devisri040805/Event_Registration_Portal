<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_logged_in']) || !$_SESSION['user_logged_in']) {
    header('Location: login.php');
    exit;
}

$conn = getDBConnection();

// Fetch job categories
$categories_query = "SELECT * FROM job_categories ORDER BY category_name";
$categories_result = $conn->query($categories_query);

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $category_id = intval($_POST['category_id']);
    $experience_years = intval($_POST['experience_years']);
    $rate_per_day = floatval($_POST['rate_per_day']);
    $portfolio_url = $conn->real_escape_string($_POST['portfolio_url']);
    $description = $conn->real_escape_string($_POST['description']);
    
    // Get user details
    $user_query = "SELECT * FROM registered_users WHERE id = $user_id";
    $user_result = $conn->query($user_query);
    $user = $user_result->fetch_assoc();
    
    // Check if already applied for this category
    $check_query = "SELECT id FROM applicants WHERE user_id = $user_id AND category_id = $category_id";
    $check_result = $conn->query($check_query);
    
    if ($check_result->num_rows > 0) {
        $error_message = "You have already applied for this job category!";
    } else {
        $insert_query = "INSERT INTO applicants (user_id, full_name, email, phone, category_id, experience_years, rate_per_day, portfolio_url, description) 
                        VALUES ($user_id, '{$user['full_name']}', '{$user['email']}', '{$user['phone']}', $category_id, $experience_years, $rate_per_day, '$portfolio_url', '$description')";
        
        if ($conn->query($insert_query)) {
            $success_message = "Application submitted successfully! Our management team will contact you if selected.";
        } else {
            $error_message = "Error submitting application. Please try again.";
        }
    }
}

// Get user's applications
$user_id = $_SESSION['user_id'];
$my_applications_query = "SELECT a.*, c.category_name 
                          FROM applicants a 
                          JOIN job_categories c ON a.category_id = c.id 
                          WHERE a.user_id = $user_id 
                          ORDER BY a.created_at DESC";
$my_applications_result = $conn->query($my_applications_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Job Application Portal</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .navbar {
            background: rgba(255,255,255,0.95);
            padding: 15px 30px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar .user-info {
            font-weight: 600;
            color: #333;
        }
        
        .navbar a {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2em;
            margin-bottom: 5px;
        }
        
        .form-container {
            padding: 30px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
        
        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .required {
            color: red;
        }
        
        .my-applications {
            padding: 30px;
        }
        
        .app-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        
        .app-item h3 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-shortlisted { background: #d1ecf1; color: #0c5460; }
        .status-selected { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="user-info">
            👤 Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
        </div>
        <a href="logout.php">Logout</a>
    </div>
    
    <div class="container">
        <div class="card">
            <div class="header">
                <h1>🎭 Apply for Jobs</h1>
                <p>Submit your application for event jobs</p>
            </div>
            
            <div class="form-container">
                <?php if ($success_message): ?>
                    <div class="alert alert-success"><?php echo $success_message; ?></div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-error"><?php echo $error_message; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Job Category <span class="required">*</span></label>
                        <select name="category_id" required>
                            <option value="">-- Select a category --</option>
                            <?php 
                            $categories_result->data_seek(0);
                            while ($category = $categories_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Years of Experience <span class="required">*</span></label>
                        <input type="number" name="experience_years" required min="0" max="50" placeholder="e.g., 3">
                    </div>
                    
                    <div class="form-group">
                        <label>Your Rate per Day (₹) <span class="required">*</span></label>
                        <input type="number" name="rate_per_day" required min="0" step="0.01" placeholder="e.g., 2500">
                        <small style="color: #666;">Lower rates may increase your chances of selection</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Portfolio/Website URL</label>
                        <input type="url" name="portfolio_url" placeholder="https://yourportfolio.com">
                    </div>
                    
                    <div class="form-group">
                        <label>Tell us about yourself <span class="required">*</span></label>
                        <textarea name="description" required placeholder="Describe your skills and experience..."></textarea>
                    </div>
                    
                    <button type="submit" class="submit-btn">Submit Application</button>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="header">
                <h1>📋 My Applications</h1>
            </div>
            
            <div class="my-applications">
                <?php if ($my_applications_result->num_rows > 0): ?>
                    <?php while ($app = $my_applications_result->fetch_assoc()): ?>
                        <div class="app-item">
                            <h3><?php echo htmlspecialchars($app['category_name']); ?></h3>
                            <p><strong>Rate:</strong> ₹<?php echo number_format($app['rate_per_day'], 2); ?>/day</p>
                            <p><strong>Experience:</strong> <?php echo $app['experience_years']; ?> years</p>
                            <p><strong>Applied on:</strong> <?php echo date('d M Y', strtotime($app['created_at'])); ?></p>
                            <span class="status-badge status-<?php echo $app['status']; ?>">
                                <?php echo ucfirst($app['status']); ?>
                            </span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #666;">No applications yet. Apply for jobs above!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

<?php $conn->close(); ?>