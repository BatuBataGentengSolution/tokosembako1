<!DOCTYPE html>
<html>
<head>

<title>Login Danish Jaya Motor</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{
    background:linear-gradient(135deg,#0f172a,#1e293b);
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    font-family:Segoe UI;
}

.login-box{
    width:400px;
    padding:40px;
    border-radius:20px;
    background:rgba(255,255,255,0.1);
    backdrop-filter:blur(10px);
    box-shadow:0 8px 32px rgba(0,0,0,0.3);
    color:white;
}

.form-control{
    height:45px;
    border-radius:12px;
}

.btn-login{
    background:#0ea5e9;
    border:none;
    height:45px;
    border-radius:12px;
}

</style>

</head>
<body>

<div class="login-box">

<h2 class="text-center mb-4">
Danish Jaya Motor
</h2>

<form action="proses_login.php" method="POST">

<div class="mb-3">
<label>Username</label>
<input type="text" name="username"
class="form-control" required>
</div>

<div class="mb-3">
<label>Password</label>
<input type="password" name="password"
class="form-control" required>
</div>

<button type="submit"
class="btn btn-login w-100 text-white">
Login
</button>

</form>

</div>

</body>
</html>