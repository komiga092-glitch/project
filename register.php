<?php
session_start();
include "db.php";

$msg = "";
$msg_type = "";

if (isset($_POST['register'])) {
    $full_name        = trim($_POST['name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $role             = trim($_POST['role'] ?? '');

   
   if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "சரியான email address கொடுக்கவும்.";
        $msg_type = "error";
    } elseif (strlen($password) < 6) {
        $msg = "Password குறைந்தது 6 characters இருக்க வேண்டும்.";
        $msg_type = "error";
    } elseif ($password !== $confirm_password) {
        $msg = "Password மற்றும் Confirm Password match ஆகவில்லை.";
        $msg_type = "error";
    } elseif (!in_array($role, ['organization', 'accountant', 'auditor'])) {
        $msg = "சரியான role தேர்வு செய்யவும்.";
        $msg_type = "error";
    } else {
        // Check duplicate email
        $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $check_result = $check->get_result();

        if ($check_result->num_rows > 0) {
            $msg = "இந்த email ஏற்கனவே register செய்யப்பட்டிருக்கிறது.";
            $msg_type = "error";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $full_name, $email, $hashed_password, $role);

            if ($stmt->execute()) {
                $msg = "Registration successful. இப்போது login செய்யலாம்.";
                $msg_type = "success";
            } else {
                $msg = "Registration failed: " . $conn->error;
                $msg_type = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <style>
        *{
            box-sizing:border-box;
            margin:0;
            padding:0;
            font-family:"Segoe UI", Arial, sans-serif;
        }

        body{
            background: linear-gradient(135deg, #0b1f3a, #123c6b);
            min-height:100vh;
            display:flex;
            justify-content:center;
            align-items:center;
            padding:20px;
        }

        .register-box{
            width:100%;
            max-width:420px;
            background:#fff;
            border-radius:16px;
            padding:30px;
            box-shadow:0 15px 35px rgba(0,0,0,0.18);
        }

        .register-box h2{
            text-align:center;
            margin-bottom:8px;
            color:#0b1f3a;
            font-size:28px;
        }

        .sub-text{
            text-align:center;
            color:#666;
            margin-bottom:22px;
            font-size:14px;
        }

        .form-group{
            margin-bottom:16px;
        }

        label{
            display:block;
            margin-bottom:6px;
            font-weight:600;
            color:#222;
            font-size:14px;
        }

        input, select{
            width:100%;
            padding:12px 14px;
            border:1px solid #d6dbe4;
            border-radius:10px;
            outline:none;
            font-size:14px;
            transition:0.2s ease;
            background:#f9fbff;
        }

        input:focus, select:focus{
            border-color:#1d72d8;
            background:#fff;
            box-shadow:0 0 0 3px rgba(29,114,216,0.12);
        }

        .btn{
            width:100%;
            padding:13px;
            border:none;
            border-radius:10px;
            background:linear-gradient(135deg, #11223b, #0b57d0);
            color:#fff;
            font-size:15px;
            font-weight:700;
            cursor:pointer;
            transition:0.25s ease;
            margin-top:8px;
        }

        .btn:hover{
            transform:translateY(-1px);
            box-shadow:0 10px 20px rgba(13,110,253,0.22);
        }

        .msg{
            padding:12px 14px;
            border-radius:10px;
            margin-bottom:16px;
            font-size:14px;
            text-align:center;
        }

        .msg.error{
            background:#ffe8e8;
            color:#b42318;
            border:1px solid #f5b5b5;
        }

        .msg.success{
            background:#e9fff1;
            color:#067647;
            border:1px solid #b7ebc6;
        }

        .bottom-link{
            text-align:center;
            margin-top:18px;
            font-size:14px;
            color:#555;
        }

        .bottom-link a{
            color:#0d6efd;
            text-decoration:none;
            font-weight:600;
        }

        .bottom-link a:hover{
            text-decoration:underline;
        }
    </style>
</head>
<body>

    <div class="register-box">
        <h2>Create Account</h2>
        <div class="sub-text">TrustLedger / Multi-Company Platform Registration</div>

        <?php if ($msg != "") { ?>
            <div class="msg <?php echo $msg_type; ?>">
                <?php echo $msg; ?>
            </div>
        <?php } ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" placeholder="Enter full name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="Enter email address" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Role</label>
                <select name="role" required>
                    <option value="">-- Select Role --</option>
                    <option value="organization" <?php echo (($_POST['role'] ?? '') == 'organization') ? 'selected' : ''; ?>>Organization</option>
                    <option value="accountant" <?php echo (($_POST['role'] ?? '') == 'accountant') ? 'selected' : ''; ?>>Accountant</option>
                    <option value="auditor" <?php echo (($_POST['role'] ?? '') == 'auditor') ? 'selected' : ''; ?>>Auditor</option>
                </select>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter password" required>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" placeholder="Re-enter password" required>
            </div>

            <button type="submit" name="register" class="btn">Register</button>
        </form>

        <div class="bottom-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>

</body>
</html>