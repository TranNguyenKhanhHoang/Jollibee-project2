<?php
// Search role details and reference codes, allowing a small number of spelling mistakes.
function jobMatchesSearch($job, $searchTerm)
{
    $searchText = strtolower(trim($searchTerm));
    if ($searchText === '') {
        return true;
    }

    $jobText = implode(' ', array(
        isset($job['title']) ? $job['title'] : '',
        isset($job['reference_number']) ? $job['reference_number'] : '',
        isset($job['description']) ? $job['description'] : '',
        isset($job['salary']) ? $job['salary'] : '',
        isset($job['reporting_line']) ? $job['reporting_line'] : '',
        isset($job['skill_1']) ? $job['skill_1'] : '',
        isset($job['skill_2']) ? $job['skill_2'] : '',
        isset($job['responsibility_1']) ? $job['responsibility_1'] : '',
        isset($job['responsibility_2']) ? $job['responsibility_2'] : ''
    ));

    $normalizedSearch = strtolower(preg_replace('/[^a-z0-9]+/i', ' ', $searchText));
    $normalizedJob = strtolower(preg_replace('/[^a-z0-9]+/i', ' ', $jobText));
    $compactSearch = str_replace(' ', '', trim($normalizedSearch));
    $compactJob = str_replace(' ', '', trim($normalizedJob));
    $compactTitle = str_replace(' ', '', strtolower(preg_replace('/[^a-z0-9]+/i', ' ', isset($job['title']) ? $job['title'] : '')));
    $compactReference = str_replace(' ', '', strtolower(preg_replace('/[^a-z0-9]+/i', ' ', isset($job['reference_number']) ? $job['reference_number'] : '')));

    // Match short abbreviations only in titles and reference codes to avoid unrelated text matches.
    if ($compactSearch !== '' && strlen($compactSearch) <= 3 && strpos($normalizedSearch, ' ') === false) {
        if (strpos($compactTitle, $compactSearch) !== false || strpos($compactReference, $compactSearch) === 0) {
            return true;
        }
        return false;
    }

    // Match full phrases and codes such as FE102 or FE-102.
    if ($compactSearch !== '' && strpos($compactJob, $compactSearch) !== false) {
        return true;
    }

    $searchWords = preg_split('/\s+/', trim($normalizedSearch), -1, PREG_SPLIT_NO_EMPTY);

    // Ignore very short words such as "or" or "1" because they match almost anything.
    $searchWords = array_values(array_filter($searchWords, function ($word) {
        return strlen($word) > 2;
    }));
    if (empty($searchWords)) {
        return false;
    }
    $jobWords = preg_split('/\s+/', trim($normalizedJob), -1, PREG_SPLIT_NO_EMPTY);

    // Each typed word must match, with Levenshtein distance allowing small typos.
    foreach ($searchWords as $searchWord) {
        $wordMatches = false;

        foreach ($jobWords as $jobWord) {
            if (strpos($jobWord, $searchWord) !== false) {
                $wordMatches = true;
                break;
            }

            if (strlen($searchWord) > 2) {
                $maxDistance = strlen($searchWord) <= 4 ? 1 : 2;
                if (abs(strlen($jobWord) - strlen($searchWord)) <= $maxDistance
&& levenshtein($searchWord, $jobWord) <= $maxDistance) {
                    $wordMatches = true;
                    break;
                }
            }
        }

        if (!$wordMatches) {
            return false;
        }
    }

    return true;
}

$pageTitle = "NovaCart | jobs";
$pageStylesheet = "styles/jobstyles.css?v=20261202-compact-search";

// Keep the submitted search filters selected when the jobs page is opened with GET values.
$selectedTitle = isset($_GET['job_title']) && is_string($_GET['job_title']) ? trim($_GET['job_title']) : '';
$selectedCategory = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';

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

            <!-- Job search form: filters open positions by department and keyword. -->
            <div class="job-search">
                <form class="search-container" method="get" action="search_result.php" role="search" aria-label="Search open positions">
                    <label class="visually-hidden" for="category">Department or process</label>
                    <div class="search-category-wrap">
                        <!-- Keep the filter label fixed while the select stores the chosen filter value. -->
                        <span class="search-category-label" aria-hidden="true">All categories</span>
                        <!-- Choosing a filter immediately opens the matching results page. -->
                        <select class="search-category" id="category" name="category" onchange="this.form.submit()">
                            <!-- The empty hidden option keeps the default search unfiltered without appearing in the menu. -->
                            <option value="" <?php echo $selectedCategory === '' ? 'selected' : ''; ?> hidden></option>
                            <option value="Information Technology" <?php echo $selectedCategory === 'Information Technology' ? 'selected' : ''; ?>>Information Technology</option>
                            <option value="Business / Sales" <?php echo $selectedCategory === 'Business / Sales' ? 'selected' : ''; ?>>Business / Sales</option>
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
        <!-- ASIDE -->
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

        <!-- Job list: applies the same department and keyword filters as the search results page. -->
        <section class="open-positions">
            <h2>Open Positions</h2>

            <div class="card-job">
                <?php
                    require_once "settings.php";
