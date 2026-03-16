<?php
session_start();
include "db.php";

$msg = "";

if(isset($_POST['login']))
{
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if($email == "" || $password == "")
    {
        $msg = "Please enter email and password";
    }
    else
    {
        $stmt = $conn->prepare("SELECT user_id, name, email, password, role FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param("s",$email);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows == 1)
        {
            $user = $result->fetch_assoc();

            if(password_verify($password,$user['password']))
            {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role'];

                header("Location: dashboard.php");
                exit();
            }
            else
            {
                $msg = "Invalid Password";
            }
        }
        else
        {
            $msg = "User not found";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Login</title>

<style>

body{
background:#f4f6fb;
font-family:Segoe UI;
display:flex;
justify-content:center;
align-items:center;
height:100vh;
}

.login-box{
width:350px;
background:white;
padding:30px;
border-radius:10px;
box-shadow:0 5px 20px rgba(0,0,0,0.1);
}

h2{
text-align:center;
margin-bottom:20px;
}

input{
width:100%;
padding:10px;
margin-bottom:15px;
border:1px solid #1d2941;
border-radius:5px;
}
.bottom-link{
            text-align:center;
            margin-top:18px;
            font-size:14px;
            color:#555;
        }

button {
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

button:hover{
background:#0056b3;
}
.bottom-link a{
            color:#0d6efd;
            text-decoration:none;
            font-weight:600;
        }
.msg{
color:red;
text-align:center;
margin-bottom:10px;
}

</style>

</head>

<body>

<div class="login-box">

<h2>System Login</h2>

<?php if($msg!=""){ ?>
<div class="msg"><?php echo $msg; ?></div>
<?php } ?>

<form method="post">

<input type="email" name="email" placeholder="Email" required>

<input type="password" name="password" placeholder="Password" required>

<button type="submit" name="login">Login</button><br>
 <div class="bottom-link">
             <a href="register.php">Register here</a>
        </div>
</form>

</div>

</body>
</html>