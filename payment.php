<?php
require_once 'config.php';

$conn = getDBConnection();

// Check if registration data exists
if (!isset($_SESSION['registration_data'])) {
    header('Location: register.php');
    exit;
}

$error_message = '';
$success_message = '';

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_payment'])) {
    $card_number = $conn->real_escape_string($_POST['card_number']);
    $card_name = $conn->real_escape_string($_POST['card_name']);
    $expiry = $conn->real_escape_string($_POST['expiry']);
    $cvv = $conn->real_escape_string($_POST['cvv']);
    
    // Simple validation (in real world, use payment gateway)
    if (strlen($card_number) >= 16 && strlen($cvv) == 3) {
        // Get registration data from session
        $reg_data = $_SESSION['registration_data'];
        
        // Insert user into database
        $insert_query = "INSERT INTO registered_users (full_name, email, phone, password, payment_status, payment_amount, card_number, payment_date) 
                        VALUES ('{$reg_data['full_name']}', '{$reg_data['email']}', '{$reg_data['phone']}', '{$reg_data['password']}', 
                        'paid', 50.00, '$card_number', NOW())";
        
        if ($conn->query($insert_query)) {
            // Clear registration data
            unset($_SESSION['registration_data']);
            
            // Auto login the user
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_id'] = $conn->insert_id;
            $_SESSION['user_email'] = $reg_data['email'];
            $_SESSION['user_name'] = $reg_data['full_name'];
            
            $success_message = "Payment successful! Account created.";
            
            // Redirect to application page after 2 seconds
            header("refresh:2;url=index.php");
        } else {
            $error_message = "Error processing payment. Please try again.";
        }
    } else {
        $error_message = "Invalid card details. Please check and try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Event Portal</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .payment-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 100%;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #333;
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        .amount-box {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 25px;
        }
        
        .amount-box h2 {
            font-size: 2.5em;
            margin-bottom: 5px;
        }
        
        .amount-box p {
            font-size: 1.1em;
            opacity: 0.9;
        }
        
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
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
        
        input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
        }
        
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(40, 167, 69, 0.4);
        }
        
        .card-icons {
            text-align: center;
            margin-bottom: 20px;
            font-size: 2em;
        }
        
        .secure-badge {
            text-align: center;
            margin-top: 15px;
            color: #666;
            font-size: 13px;
        }
        
        .secure-badge::before {
            content: "🔒 ";
        }
        
        .required {
            color: red;
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="header">
            <h1>💳 Payment</h1>
            <p style="color: #666;">Secure payment gateway</p>
        </div>
        
        <div class="amount-box">
            <h2>₹50</h2>
            <p>One-time Registration Fee</p>
        </div>
        
        <?php if ($error_message): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <?php echo $success_message; ?><br>
                <strong>Redirecting to application page...</strong>
            </div>
        <?php else: ?>
        
        <div class="card-icons">
            💳 💰 🏦
        </div>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Card Number <span class="required">*</span></label>
                <input type="text" name="card_number" required placeholder="1234 5678 9012 3456" maxlength="19" pattern="[0-9\s]{16,19}">
            </div>
            
            <div class="form-group">
                <label>Cardholder Name <span class="required">*</span></label>
                <input type="text" name="card_name" required placeholder="Name on card">
            </div>
            
            <div class="row">
                <div class="form-group">
                    <label>Expiry Date <span class="required">*</span></label>
                    <input type="text" name="expiry" required placeholder="MM/YY" maxlength="5" pattern="[0-9]{2}/[0-9]{2}">
                </div>
                
                <div class="form-group">
                    <label>CVV <span class="required">*</span></label>
                    <input type="text" name="cvv" required placeholder="123" maxlength="3" pattern="[0-9]{3}">
                </div>
            </div>
            
            <button type="submit" name="process_payment" class="btn">Pay ₹50 Now</button>
            
            <div class="secure-badge">
                Secure SSL encrypted payment
            </div>
        </form>
        
        <?php endif; ?>
    </div>
</body>
</html>

<?php $conn->close(); ?>