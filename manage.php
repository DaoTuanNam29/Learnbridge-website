<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
header('Cache-Control: no-store');

require_once 'settings.php';

// CSRF token (protects the change-status and delete forms)
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function csrf_ok() {
    return isset($_POST['csrf']) && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function h($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function get_text($source, $key) {
    return (isset($source[$key]) && is_string($source[$key])) ? trim($source[$key]) : '';
}

function run($conn, $sql, $types = '', $params = []) {
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        return false;
    }
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        return false;
    }
    return $stmt;
}

$statuses   = ['New', 'Current', 'Final'];
$sortFields = [
    'EOInumber' => 'EOI number',
    'JobRef'    => 'Job reference',
    'FirstName' => 'First name',
    'LastName'  => 'Last name',
    'DOB'       => 'Date of birth',
    'Status'    => 'Status',
];

$job   = get_text($_GET, 'job');
$first = get_text($_GET, 'first');
$last  = get_text($_GET, 'last');
$sort  = get_text($_GET, 'sort');
$order = get_text($_GET, 'order');

if (!array_key_exists($sort, $sortFields)) {
    $sort = 'EOInumber';
}
if ($order !== 'DESC') {
    $order = 'ASC';
}

$filterErrors = [];
if ($job !== '' && !preg_match('/^[A-Za-z0-9]{5}$/', $job)) {
    $filterErrors[] = 'Job reference must be exactly 5 letters or numbers.';
}
if ($first !== '' && !preg_match("/^[A-Za-z '\\-]{1,20}$/", $first)) {
    $filterErrors[] = 'First name can only contain letters, spaces, hyphens or apostrophes (max 20).';
}
if ($last !== '' && !preg_match("/^[A-Za-z '\\-]{1,20}$/", $last)) {
    $filterErrors[] = 'Last name can only contain letters, spaces, hyphens or apostrophes (max 20).';
}

$message = '';
$error   = '';
$confirm = null;
$rows    = [];

$conn = @new mysqli($host, $user, $pwd, $sql_db);
if ($conn->connect_error) {
    $error = 'Cannot connect to the database. Please try again later.';
}

if (!$error && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = get_text($_POST, 'action');

    if (!csrf_ok()) {
        $error = 'Invalid or expired form. Please try again.';

    } elseif ($action === 'change_status') {
        $id        = (int) get_text($_POST, 'eoi');
        $newStatus = get_text($_POST, 'status');
        if ($id > 0 && in_array($newStatus, $statuses, true)) {
            $stmt = run($conn, 'UPDATE eoi SET Status = ? WHERE EOInumber = ?', 'si', [$newStatus, $id]);
            if ($stmt) {
                $message = "Status of EOI number $id is now $newStatus.";
                $stmt->close();
            } else {
                $error = 'Could not change the status.';
            }
        } else {
            $error = 'Invalid status change.';
        }

    } elseif ($action === 'delete_ask') {
        $deleteJob = get_text($_POST, 'job_ref');
        if (!preg_match('/^[A-Za-z0-9]{5}$/', $deleteJob)) {
            $error = 'Enter a job reference of exactly 5 letters or numbers.';
        } else {
            $stmt = run($conn, 'SELECT COUNT(*) AS total FROM eoi WHERE JobRef = ?', 's', [$deleteJob]);
            if ($stmt) {
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ((int)$row['total'] > 0) {
                    $confirm = ['job' => $deleteJob, 'count' => (int)$row['total']];
                } else {
                    $error = "There are no EOIs for job $deleteJob.";
                }
            } else {
                $error = 'Could not read the EOI table.';
            }
        }

    } elseif ($action === 'delete_confirm') {
        $deleteJob = get_text($_POST, 'job_ref');
        if (preg_match('/^[A-Za-z0-9]{5}$/', $deleteJob)) {
            $stmt = run($conn, 'DELETE FROM eoi WHERE JobRef = ?', 's', [$deleteJob]);
            if ($stmt) {
                $message = 'Deleted ' . $stmt->affected_rows . " EOI(s) for job $deleteJob.";
                $stmt->close();
            } else {
                $error = 'Could not delete the EOIs.';
            }
        }
    }
}

if (!$conn->connect_error && $confirm === null && !$filterErrors) {
    $sql    = 'SELECT * FROM eoi';
    $where  = [];
    $types  = '';
    $params = [];

    if ($job !== '') {
        $where[]  = 'JobRef = ?';
        $types   .= 's';
        $params[] = $job;
    }
    if ($first !== '') {
        $where[]  = 'FirstName LIKE ?';
        $types   .= 's';
        $params[] = '%' . $first . '%';
    }
    if ($last !== '') {
        $where[]  = 'LastName LIKE ?';
        $types   .= 's';
        $params[] = '%' . $last . '%';
    }
    if (count($where) > 0) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= " ORDER BY $sort $order";   // $sort / $order come from a whitelist

    $stmt = run($conn, $sql, $types, $params);
    if ($stmt) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
    } elseif ($error === '') {
        $error = 'Could not read the EOI table. Has it been created yet?';
    }
}

if (!$conn->connect_error) {
    $conn->close();
}

$title       = 'Manage EOIs';
$description = 'LearnBridge HR: manage expressions of interest.';
$active      = 'manage.php';
include 'header.inc';
?>

