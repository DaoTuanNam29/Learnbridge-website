<?php
require_once 'settings.php';
$conn = mysqli_connect($host, $user, $pwd, $sql_db);
if (!$conn) {
    die("<p>Database connection failed. Please try again later.</p>");
}
mysqli_set_charset($conn, 'utf8mb4');

function h($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function print_list($text, $tag = 'ul') {
    $items = array_filter(array_map('trim', explode("\n", (string)$text)));
    echo "<$tag>";
    foreach ($items as $item) {
        echo '<li>' . h($item) . '</li>';
    }
    echo "</$tag>";
}

$result = mysqli_query($conn, "SELECT * FROM jobs ORDER BY position_no");

$title       = 'Job Description';
$description = 'Available job positions at LearnBridge Technologies.';
$active      = 'jobs.php';
include 'header.inc';
?>

  <main class="main">
    <h1 class="page-title">Available Jobs</h1>
    <p class="page-note">Join LearnBridge Technologies and help us make online education accessible to everyone.</p>

    <form class="search-container" action="search.php" method="get" role="search">
      <input type="search" name="q" placeholder="Search jobs..." class="search-input" aria-label="Search jobs">
      <button type="submit" class="search-input">Search</button>
    </form>

<?php if ($result && mysqli_num_rows($result) > 0): ?>
  <?php while ($job = mysqli_fetch_assoc($result)): ?>
    <section class="job" id="<?php echo h($job['job_ref']); ?>">
      <h2>Job Position <?php echo (int)$job['position_no']; ?></h2>
      <h3><?php echo h($job['title']); ?></h3>
      <p><strong>Reference Number:</strong> <?php echo h($job['job_ref']); ?></p>
      <p><?php echo h($job['description']); ?></p>
      <p><strong>Salary:</strong> <?php echo h($job['salary']); ?></p>
      <p><strong>Reports to:</strong> <?php echo h($job['reports_to']); ?></p>

      <section>
        <h4>Key Responsibilities</h4>
        <?php print_list($job['responsibilities'], 'ol'); ?>
      </section>

      <section>
        <h4>Requirements</h4>
        <p><strong>Essential:</strong></p>
        <?php print_list($job['essential']); ?>
        <p><strong>Preferable:</strong></p>
        <?php print_list($job['preferable']); ?>
      </section>

      <p><a href="apply.php?job=<?php echo urlencode($job['job_ref']); ?>" class="apply-button">Apply for this job</a></p>
    </section>
  <?php endwhile; ?>
<?php else: ?>
    <p>No jobs are available at the moment.</p>
<?php endif; ?>

    <aside>
      <h3>Why Join Us?</h3>
      <ul>
        <li>Flexible working arrangements.</li>
        <li>Friendly and supportive team.</li>
        <li>Opportunities to learn new skills.</li>
        <li>Help improve online education.</li>
      </ul>
    </aside>
  </main>
<?php mysqli_close($conn); ?>
<?php include 'footer.inc'; ?>