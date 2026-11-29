<?php
/*
 * manage.php - HR manager page (simple version)
 *
 * Only a logged-in manager can open this page. Features:
 *   1. List all EOIs                       4. Delete all EOIs of one job (asks "are you sure?")
 *   2. List by job reference               5. Change the status of an EOI
 *   3. List by first name, last name, both 6. Choose the field used to sort the list
 *
 * Security: login check, prepared statements, whitelists (sort field and status),
 *           changes only through POST, every value printed with htmlspecialchars().
 * Assumes settings.php defines $host, $user, $pwd, $sql_db and the eoi table uses the
 * column names of database_eoi.sql (EOInumber, JobRef, FirstName, LastName, DOB, ...).
 */
session_start();

// ---------- 1. Only logged-in managers may see this page (runs before any output) ----------
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
header('Cache-Control: no-store');           // after logout, the Back button must not show this page again

require_once 'settings.php';
mysqli_report(MYSQLI_REPORT_OFF);            // we check errors ourselves, visitors never see raw SQL errors

// ---------- 2. Small helper functions ----------
// Makes text safe to print inside HTML (stops XSS)
function h($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// Reads one text value from $_GET or $_POST; returns '' if it is missing
function get_text($source, $key) {
    return (isset($source[$key]) && is_string($source[$key])) ? trim($source[$key]) : '';
}

// Runs a prepared statement. $types is like 'ss' (s = string, i = integer), $params are the values.
// Returns the statement, or false if something went wrong (for example the table does not exist).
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

// ---------- 3. Allowed values (whitelists) ----------
$statuses   = ['New', 'Current', 'Final'];
$sortFields = [                              // real column name => label shown in the dropdown
    'EOInumber' => 'EOI number',
    'JobRef'    => 'Job reference',
    'FirstName' => 'First name',
    'LastName'  => 'Last name',
    'DOB'       => 'Date of birth',
    'Status'    => 'Status',
];

// ---------- 4. Read and check the search / sort boxes (they are sent with GET) ----------
$job   = get_text($_GET, 'job');
$first = get_text($_GET, 'first');
$last  = get_text($_GET, 'last');
$sort  = get_text($_GET, 'sort');
$order = get_text($_GET, 'order');

if (!array_key_exists($sort, $sortFields)) {   // anything not in the list falls back to the default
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

// ---------- 5. Connect to the database ----------
$message = '';       // success message
$error   = '';       // error message
$confirm = null;     // filled in when we must ask "are you sure?" before deleting
$rows    = [];       // the EOIs to show

$conn = @new mysqli($host, $user, $pwd, $sql_db);
if ($conn->connect_error) {
    $error = 'Cannot connect to the database. Please try again later.';
}

// ---------- 6. Actions that change data (only through POST) ----------
if (!$error && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = get_text($_POST, 'action');

    if ($action === 'change_status') {                         // feature 5: change an EOI status
        $id        = (int) get_text($_POST, 'eoi');
        $newStatus = get_text($_POST, 'status');
        if ($id > 0 && in_array($newStatus, $statuses, true)) {   // status must be New, Current or Final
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

    } elseif ($action === 'delete_ask') {                      // feature 4, step 1: count and ask "are you sure?"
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

    } elseif ($action === 'delete_confirm') {                  // feature 4, step 2: really delete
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

// ---------- 7. Load the list (features 1, 2, 3 and 6) ----------
if (!$error && $confirm === null && !$filterErrors) {
    $sql    = 'SELECT * FROM eoi';
    $where  = [];
    $types  = '';
    $params = [];

    if ($job !== '') {                                         // filter by job reference
        $where[]  = 'JobRef = ?';
        $types   .= 's';
        $params[] = $job;
    }
    if ($first !== '') {                                       // filter by first name
        $where[]  = 'FirstName LIKE ?';
        $types   .= 's';
        $params[] = '%' . $first . '%';
    }
    if ($last !== '') {                                        // filter by last name (with first name = both)
        $where[]  = 'LastName LIKE ?';
        $types   .= 's';
        $params[] = '%' . $last . '%';
    }
    if (count($where) > 0) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    // A column name cannot be sent as a "?" value, so we put it in the SQL text.
    // This is safe ONLY because $sort and $order were checked against the whitelist above.
    $sql .= " ORDER BY $sort $order";

    $stmt = run($conn, $sql, $types, $params);
    if ($stmt) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
    } else {
        $error = 'Could not read the EOI table. Has it been created yet?';
    }
}

if (!$conn->connect_error) {
    $conn->close();
}

// ---------- 8. The page ----------
$title       = 'Manage EOIs';
$description = 'LearnBridge HR: manage expressions of interest.';
$active      = 'manage.php';
include 'includes/header.inc';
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

  <!-- Delete: step 2, ask the manager to confirm -->
  <section class="manage-section">
    <h2>Are you sure?</h2>
    <p>This will permanently delete <strong><?php echo h($confirm['count']); ?></strong> EOI(s) for job
      <strong><?php echo h($confirm['job']); ?></strong>. It cannot be undone.</p>
    <form class="manage-form" method="post" action="manage.php">
      <input type="hidden" name="action" value="delete_confirm">
      <input type="hidden" name="job_ref" value="<?php echo h($confirm['job']); ?>">
      <button type="submit">Yes, delete them</button>
      <a href="manage.php">Cancel</a>
    </form>
  </section>

<?php else: ?>

  <!-- Search and sort (features 2, 3 and 6) -->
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

  <!-- Delete: step 1 (feature 4) -->
  <section class="manage-section">
    <h2>Delete all EOIs of a job</h2>
    <form class="manage-form" method="post" action="manage.php">
      <input type="hidden" name="action" value="delete_ask">
      <div>
        <label for="job_ref">Job reference</label>
        <input type="text" id="job_ref" name="job_ref">
      </div>
      <button type="submit">Delete...</button>
    </form>
  </section>

  <!-- Results (feature 1) -->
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
    <?php elseif (!$error): ?>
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
                <!-- Feature 5: the current search stays in the address, so the same list shows again -->
                <form method="post" action="manage.php?<?php echo h($_SERVER['QUERY_STRING']); ?>">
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

<?php include 'includes/footer.inc'; ?>