<main class="main">
  <h1 class="page-title">Manage Expressions of Interest</h1>
  <p class="manage-bar">Logged in as <strong><?php echo h($_SESSION['user']); ?></strong> |
    <a href="logout.php">Log out</a></p>

  <?php if ($message !== ''): ?>
    <p class="page-note"><?php echo h($message); ?></p>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <p class="form-error"><?php echo h($error); ?></p>
  <?php endif; ?>

<?php if ($confirm !== null): ?>

  <section class="manage-section">
    <h2>Are you sure?</h2>
    <p>This will permanently delete <strong><?php echo h($confirm['count']); ?></strong> EOI(s) for job
      <strong><?php echo h($confirm['job']); ?></strong>. It cannot be undone.</p>
    <form class="manage-form" method="post" action="manage.php">
      <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
      <input type="hidden" name="action" value="delete_confirm">
      <input type="hidden" name="job_ref" value="<?php echo h($confirm['job']); ?>">
      <button type="submit">Yes, delete them</button>
      <a href="manage.php">Cancel</a>
    </form>
  </section>

<?php else: ?>

  <section class="manage-section">
    <h2>Search and sort</h2>
    <form class="manage-form" method="get" action="manage.php">
      <div>
        <label for="job">Job reference</label>
        <input type="text" id="job" name="job" value="<?php echo h($job); ?>">
      </div>
      <div>
        <label for="first">First name</label>
        <input type="text" id="first" name="first" value="<?php echo h($first); ?>">
      </div>
      <div>
        <label for="last">Last name</label>
        <input type="text" id="last" name="last" value="<?php echo h($last); ?>">
      </div>
      <div>
        <label for="sort">Sort by</label>
        <select id="sort" name="sort">
          <?php foreach ($sortFields as $column => $label): ?>
            <option value="<?php echo h($column); ?>"<?php if ($sort === $column) { echo ' selected'; } ?>><?php echo h($label); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="order">Order</label>
        <select id="order" name="order">
          <option value="ASC"<?php if ($order === 'ASC') { echo ' selected'; } ?>>Ascending</option>
          <option value="DESC"<?php if ($order === 'DESC') { echo ' selected'; } ?>>Descending</option>
        </select>
      </div>
      <button type="submit">Search</button>
      <a href="manage.php">Show all</a>
    </form>
  </section>

  <section class="manage-section">
    <h2>Delete all EOIs of a job</h2>
    <form class="manage-form" method="post" action="manage.php">
      <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
      <input type="hidden" name="action" value="delete_ask">
      <div>
        <label for="job_ref">Job reference</label>
        <input type="text" id="job_ref" name="job_ref">
      </div>
      <button type="submit">Delete...</button>
    </form>
  </section>

  <section class="manage-section">
    <h2>Results</h2>
    <?php if ($filterErrors): ?>
      <ul class="form-error">
        <?php foreach ($filterErrors as $problem): ?>
          <li><?php echo h($problem); ?></li>
        <?php endforeach; ?>
      </ul>
    <?php elseif (!$error && count($rows) === 0): ?>
      <p>No EOIs found.</p>
    <?php elseif (count($rows) > 0): ?>
      <p><?php echo count($rows); ?> EOI(s) found.</p>
      <div class="table-scroll">
        <table class="manage-table">
          <thead>
            <tr>
              <th>EOI</th><th>Job</th><th>First name</th><th>Last name</th><th>Date of birth</th>
              <th>Gender</th><th>Address</th><th>Email</th><th>Phone</th><th>Skills</th>
              <th>Other skills</th><th>Status</th><th>Change status</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td><?php echo h($row['EOInumber']); ?></td>
              <td><?php echo h($row['JobRef']); ?></td>
              <td><?php echo h($row['FirstName']); ?></td>
              <td><?php echo h($row['LastName']); ?></td>
              <td><?php echo h(date('d/m/Y', strtotime($row['DOB']))); ?></td>
              <td><?php echo h($row['Gender']); ?></td>
              <td><?php echo h($row['StreetAddress'] . ', ' . $row['Suburb'] . ' ' . $row['State'] . ' ' . $row['Postcode']); ?></td>
              <td><?php echo h($row['Email']); ?></td>
              <td><?php echo h($row['Phone']); ?></td>
              <td><?php echo h($row['Skills']); ?></td>
              <td><?php echo h($row['OtherSkills']); ?></td>
              <td><?php echo h($row['Status']); ?></td>
              <td>
                <form method="post" action="manage.php?<?php echo h($_SERVER['QUERY_STRING']); ?>">
                  <input type="hidden" name="csrf" value="<?php echo h($_SESSION['csrf']); ?>">
                  <input type="hidden" name="action" value="change_status">
                  <input type="hidden" name="eoi" value="<?php echo h($row['EOInumber']); ?>">
                  <select name="status" aria-label="New status for EOI <?php echo h($row['EOInumber']); ?>">
                    <?php foreach ($statuses as $s): ?>
                      <option value="<?php echo h($s); ?>"<?php if ($row['Status'] === $s) { echo ' selected'; } ?>><?php echo h($s); ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit">Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

<?php endif; ?>
</main>

<?php include 'footer.inc'; ?>