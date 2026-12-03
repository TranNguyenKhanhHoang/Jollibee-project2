<?php
// Accept POST requests only; redirect direct access to the application form.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: apply.php");
    exit;
}

// Normalize input here; escape values only when rendering HTML.
function clean_input($value): string { return trim((string)$value); }
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8"); }

$jobref = clean_input($_POST["jobref"] ?? "");
$position = clean_input($_POST["position"] ?? "");
$firstname = clean_input($_POST["firstname"] ?? "");
$lastname = clean_input($_POST["lastname"] ?? "");
$dobInput = clean_input($_POST["dob"] ?? "");
$gender = clean_input($_POST["gender"] ?? "");
$street = clean_input($_POST["street"] ?? "");
$suburb = clean_input($_POST["suburb"] ?? "");
$state = clean_input($_POST["state"] ?? "");
$postcode = clean_input($_POST["postcode"] ?? "");
$email = clean_input($_POST["email"] ?? "");
$phone = clean_input($_POST["phone"] ?? "");
$otherskills = clean_input($_POST["otherskills"] ?? "");
$skills = $_POST["skills"] ?? [];

$errors = [];
$positions = ["Front-End Web Developer", "UX/UI Designer", "Digital Marketing Specialist"];
$genders = ["Female", "Male", "Other", "Prefer not to say"];
$states = ["VIC", "NSW", "QLD", "NT", "WA", "SA", "TAS", "ACT"];
$allowedSkills = ["HTML5", "CSS3", "JavaScript", "Responsive design", "Accessibility", "Figma", "User research", "SEO/SEM", "Social media marketing", "Analytics"];

$allowedJobrefs = ["FE102", "UX102", "PL102"];

if (!in_array(strtoupper($jobref), $allowedJobrefs, true)) {
    $errors[] = "Job reference must contain exactly 5 letters or numbers.";
} else {
    $jobref = strtoupper($jobref);
}
if (!in_array($position, $positions, true)) $errors[] = "Select a valid position.";
if ($firstname === "" || strlen($firstname) > 20 || !preg_match("/^[A-Za-z]+$/", $firstname)) $errors[] = "First name is required and must contain up to 20 letters.";
if ($lastname === "" || strlen($lastname) > 20 || !preg_match("/^[A-Za-z]+$/", $lastname)) $errors[] = "Last name is required and must contain up to 20 letters.";
$date = DateTime::createFromFormat('!d/m/Y', $dobInput);
$dateErrors = DateTime::getLastErrors();
if (!$date || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count'])) || $date->format('d/m/Y') !== $dobInput) {
    $errors[] = "Enter a valid date of birth in dd/mm/yyyy format.";
} else { $dob = $date->format('Y-m-d'); }
if (!in_array($gender, $genders, true)) $errors[] = "Select a valid gender option.";
if ($street === "" || strlen($street) > 40) $errors[] = "Street address is required and must be at most 40 characters.";
if ($suburb === "" || strlen($suburb) > 40) $errors[] = "Suburb/town is required and must be at most 40 characters.";
if (!in_array($state, $states, true)) $errors[] = "Select a valid state.";
if (!preg_match("/^[0-9]{4}$/", $postcode)) $errors[] = "Postcode must contain exactly 4 digits.";
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) $errors[] = "Enter a valid email address (maximum 254 characters).";
if (!preg_match("/^[0-9]{8,12}$/", $phone)) $errors[] = "Phone number must contain 8 to 12 digits.";
if (!is_array($skills)) { $skills = []; $errors[] = "Invalid skills selection."; }
else {
    $skills = array_values(array_unique(array_map('clean_input', $skills)));
    if (!$skills) $errors[] = "Select at least one skill.";
    foreach ($skills as $skill) if (!in_array($skill, $allowedSkills, true)) { $errors[] = "One or more selected skills are invalid."; break; }
}
if (strlen($otherskills) > 5000) $errors[] = "Other skills must be at most 5000 characters.";

