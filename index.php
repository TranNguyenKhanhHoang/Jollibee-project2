<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$isAdmin = !empty($_SESSION["loggedin"])
    && $_SESSION["loggedin"] === true;

$isRegularUser = !empty($_SESSION["user"]);

$accountName = "";
if ($isAdmin) {
    $accountName = (string)($_SESSION["username"] ?? "Admin");
} elseif ($isRegularUser) {
    $accountName = (string)$_SESSION["user"];
}

$flashSuccess = (string)($_SESSION["flash_success"] ?? "");
unset($_SESSION["flash_success"]);

$pageTitle = "NovaCart | Home";
include "include/header.inc" ;
include 'include/nav.inc';

?>

<main>

<?php if ($flashSuccess !== "" || $isAdmin || $isRegularUser): ?>
    <div class="home-account">
        <?php if ($flashSuccess !== ""): ?>
            <p class="account-message" role="status">
                <?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8") ?>
            </p>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
            <span>
                Welcome, <strong><?= htmlspecialchars($accountName, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8") ?></strong>
            </span>
            <a href="manage.php">Manage EOIs</a>
            <a href="logout.php">Logout</a>

        <?php elseif ($isRegularUser): ?>
            <span>
                Logged in as <strong><?= htmlspecialchars($accountName, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8") ?></strong>
            </span>
            <a href="logout.php">Logout</a>

        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="signup.php">Sign Up</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="home-account">
        <a href="login.php">Login</a>
        <a href="signup.php">Sign Up</a>
    </div>
<?php endif; ?>

    <!-- Hero -->
    <section class="hero">

        <div class="hero-text">

            <h1>Build the Future of Online Shopping</h1>

            <p>
                Join NovaCart and help us build secure,
                accessible and innovative digital shopping
                experiences for millions of customers.
            </p>

            <div class="buttons">

                <a href="jobs.php" class="btn">
                    Explore Jobs
                </a>

                <a href="apply.php" class="btn btn-outline">
                    Apply Now
                </a>

                <a href="about.php" class="btn">
                    About Us
                </a>

            </div>

        </div>

        <div class="hero-image">

            <img src="images/novacartphoto.jpg"
                alt="NovaCart employees working together">

        </div>

    </section>

    <!-- About -->
    <section class="about container">

        <h2>About NovaCart</h2>

        <p>
            NovaCart is an Australian e-commerce platform that
            helps businesses build engaging online shopping
            experiences. We value innovation, collaboration and
            customer satisfaction while creating accessible and
            user-friendly digital solutions.
        </p>

    </section>

    <!-- Benefits -->
    <section class="benefits container">

        <h2>Why Join NovaCart?</h2>

        <div class="card-container">

            <article class="card">

                <h3>Career Growth</h3>

                <p>Continuous learning and professional development.</p>

            </article>

            <article class="card">

                <h3>Flexible Working</h3>

                <p>Hybrid work environment supporting work-life balance.</p>

            </article>

            <article class="card">

                <h3>Competitive Benefits</h3>

                <p>Attractive salary, bonus and wellness programs.</p>

            </article>

        </div>

    </section>

    <!-- Featured Jobs -->
    <section class="featured container">

        <h2>Featured Careers</h2>

        <div class="card-container">

            <article class="card">

                <h3>Front-End Web Developer</h3>

                <p>Build responsive and accessible websites using HTML5 and CSS3.</p>

                <a href="jobs.php">View Position →</a>

            </article>

            <article class="card">

                <h3>UX/UI Designer</h3>

                <p>Design beautiful interfaces for online shopping.</p>

                <a href="jobs.php">View Position →</a>

            </article>

            <article class="card">

                <h3>Digital Marketing Specialist</h3>

                <p>Develop creative campaigns to grow our digital presence.</p>

                <a href="jobs.php">View Position →</a>

            </article>

        </div>

    </section>

    <!-- Statistics -->
    <section class="stats">

        <div class="container card-container">

            <div class="stat">
                <h2>100K+</h2>
                <p>Happy Customers</p>
            </div>

            <div class="stat">
                <h2>500+</h2>
                <p>Business Partners</p>
            </div>

            <div class="stat">
                <h2>50+</h2>
                <p>Employees</p>
            </div>

            <div class="stat">
                <h2>24/7</h2>
                <p>Customer Support</p>
            </div>

        </div>

    </section>

    <!-- Values -->
    <section class="values container">

        <h2>Our Values</h2>

        <ul>

            <li>Innovation</li>

            <li>Customer First</li>

            <li>Integrity</li>

            <li>Collaboration</li>

        </ul>

    </section>

    <!-- CTA -->
    <section class="cta">

        <div class="container">

            <h2>Ready to Join NovaCart?</h2>

            <p>
                Build your future with one of Australia's
                fastest-growing e-commerce companies.
            </p>

            <a href="apply.php" class="btn">
                Apply Today
            </a>

        </div>

    </section>

</main>

<?php include "include/footer.inc"; ?>