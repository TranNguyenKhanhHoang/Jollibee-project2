<?php
require_once 'include/job_search.inc';

$pageTitle = "NovaCart | jobs";
$pageStylesheet = "styles/jobstyles.css";

$selectedTitle = isset($_GET['job_title']) && is_string($_GET['job_title']) ? trim($_GET['job_title']) : '';
$selectedCategory = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';

require_once "settings.php";
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect($host, $user, $pwd, $sql_db);

$categories = [];
$jobs = [];
$dbConnected = false;
$dbError = false;

if ($conn) {
    $dbConnected = true;
    $categories = fetchJobCategories($conn);

    // Do not filter the jobs table by category when 'Recruitment Process' is selected
    $filterCategory = ($selectedCategory === 'Recruitment Process') ? '' : $selectedCategory;
    $fetched = fetchJobsWithDetails($conn, $filterCategory, $selectedTitle);
    $jobs = $fetched['jobs'];
    $dbError = $fetched['error'];

    mysqli_close($conn);
}

include "include/header.inc";
?>
</head>

<body>
    <?php include 'include/nav.inc'; ?>

    <!-- ================= PAGE HERO BANNER ================= -->
    <section class="page-banner">
        <div class="container">
            <h1>NovaCart Jobs</h1>
            <p>Join the team building the future of online shopping</p>

            <div class="job-search">
                <form class="search-container" method="get" action="search_result.php" role="search" aria-label="Search open positions">
                    <label class="visually-hidden" for="category">Department or process</label>
                    <div class="search-category-wrap">
                        <span class="search-category-label" aria-hidden="true">All categories</span>
                        <select class="search-category" id="category" name="category" onchange="this.form.submit()">
                            <option value="" <?php echo $selectedCategory === '' ? 'selected' : ''; ?> hidden></option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo $selectedCategory === $cat ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="Recruitment Process" <?php echo $selectedCategory === 'Recruitment Process' ? 'selected' : ''; ?>>Recruitment Process</option>
                        </select>
                    </div>

                    <label class="visually-hidden" for="job_title">Search jobs by title or description</label>
                    <input type="search" id="job_title" name="job_title" placeholder="Job title or keyword"
                        value="<?php echo htmlspecialchars($selectedTitle, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit">
                        <span class="search-button-icon" aria-hidden="true"></span>
                        <span>Search</span>
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- ================= MAIN ================= -->
    <main>
        <aside class="sidebar-container">
            <div class="career-tips">
                <h3>Application Tips</h3>
                <p>Stand out from the crowd! Make sure your CV includes:</p>
                <ul>
                    <li>Links to your GitHub repository and live web projects.</li>
                    <li>Demonstrated knowledge of WCAG 2.1 web accessibility.</li>
                    <li>Clear examples of responsive layout development.</li>
                </ul>
            </div>

            <div class="aside-widget">
                <h3>Quick Checklist</h3>
                <p>Before submitting your application, double-check that you have:</p>
                <ul>
                    <li>Updated contact details &amp; LinkedIn profile.</li>
                    <li>PDF format resume (under 5MB).</li>
                    <li>Cover letter tailored to NovaCart values.</li>
                </ul>
            </div>

            <div class="aside-widget">
                <h3>Why Join Us?</h3>
                <p>We care about your growth and work-life balance:</p>
                <ul>
                    <li><span class="tag-badge">Flex</span> Hybrid work schedule</li>
                    <li><span class="tag-badge">Perks</span> Annual learning stipend</li>
                    <li><span class="tag-badge">Health</span> Full medical coverage</li>
                </ul>
            </div>

            <div class="aside-widget">
                <h3>Referral Program</h3>
                <p>Know someone great for our team? Refer a friend and earn bonuses!</p>
                <ul>
                    <li>Applicable to all open positions.</li>
                    <li>Attractive referral rewards upon passing probation.</li>
                    <li>Email referrals to <a href="mailto:referrals@novacart.com">referrals@novacart.com</a></li>
                </ul>
            </div>

            <div class="job-sidebar">
                <h3>Questions About a Role?</h3>
                <p>Our recruitment team is here to help you throughout the application process.</p>
                <p><strong>Email us:</strong> <a href="mailto:careers@novacart.com">careers@novacart.com</a></p>
                <p><strong>Office Hours:</strong> Mon - Fri, 9:00 AM - 5:00 PM</p>
            </div>
        </aside>

        <section class="open-positions">
            <h2>Open Positions</h2>

            <div class="card-job">
                <?php if (!$dbConnected): ?>
                    <p>Unable to connect to the jobs database.</p>
                <?php elseif ($dbError): ?>
                    <p>Could not load job listings. Please check the jobs table.</p>
                <?php elseif (!empty($jobs)): ?>
                    <?php foreach ($jobs as $row): ?>
                        <?php
                            $responsibilities = !empty($row['responsibilities']) ? $row['responsibilities'] : ['Not specified yet'];
                            $skills = !empty($row['skills']) ? $row['skills'] : ['Not specified yet'];
                            $requirementsHeading = ($row['reference_number'] === 'UX102')
                                ? 'Requirements:'
                                : 'Requirements &amp; Framework:';
                        ?>
                        <article class="card">
                            <h3><?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <ul>
                                <li><strong>Reference Number:</strong> <?php echo htmlspecialchars($row['reference_number'], ENT_QUOTES, 'UTF-8'); ?></li>
                                <li><strong>Category:</strong> <?php echo htmlspecialchars($row['category'], ENT_QUOTES, 'UTF-8'); ?></li>
                                <li><strong>Short Description:</strong> <?php echo htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8'); ?></li>
                                <li><strong>Salary:</strong> <?php echo htmlspecialchars(formatJobSalary($row), ENT_QUOTES, 'UTF-8'); ?></li>
                                <li><strong>Reporting Line:</strong> <?php echo htmlspecialchars($row['reporting_line'], ENT_QUOTES, 'UTF-8'); ?></li>
                                <li>
                                    <strong>Key Responsibilities:</strong>
                                    <ul>
                                        <?php foreach ($responsibilities as $resp): ?>
                                            <li><?php echo htmlspecialchars($resp, ENT_QUOTES, 'UTF-8'); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </li>
                                <li>
                                    <strong><?php echo $requirementsHeading; ?></strong>
                                    <ul>
                                        <?php foreach ($skills as $skill): ?>
                                            <li><?php echo htmlspecialchars($skill, ENT_QUOTES, 'UTF-8'); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </li>
                            </ul>
                            <a href="apply.php">Apply now →</a>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No matching jobs found.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="rp">
            <h2>Recruitment Process</h2>
            <ol>
                <li>Online Application</li>
                <li>HR &amp; Technical Interview</li>
                <li>Technical Test</li>
                <li>Final Offer &amp; Onboarding</li>
            </ol>
        </section>
    </main>

    <?php include 'include/footer.inc'; ?>
</body>
</html>