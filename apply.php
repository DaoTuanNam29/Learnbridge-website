<?php
/*
  apply.php - Job application form
  Author: Dao Tuan Nam
  Acknowledgements: W3Schools (HTML forms); Claude (Anthropic) used
  for reviewing and suggestions, which I checked and adapted myself.
*/
// Pre-fill the job reference when coming from "Apply for this job" on jobs.php
$prefRef = '';
if (isset($_GET['job']) && is_string($_GET['job']) && preg_match('/^[A-Za-z0-9]{5}$/', $_GET['job'])) {
    $prefRef = $_GET['job'];
}

$title = "Apply";
$description = "Apply for a job at LearnBridge Technologies.";
$active = "apply.php";
include 'header.inc';
?>

  <main class="main">
    <h1 class="page-title">Job Application</h1>
    <p class="page-note">All fields are required except “Other skills”.</p>

    <!-- All validation is done on the server (process_eoi.php); no HTML validation attributes are used -->
    <form class="apply-form" action="process_eoi.php" method="post" novalidate>

      <div class="field full">
        <label for="ref">Job reference number</label>
        <input type="text" id="ref" name="ref" value="<?php echo htmlspecialchars($prefRef); ?>">
      </div>

      <div class="field">
        <label for="first">First name</label>
        <input type="text" id="first" name="first">
      </div>

      <div class="field">
        <label for="last">Last name</label>
        <input type="text" id="last" name="last">
      </div>

      <div class="field">
        <label for="dob">Date of birth (dd/mm/yyyy)</label>
        <input type="text" id="dob" name="dob" placeholder="dd/mm/yyyy">
      </div>

      <fieldset class="field">
        <legend>Gender</legend>
        <input type="radio" id="female" name="gender" value="female">
        <label for="female">Female</label>
        <input type="radio" id="male" name="gender" value="male">
        <label for="male">Male</label>
        <input type="radio" id="other" name="gender" value="other">
        <label for="other">Other</label>
      </fieldset>

      <div class="field full">
        <label for="street">Street address</label>
        <input type="text" id="street" name="street">
      </div>

      <div class="field">
        <label for="suburb">Suburb/Town</label>
        <input type="text" id="suburb" name="suburb">
      </div>

      <div class="field">
        <label for="state">State</label>
        <select id="state" name="state">
          <option value="">Select a state</option>
          <option value="VIC">VIC</option>
          <option value="NSW">NSW</option>
          <option value="QLD">QLD</option>
          <option value="NT">NT</option>
          <option value="WA">WA</option>
          <option value="SA">SA</option>
          <option value="TAS">TAS</option>
          <option value="ACT">ACT</option>
        </select>
      </div>

      <div class="field">
        <label for="postcode">Postcode</label>
        <input type="text" id="postcode" name="postcode">
      </div>

      <div class="field">
        <label for="email">Email</label>
        <input type="text" id="email" name="email">
      </div>

      <div class="field full">
        <label for="phone">Phone number</label>
        <input type="text" id="phone" name="phone">
      </div>

      <fieldset class="field full">
        <legend>Skills</legend>
        <input type="checkbox" id="html" name="skills[]" value="html">
        <label for="html">HTML</label>
        <input type="checkbox" id="css" name="skills[]" value="css">
        <label for="css">CSS</label>
        <input type="checkbox" id="design" name="skills[]" value="design">
        <label for="design">UX design</label>
        <input type="checkbox" id="access" name="skills[]" value="accessibility">
        <label for="access">Accessibility</label>
      </fieldset>

      <div class="field full">
        <label for="other-skills">Other skills</label>
        <textarea id="other-skills" name="other_skills" rows="4"></textarea>
      </div>

      <button type="submit" class="submit-btn">Submit application</button>
    </form>
  </main>

  <?php include 'footer.inc'; ?>