$eoiNumber = null;
if (!$errors) {
    require_once __DIR__ . "/settings.php";

    $sql = "INSERT INTO eoi
        (jobref, position, firstname, lastname, dob, gender, street, suburb,
         state, postcode, email, phone, skills, otherskills)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        $skillsJson = json_encode($skills, JSON_UNESCAPED_UNICODE);

        mysqli_stmt_bind_param(
            $stmt,
            "ssssssssssssss",
            $jobref,
            $position,
            $firstname,
            $lastname,
            $dob,
            $gender,
            $street,
            $suburb,
            $state,
            $postcode,
            $email,
            $phone,
            $skillsJson,
            $otherskills
        );

        if (mysqli_stmt_execute($stmt)) {
            $eoiNumber = mysqli_insert_id($conn);
        } else {
            error_log("EOI insert failed: " . mysqli_stmt_error($stmt));
            $errors[] = "We could not save your application right now. Please try again later.";
        }

        mysqli_stmt_close($stmt);
    } else {
        error_log("EOI statement preparation failed: " . mysqli_error($conn));
        $errors[] = "We could not save your application right now. Please try again later.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application details | NovaCart Careers</title>
    <link rel="stylesheet" href="styles/styles.css">
    <link rel="stylesheet" href="styles/applystyle.css">
    <link rel="stylesheet" href="styles/processstyle.css">
</head>
<body>

<header class = "process-hero">
    <h1>NovaCart Careers</h1>
    <p>Application details</p>
</header>

<main class="confirmation">
<?php if ($errors): ?>
    <h2>Please check your information</h2>
    <div class="error">
        <ul>
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <div class="actions">
        <a href="apply.php">Return to form</a>
    </div>
<?php else: ?>
    <h2>Application submitted successfully</h2>
    <p>Your application has been saved. Your EOI number is <strong><?= e($eoiNumber) ?></strong>.</p>

    <div class="application-card">
        <div class="application-top">
            <h2><?= e($firstname) ?> <?= e($lastname) ?></h2>
            <p><?= e($position) ?> · Reference <?= e($jobref) ?></p>
        </div>

        <div class="application-columns">
            <div class="application-side">
                <section class="application-group">
                    <h3>Contact</h3>
                    <div class="application-item"><strong>Email</strong><?= e($email) ?></div>
                    <div class="application-item"><strong>Phone</strong><?= e($phone) ?></div>
                </section>

                <section class="application-group">
                    <h3>Personal details</h3>
                    <div class="application-item"><strong>Date of birth</strong><?= e($dobInput) ?></div>
                    <div class="application-item"><strong>Gender</strong><?= e($gender) ?></div>
                </section>

                <section class="application-group">
                    <h3>Address</h3>
                    <div class="application-item"><strong>Street</strong><?= e($street) ?></div>
                    <div class="application-item"><strong>Suburb / Town</strong><?= e($suburb) ?></div>
                    <div class="application-item"><strong>State / Postcode</strong><?= e($state) ?> <?= e($postcode) ?></div>
                </section>
            </div>

            <div class="application-content">
                <section class="application-group">
                    <h3>Position</h3>
                    <div class="application-item"><strong>Applied for</strong><?= e($position) ?></div>
                    <div class="application-item"><strong>Job reference</strong><?= e($jobref) ?></div>
                </section>

                <section class="application-group">
                    <h3>Skills</h3>
                    <div class="application-tags">
                    <?php foreach ($skills as $skill): ?>
                        <span><?= e($skill) ?></span>
                    <?php endforeach; ?>
                    </div>
                </section>

                <?php if ($otherskills !== ""): ?>
                    <section class="application-group">
                        <h3>Other skills</h3>
                        <p><?= nl2br(e($otherskills)) ?></p>
                    </section>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="actions">
        <a href="apply.php">Go back and edit</a>
        <p class="print-note">*To print this page, press Ctrl + P.</p>
    </div>
<?php endif; ?>
</main>
<?php include 'include/footer.inc'; ?>
</body>
</html>