mysqli_report(MYSQLI_REPORT_OFF);
                    $conn = @mysqli_connect($host, $user, $pwd, $sql_db);

                    if ($conn) {
                        $filters = array();

                        // Keywords are matched in PHP so codes and small typos work.


                        // Match the selected department through the job reference numbers.
                        if ($selectedCategory === 'Information Technology') {
                            $filters[] = "reference_number IN ('FE102', 'UX102', 'UX201')";
                        } elseif ($selectedCategory === 'Business / Sales') {
                            $filters[] = "reference_number IN ('PL102', 'PL305')";
                        }

                        $query = "SELECT * FROM jobs";
                        if (!empty($filters)) {
                            $query .= " WHERE " . implode(" AND ", $filters);
                        }
                        $query .= " ORDER BY job_id";

                        $result = mysqli_query($conn, $query);

                        if ($result && mysqli_num_rows($result) > 0) {
                            $foundMatch = false;
                            while ($row = mysqli_fetch_assoc($result)) {
                                if (!jobMatchesSearch($row, $selectedTitle)) {
                                    continue;
                                }
                                $foundMatch = true;

                                // Render the job details and nested lists from the matching database row.
                                // Use the supplied HTML details when the database responsibility fields are still empty.
                                $jobCode = $row['reference_number'];
                                if ($jobCode === 'UX201') {
                                    $jobCode = 'UX102';
                                } elseif ($jobCode === 'PL305') {
                                    $jobCode = 'PL102';
                                }

                                $responsibilityDefaults = array(
                                    'FE102' => array('Develop user-facing features using modern web technologies.', 'Ensure the technical feasibility of UI/UX designs.'),
                                    'UX102' => array('Design user flows, wireframes, prototypes, and high-fidelity mockups.', 'Collaborate with developers to ensure design integrity.'),
                                    'PL102' => array('Upload and manage product inventories, descriptions, and pricing data.', 'Optimize listings for search visibility and conversion rates.')
                                );

                                $defaultResponsibilities = isset($responsibilityDefaults[$jobCode]) ? $responsibilityDefaults[$jobCode] : array('Not specified yet', 'Not specified yet');
$responsibility1 = !empty($row['responsibility_1']) ? $row['responsibility_1'] : $defaultResponsibilities[0];
                                $responsibility2 = !empty($row['responsibility_2']) ? $row['responsibility_2'] : $defaultResponsibilities[1];
                                $skill1 = !empty($row['skill_1']) ? $row['skill_1'] : 'Not specified yet';
                                $skill2 = !empty($row['skill_2']) ? $row['skill_2'] : 'Not specified yet';
                                $requirementsHeading = $jobCode === 'UX102' ? 'Requirements:' : 'Requirements &amp; Framework:';

                                echo '<article class="card">';
                                echo '<h3>' . htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') . '</h3>';
                                echo '<ul>';
                                echo '<li><strong>Reference Number:</strong> ' . htmlspecialchars($row['reference_number'], ENT_QUOTES, 'UTF-8') . '</li>';
                                echo '<li><strong>Short Description:</strong> ' . htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8') . '</li>';
                                echo '<li><strong>Salary:</strong> ' . htmlspecialchars($row['salary'], ENT_QUOTES, 'UTF-8') . '</li>';
                                echo '<li><strong>Reporting Line:</strong> ' . htmlspecialchars($row['reporting_line'], ENT_QUOTES, 'UTF-8') . '</li>';
                                echo '<li><strong>Key Responsibilities:</strong><ul>';
                                echo '<li>' . htmlspecialchars($responsibility1, ENT_QUOTES, 'UTF-8') . '</li>';
                                echo '<li>' . htmlspecialchars($responsibility2, ENT_QUOTES, 'UTF-8') . '</li>';
                                echo '</ul></li>';
                                echo '<li><strong>' . $requirementsHeading . '</strong><ul>';
                                echo '<li>' . htmlspecialchars($skill1, ENT_QUOTES, 'UTF-8') . '</li>';
                                echo '<li>' . htmlspecialchars($skill2, ENT_QUOTES, 'UTF-8') . '</li>';
                                echo '</ul></li>';
                                echo '</ul>';
                                echo '<a href="apply.php">Apply now →</a>';
                                echo '</article>';
                            }

                            if (!$foundMatch) {
                                echo '<p>No matching jobs found.</p>';
                            }
                        } elseif ($result) {
                            echo '<p>No matching jobs found.</p>';
                        } else {
                            echo '<p>Could not load job listings. Please check the jobs table.</p>';
                        }

                        mysqli_close($conn);
                    } else {
                        echo '<p>Unable to connect to the jobs database.</p>';
                    }
                ?>
            </div>
        </section>
<!-- Recruitment Process -->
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