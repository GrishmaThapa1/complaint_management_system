<?php
session_start();
include __DIR__ . "/includes/db.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer-master/src/Exception.php';
require __DIR__ . '/PHPMailer-master/src/PHPMailer.php';
require __DIR__ . '/PHPMailer-master/src/SMTP.php';

$message = "";
$redirect = false;

if (isset($_POST['submit'])) {

    $email = mysqli_real_escape_string($conn, trim($_POST['email']));

    // Check whether the entered email exists
    $query_user = "SELECT * FROM users WHERE email='$email' LIMIT 1";
    $result_user = mysqli_query($conn, $query_user);

    if ($result_user && mysqli_num_rows($result_user) > 0) {

        $user = mysqli_fetch_assoc($result_user);

        // Store registered user's information
        $_SESSION['role'] = $user['role'];
        $_SESSION['reset_email'] = $email;
        $_SESSION['otp'] = random_int(100000, 999999);

        $mail = new PHPMailer(true);

        try {

            // SMTP Configuration
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;

            // Gmail sender account
            $mail->Username = 'grishmathp@gmail.com';
            $mail->Password = require 'C:/xampp/private/smtp_config.php';

            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom(
                'grishmathp@gmail.com',
                'Complaint Management System'
            );

            // Send OTP to your real Gmail account
            $mail->addAddress('grishmathp@gmail.com');

            // Email content
            $mail->isHTML(true);
            $mail->Subject = 'Your OTP for Password Reset';

            $mail->Body = "
                <h3>Password Reset Request</h3>
                <p>Password reset requested for:</p>
                <p><strong>" . htmlspecialchars($email) . "</strong></p>
                <p>Your OTP is:</p>
                <h2>{$_SESSION['otp']}</h2>
                <p>This OTP is valid for this password reset session.</p>
            ";

            $mail->AltBody =
                "Your password reset OTP is: " . $_SESSION['otp'];

            $mail->send();

            $message = "OTP sent successfully to your recovery Gmail account.";
            $redirect = true;
        } catch (Exception $e) {

            $message = "Mailer Error: " . htmlspecialchars($mail->ErrorInfo);

            unset($_SESSION['otp']);
            unset($_SESSION['reset_email']);
        }
    } else {

        $message = "Email not found!";
        $_SESSION['role'] = null;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>

    <link rel="stylesheet" href="/complaint_management/css/style.css">
</head>

<body class="reset-page">

    <div class="login-container">

        <h2>Reset Password</h2>

        <form method="POST" action="">
            <input
                type="email"
                name="email"
                placeholder="Enter your registered email"
                required>

            <button type="submit" name="submit">Send OTP</button>
        </form>

        <?php if (!empty($message)): ?>
            <p class="<?= empty($_SESSION['role']) ? 'error' : 'success' ?>">
                <?= $message ?>
            </p>
        <?php endif; ?>

        <p>
            <a href="/complaint_management/login.php" class="back-link">
                ← Back to Login
            </a>
        </p>

    </div>

    <?php if ($redirect): ?>
        <script>
            setTimeout(() => {
                window.location.href = '/complaint_management/verify_otp.php';
            }, 1500);
        </script>
    <?php endif; ?>

</body>

</html>