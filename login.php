<?php
/*
 * login.php - HR manager login (simple version)
 * Uses: prepared statement, password_verify(), session_regenerate_id()
 * Assumes settings.php defines $host, $user, $pwd, $sql_db (rename below if yours differ).
 */
session_start();

// ---- Words shown on the page: change them here if you want different text ----
$pageHeading = 'HR Manager Login';
$buttonText  = 'Login';

// ---- Look of the two boxes and the button (same string for both boxes = they always match) ----
$inputStyle  = 'display:block;box-sizing:border-box;width:100%;height:62px;padding:0 18px;border:none;'
             . 'border-radius:14px;background:#e4f5fd;color:#1a365d;font:inherit;font-size:1.1rem;';
$buttonStyle = 'margin-top:8px;padding:14px 32px;border:none;border-radius:999px;background:#1d3a5f;'
             . 'color:#ffffff;font:inherit;font-size:1rem;font-weight:600;cursor:pointer;';

// The login form is always shown first (this page never redirects to manage.php
// unless the username and password are correct).

require_once 'settings.php';
mysqli_report(MYSQLI_REPORT_OFF);          // we check errors ourselves, no raw errors shown to visitors

// "You have been logged out" is a one-time message set by logout.php.
// Reading it removes it, so reloading the page does not show it again.
$loggedOut = false;
if (isset($_SESSION['logged_out'])) {
    $loggedOut = true;
    unset($_SESSION['logged_out']);
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $conn = @new mysqli($host, $user, $pwd, $sql_db);
        if ($conn->connect_error) {
            $error = 'Cannot connect to the database. Please try again later.';
        } else {
            // Prepared statement: the username is never put directly into the SQL (stops SQL injection)
            $stmt = $conn->prepare('SELECT PasswordHash FROM user WHERE Username = ?');
            if ($stmt === false) {                       // e.g. the user table does not exist
                $error = 'Login is not available right now. Please try again later.';
            } else {
                $stmt->bind_param('s', $username);
                $stmt->execute();
                $stmt->bind_result($hash);
                $found = $stmt->fetch();
                $stmt->close();

                // password_verify() compares the typed password with the stored hash
                if ($found && password_verify($password, $hash)) {
                    $conn->close();
                    session_regenerate_id(true);         // new session id after login
                    $_SESSION['user'] = $username;
                    header('Location: manage.php');
                    exit;
                }
                $error = 'Incorrect username or password.';   // same message for wrong user or wrong password
            }
            $conn->close();
        }
    }
}

$title       = 'Manager Login';
$description = 'Login for LearnBridge HR managers.';
$active      = 'login.php';
include 'includes/header.inc';
?>

<main class="main">
  <h1 class="page-title"><?php echo htmlspecialchars($pageHeading); ?></h1>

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

  <form class="apply-form login-form" action="login.php" method="post">
    <div class="field full">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" style="<?php echo $inputStyle; ?>" value="<?php echo htmlspecialchars($username); ?>">
    </div>

    <div class="field full">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" style="<?php echo $inputStyle; ?>">
    </div>

    <button type="submit" style="<?php echo $buttonStyle; ?>"><?php echo htmlspecialchars($buttonText); ?></button>
  </form>
</main>

<?php include 'includes/footer.inc'; ?>