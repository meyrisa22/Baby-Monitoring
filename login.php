<?php
session_start();
require_once 'config.php'; 

$error = '';
$login_title = "Login Sistem 🔑"; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = "❌ Username dan Password harus diisi.";
    } else {
        if (isset($conn) && $conn instanceof mysqli) {
            $stmt = $conn->prepare("SELECT id, username, password, nama_lengkap, posisi, foto_profil FROM users WHERE username = ?");
            if ($stmt === false) {
                 $error = "❌ Kesalahan Internal Database. Query gagal disiapkan.";
            } else {
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();

                    if (password_verify($password, $user['password'])) {
                        
                        $_SESSION['loggedin'] = true;
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['nama_lengkap'] ?? $user['username']; 
                        $_SESSION['posisi'] = $user['posisi'] ?? 'Kader'; 
                        $_SESSION['foto_profil'] = $user['foto_profil'] ?? 'default_avatar.png'; 
                        $_SESSION['role'] = 'admin';
                        $stmt->close();
                        header("Location: dashboard.php");
                        exit;

                    } else {
                        $error = "❌ Username atau Password salah! Silakan coba lagi.";
                    }
                } else {
                    $error = "❌ Username atau Password salah! Silakan coba lagi.";
                }
                $stmt->close();
            }
        } else {
            $error = "❌ Koneksi database gagal! Periksa file config.php.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Login Sistem</title>
<style>
:root {
    --color-pink: #FF69B4;
    --color-blue: #1E90FF;
    --color-light-pink: #FFC0CB;
    --color-light-blue: #ADD8E6;
}

@keyframes gradientShift {
    0% {background-position:0% 50%;}
    50% {background-position:100% 50%;}
    100% {background-position:0% 50%;}
}

@keyframes fadeIn {
    from {opacity:0; transform:scale(0.9);}
    to {opacity:1; transform:scale(1);}
}

@keyframes shake {
    0%,100%{transform:translateX(0);}
    20%,60%{transform:translateX(-10px);}
    40%,80%{transform:translateX(10px);}
}

body {
    margin:0;
    font-family:'Segoe UI',Tahoma,sans-serif;
    display:flex;
    justify-content:center;
    align-items:center;
    min-height:100vh;
    background: linear-gradient(-45deg, var(--color-light-pink), var(--color-light-blue), var(--color-pink), var(--color-blue));
    background-size: 400% 400%;
    animation: gradientShift 15s ease infinite;
    color:#333;
}

.login-container {
    background: rgba(255,255,255,0.95);
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 15px 35px rgba(0,0,0,0.3);
    width: 360px;
    text-align:center;
    animation: fadeIn 0.8s ease-out;
}

h2 {
    color: var(--color-blue);
    margin-bottom: 30px;
    border-bottom: 3px solid var(--color-pink);
    display:inline-block;
    padding-bottom:5px;
}

.input-group {
    margin-bottom: 25px;
    text-align:left;
}
.input-group label {
    display:block;
    margin-bottom:8px;
    font-weight:bold;
    color: var(--color-pink);
}
.input-group input {
    width:100%;
    padding:12px;
    border:2px solid var(--color-light-blue);
    border-radius:8px;
    box-sizing:border-box;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}
.input-group input:focus {
    border-color: var(--color-blue);
    outline:none;
    box-shadow: 0 0 10px var(--color-light-blue);
}

.login-button {
    width:100%;
    padding:12px 0;
    font-size:18px;
    font-weight:bold;
    color:white;
    background: linear-gradient(45deg, var(--color-pink), var(--color-blue));
    border:none;
    border-radius:50px;
    cursor:pointer;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.login-button:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(255,105,180,0.5);
}

.error-message {
    color:white;
    background-color: var(--color-pink);
    padding:15px;
    border-radius:8px;
    margin-bottom:20px;
    animation: shake 0.5s;
}
</style>
</head>
<body>
<div class="login-container">
<h2><?= $login_title ?></h2>

<?php if ($error): ?>
<p class="error-message"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="post" autocomplete="off">
<div class="input-group">
<label for="username">Username</label>
<input id="username" name="username" type="text" required>
</div>
<div class="input-group">
<label for="password">Password</label>
<input id="password" name="password" type="password" required>
</div>
<button class="login-button" type="submit">MASUK</button>
</form>
</div>
</body>
</html>