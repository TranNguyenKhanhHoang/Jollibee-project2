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
    $normalizedTitle = strtolower(preg_replace('/[^a-z0-9]+/i', ' ', isset($job['title']) ? $job['title'] : ''));
    $titleWords = preg_split('/\s+/', trim($normalizedTitle), -1, PREG_SPLIT_NO_EMPTY);
    $compactReference = str_replace(' ', '', strtolower(preg_replace('/[^a-z0-9]+/i', ' ', isset($job['reference_number']) ? $job['reference_number'] : '')));

    // Match short abbreviations only at the start of title words or reference codes to avoid false mid-word matches (e.g., "pl" in "application").
    if ($compactSearch !== '' && strlen($compactSearch) <= 3 && strpos($normalizedSearch, ' ') === false) {
        foreach ($titleWords as $titleWord) {
            if (strpos($titleWord, $compactSearch) === 0) {
                return true;
            }
        }
        if (strpos($compactReference, $compactSearch) === 0) {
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

$pageTitle = "NovaCart | Search Results";
$pageStylesheet = "styles/search_result.css";

// Keep the submitted search values visible in the shared banner search form.
$selectedTitle = isset($_GET['job_title']) && is_string($_GET['job_title']) ? trim($_GET['job_title']) : '';
$selectedCategory = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$isRecruitmentProcess = $selectedCategory === 'Recruitment Process';
$hasSearchCriteria = $selectedTitle !== '' || in_array($selectedCategory, array(
    'Information Technology',
    'Business / Sales',
    'Recruitment Process'
), true);
$recruitmentSteps = array(
    'Online Application',
    'HR & Technical Interview',
    'Technical Test',
    'Final Offer & Onboarding'
);
$showRecruitmentProcess = $isRecruitmentProcess && $selectedTitle === '';

// Search the recruitment steps too, so unrelated keywords show the normal no-results message.
if ($isRecruitmentProcess && $selectedTitle !== '') {
    $processSearchRecord = array(
        'title' => 'Recruitment Process ' . implode(' ', $recruitmentSteps),
        'description' => implode(' ', $recruitmentSteps)
    );
    $showRecruitmentProcess = jobMatchesSearch($processSearchRecord, $selectedTitle);
}

$jobs = array();
$databaseError = false;

// Do not load every job when the filter is only showing its All categories placeholder.
if ($hasSearchCriteria && !$isRecruitmentProcess) {
    require_once "settings.php";
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @mysqli_connect($host, $user, $pwd, $sql_db);

    if ($conn) {
        // Search job details and narrow department choices by their reference numbers.
        $filters = array();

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

        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                if (jobMatchesSearch($row, $selectedTitle)) {
                    $jobs[] = $row;
                }
            }
        } else {
            $databaseError = true;
        }

        mysqli_close($conn);
    } else {
$databaseError = true;
    }
}

include "include/header.inc";
?>
    <link rel="stylesheet" href="styles/search_result.css">
</head>

<body>
    <?php include 'include/nav.inc'; ?>

    <!-- Search banner: shares the same layout and search controls as jobs.php. -->
    <section class="page-banner">
        <div class="container">
            <h1>NovaCart Jobs</h1>
            <p>Join the team building the future of online shopping</p>

            <div class="job-search">
                <form class="search-container" method="get" action="search_result.php" role="search" aria-label="Search open positions">
                    <label class="visually-hidden" for="category">Department or process</label>
                    <div class="search-category-wrap">
                        <!-- Keep the filter label fixed while the select stores the chosen filter value. -->
                        <span class="search-category-label" aria-hidden="true">All categories</span>
                        <!-- Choosing a filter immediately refreshes this results page. -->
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

    <!-- Show the recruitment steps when that filter is selected; otherwise show matching jobs. -->
    <main class="search-results-main">
        <?php if ($showRecruitmentProcess): ?>
            <!-- Recruitment steps: match the sequence shown on the main jobs page. -->
            <section class="rp search-results-process">
                <h2>Recruitment Process</h2>
                <ol>
<?php foreach ($recruitmentSteps as $step): ?>
                        <li><?php echo htmlspecialchars($step, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ol>
            </section>
        <?php elseif (!$hasSearchCriteria): ?>
            <!-- Ask for a real search choice instead of treating the All categories label as a search. -->
            <section class="open-positions search-results-positions">
                <h2>Search Jobs</h2>
                <p class="search-results-empty">Enter a job title or keyword, or choose a department to see matching positions.</p>
            </section>
        <?php elseif ($isRecruitmentProcess): ?>
            <!-- The term did not match any recruitment step. -->
            <section class="open-positions search-results-positions">
                <h2>Recruitment Process</h2>
                <p class="search-results-empty">No matching jobs found. Try a different keyword or category.</p>
            </section>
        <?php else: ?>
        <!-- Job results: reuse the same card style as each position on jobs.php. -->
        <section class="open-positions search-results-positions">
            <h2>Open Positions</h2>

            <div class="card-job">
                <?php if ($databaseError): ?>
                    <p class="search-results-empty">Could not load job listings. Please check the jobs table.</p>
                <?php elseif (count($jobs) > 0): ?>
                    <?php foreach ($jobs as $row): ?>
                        <?php
                            // Use the supplied HTML responsibilities if the database fields are still empty.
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
                            $requirementsHeading = $jobCode === 'UX102' ? 'Requirements:' : 'Requirements & Framework:';
                        ?>
                        <!-- Job result card: uses the same card style as each position on jobs.php. -->
                        <article class="card">
                            <h3><?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <ul>
                                <li><strong>Reference Number:</strong> <?php echo htmlspecialchars($row['reference_number'], ENT_QUOTES, 'UTF-8'); ?></li>
                                <li><strong>Short Description:</strong> <?php echo htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8'); ?></li>
                                <li><strong>Salary:</strong> <?php echo htmlspecialchars($row['salary'], ENT_QUOTES, 'UTF-8'); ?></li>
                                <li><strong>Reporting Line:</strong> <?php echo htmlspecialchars($row['reporting_line'], ENT_QUOTES, 'UTF-8'); ?></li>
                                <li>
                                    <strong>Key Responsibilities:</strong>
                                    <ul>
                                        <li><?php echo htmlspecialchars($responsibility1, ENT_QUOTES, 'UTF-8'); ?></li>
                                        <li><?php echo htmlspecialchars($responsibility2, ENT_QUOTES, 'UTF-8'); ?></li>
                                    </ul>
                                </li>
                                <li>
                                    <strong><?php echo htmlspecialchars($requirementsHeading, ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <ul>
                                        <li><?php echo htmlspecialchars($skill1, ENT_QUOTES, 'UTF-8'); ?></li>
                                        <li><?php echo htmlspecialchars($skill2, ENT_QUOTES, 'UTF-8'); ?></li>
                                    </ul>
                                </li>
                            </ul>
                            <a href="apply.php">Apply now →</a>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="search-results-empty">No matching jobs found. Try a different keyword or category.</p>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>
        <a class="search-results-back" href="jobs.php">← Back to NovaCart Jobs</a>
    </main>

    <?php include 'include/footer.inc'; ?>
</body>
</html>