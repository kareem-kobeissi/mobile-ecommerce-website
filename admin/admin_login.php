<?php
// admin/admin_login.php
session_start();
require_once '../config.php';

$error = '';

// Ensure admin table exists + bootstrap default admin if empty
$conn->query("
  CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");
$exists = $conn->query("SELECT COUNT(*) AS c FROM admin_users");
if ((int)($exists->fetch_assoc()['c'] ?? 0) === 0) {
  $hash = password_hash('123456', PASSWORD_DEFAULT);
  $stmt = $conn->prepare("INSERT INTO admin_users (username, password_hash) VALUES (?, ?)");
  $u = 'admin';
  $stmt->bind_param("ss", $u, $hash);
  $stmt->execute();
  $stmt->close();
}

// CSRF token
if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// Simple rate-limit
$_SESSION['login_attempts'] = $_SESSION['login_attempts'] ?? 0;
$_SESSION['lock_until']     = $_SESSION['lock_until'] ?? 0;
$locked    = time() < $_SESSION['lock_until'];
$remaining = max(0, $_SESSION['lock_until'] - time());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    $error = 'Security check failed. Please refresh and try again.';
  } elseif ($locked) {
    $error = 'Too many attempts. Try again in '.ceil($remaining/60).' min.';
  } else {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT id, username, password_hash FROM admin_users WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $res  = $stmt->get_result();
    $user = $res->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password_hash'])) {
      $_SESSION['admin_logged_in'] = true;
      $_SESSION['admin_id']        = (int)$user['id'];
      $_SESSION['admin_username']  = $user['username'];
      $_SESSION['login_attempts']  = 0;
      $_SESSION['lock_until']      = 0;

      header("Location: admin_dashboard.php");
      exit;
    } else {
      $_SESSION['login_attempts']++;
      if ($_SESSION['login_attempts'] >= 5) {
        $_SESSION['lock_until'] = time() + 2*60; // 2 minutes
      }
      $error = "Invalid username or password.";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Login - Mobilab</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root{ --wallpaper: url('../images/MOBILAB.png'); }
    html,body{height:100%}
    body{
      min-height:100vh;display:flex;align-items:center;justify-content:center;
      background:#0f172a;position:relative;overflow:hidden;
    }
    /* Fullscreen wallpaper */
    body::before{
      content:""; position:fixed; inset:0;
      background-image: var(--wallpaper);
      background-repeat:no-repeat; background-size:cover; background-position:center;
      filter:brightness(.65);
      z-index:-2;
    }
    /* Subtle vignette */
    body::after{
      content:""; position:fixed; inset:0;
      background: radial-gradient(60% 50% at 50% 30%, rgba(255,255,255,.06) 0%, rgba(0,0,0,.45) 100%);
      z-index:-1;
    }

    /* ======= Glass card ======= */
    .login-card{
      width:100%; max-width:420px;
      border-radius:18px;
      background: rgba(255,255,255,.18); /* make it translucent so wallpaper shows */
      border: 1px solid rgba(255,255,255,.35);
      backdrop-filter: blur(18px) saturate(140%);
      -webkit-backdrop-filter: blur(18px) saturate(140%);
      box-shadow: 0 28px 80px rgba(0,0,0,.35);
    }
    .brand{font-weight:800;letter-spacing:.05em}

    /* Inputs also glassy so background shows through */
    .form-control{
      background: rgba(255,255,255,.6);
      border-color: rgba(255,255,255,.4);
    }
    .form-control:focus{
      background: rgba(255,255,255,.75);
      border-color:#60a5fa;
      box-shadow:0 0 0 .25rem rgba(59,130,246,.25);
    }

    /* Make alerts semi-transparent to fit the glass theme */
    .alert-danger{ background-color: rgba(248,215,218,.9); border-color: rgba(220,53,69,.28); }
    .alert-warning{ background-color: rgba(255,243,205,.9); border-color: rgba(255,193,7,.28); }

    .btn-primary{
      background: linear-gradient(180deg,#3b82f6,#2563eb);
      border:0;
    }
    .btn-primary:hover{ filter:brightness(.96); }


    /* Glassier login card */
.login-card{
  width:100%; max-width:420px;
  border-radius:18px;
  background: rgba(255,255,255,.08);          /* ↓ opacity = more wallpaper */
  border: 1px solid rgba(255,255,255,.25);
  backdrop-filter: blur(10px) saturate(120%);  /* ↓ blur so details show through */
  -webkit-backdrop-filter: blur(10px) saturate(120%);
  box-shadow: 0 20px 60px rgba(0,0,0,.28);
}

/* Inputs also more see-through */
.form-control{
  background: rgba(255,255,255,.30);
  border-color: rgba(255,255,255,.30);
}
.form-control:focus{
  background: rgba(255,255,255,.40);
  border-color:#60a5fa;
  box-shadow:0 0 0 .25rem rgba(59,130,246,.25);
}

/* Optional: make alerts match the glass feel a bit more */
.alert-danger{ background-color: rgba(248,215,218,.85); }
.alert-warning{ background-color: rgba(255,243,205,.85); }



/* --- Make text inside the glass card sharper & darker --- */
.login-card .brand,
.login-card .h1,
.login-card .h2,
.login-card .h3,
.login-card .h4 {
  color: rgba(15,23,42,.98);          /* near-black on glass */
  font-weight: 800;
  letter-spacing: .02em;
  text-shadow: 0 1px 0 rgba(255,255,255,.25); /* subtle lift */
}

.login-card .text-muted {
  color: rgba(15,23,42,.72) !important;  /* more visible than default muted */
}

.login-card .form-label {
  color: rgba(15,23,42,.90);
  font-weight: 600;
}

/* Inputs: darker text + clearer placeholder */
.login-card .form-control {
  color: #0f172a;                              /* input text color */
  background: rgba(255,255,255,.30);           /* keep your glass value */
  border-color: rgba(255,255,255,.30);
}
.login-card .form-control::placeholder {
  color: rgba(15,23,42,.60);
}
.login-card .form-control:focus {
  color: #0f172a;
  background: rgba(255,255,255,.40);           /* keep your glass value */
  border-color: #60a5fa;
  box-shadow: 0 0 0 .25rem rgba(59,130,246,.25);
}

/* Alerts: slightly stronger text on glassy backgrounds */
.login-card .alert-danger,
.login-card .alert-warning {
  color: #111827;
}

/* Optional: lighten the card’s inner contrast a touch without losing the wallpaper */
.login-card{
  /* keep your existing glass settings; just add a faint inner shadow for contrast */
  box-shadow:
    0 20px 60px rgba(0,0,0,.28),
    inset 0 1px 0 rgba(255,255,255,.18);
}


  </style>
</head>
<body>
  <div class="card login-card p-4 p-md-5">
    <div class="text-center mb-3">
      <div class="brand h4 mb-1 text-dark">Mobilab Admin</div>
      <div class="text-muted">Sign in to continue</div>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
    <?php elseif ($locked): ?>
      <div class="alert alert-warning py-2">
        Too many attempts. Try again in <strong><?= ceil($remaining/60) ?></strong> minute(s).
      </div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
      <div class="mb-3">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" required autofocus>
      </div>
      <div class="mb-4">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button class="btn btn-primary w-100">Login</button>
    </form>
  </div>
</body>
</html>
