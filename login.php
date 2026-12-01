<?php
session_start();


require_once 'settings.php';
mysqli_report(MYSQLI_REPORT_OFF);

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
            $stmt = $conn->prepare('SELECT PasswordHash FROM user WHERE Username = ?');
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
                    $_SESSION['user'] = $username;
                    header('Location: manage.php');
                    exit;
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