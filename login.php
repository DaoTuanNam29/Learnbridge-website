<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();
require_once 'settings.php';

$loggedOut = false;
if (isset($_SESSION['logged_out'])) {
    $loggedOut = true;
    unset($_SESSION['logged_out']);
}

$maxFails    = 5;
$lockSeconds = 60;
$error       = '';
$username    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    if (isset($_SESSION['lock_until']) && time() < $_SESSION['lock_until']) {
        $error = 'Too many failed attempts. Please wait a minute and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $conn = @new mysqli($host, $user, $pwd, $sql_db);
        if ($conn->connect_error) {
            $error = 'Cannot connect to the database. Please try again later.';
        } else {
            // Create the user table and the default admin account if they do not exist yet
            $conn->query("CREATE TABLE IF NOT EXISTS `user` (
                UserID INT AUTO_INCREMENT PRIMARY KEY,
                Username VARCHAR(50) NOT NULL UNIQUE,
                PasswordHash VARCHAR(255) NOT NULL)");
            $res = $conn->query('SELECT COUNT(*) AS total FROM `user`');
            if ($res && (int)$res->fetch_assoc()['total'] === 0) {
                $adminUser = 'admin';
                $adminHash = password_hash('admin', PASSWORD_DEFAULT);
                $ins = $conn->prepare('INSERT INTO `user` (Username, PasswordHash) VALUES (?, ?)');
                if ($ins) {
                    $ins->bind_param('ss', $adminUser, $adminHash);
                    $ins->execute();
                    $ins->close();
                }
            }

            $stmt = $conn->prepare('SELECT PasswordHash FROM `user` WHERE Username = ?');
            if ($stmt === false) {
                $error = 'Login is not available right now. Please try again later.';
            } else {
                $stmt->bind_param('s', $username);
                $stmt->execute();
                $stmt->bind_result($hash);
                $found = $stmt->fetch();
                $stmt->close();

                if ($found && password_verify($password, $hash)) {
                    $conn->close();
                    session_regenerate_id(true);
                    unset($_SESSION['fails'], $_SESSION['lock_until']);
                    $_SESSION['user'] = $username;
                    header('Location: manage.php');
                    exit;
                }
                $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
                if ($_SESSION['fails'] >= $maxFails) {
                    $_SESSION['lock_until'] = time() + $lockSeconds;
                    $_SESSION['fails'] = 0;
                }
                $error = 'Incorrect username or password.';
            }
            $conn->close();
        }
    }
}

$title       = 'Manager Login';
$description = 'Login for LearnBridge HR managers.';
$active      = 'login.php';
include 'header.inc';
?>

<main class="main">
  <h1 class="page-title">Manager Login</h1>

  <?php if ($loggedOut): ?>
    <p class="page-note">You have been logged out.</p>
  <?php endif; ?>

  <?php if (isset($_SESSION['user'])): ?>
    <p class="page-note">You are already logged in as <strong><?php echo htmlspecialchars($_SESSION['user']); ?></strong>.
      <a href="manage.php">Go to manage page</a> | <a href="logout.php">Log out</a></p>
  <?php endif; ?>

  <?php if ($error !== ''): ?>
    <p class="form-error"><?php echo htmlspecialchars($error); ?></p>
  <?php endif; ?>

  <form class="apply-form login-form" action="login.php" method="post" novalidate>
    <div class="field full">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" autocomplete="username" value="<?php echo htmlspecialchars($username); ?>">
    </div>

    <div class="field full">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" autocomplete="current-password">
    </div>

    <button type="submit" class="submit-btn">Log in</button>
  </form>
</main>

<?php include 'footer.inc'; ?>