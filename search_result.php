<?php
// Load shared search, category, job-fetching, and salary-formatting helpers.
require_once 'include/job_search.inc';

$pageTitle = "NovaCart | Search Results";
$pageStylesheet = "styles/search_result.css";

// Read and trim GET search parameters safely.
$selectedTitle = isset($_GET['job_title']) && is_string($_GET['job_title']) ? trim($_GET['job_title']) : '';
$selectedCategory = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';

// Ordered steps displayed when viewing the Recruitment Process section.
$recruitmentSteps = [
    'Online Application',
    'HR & Technical Interview',
    'Technical Test',
    'Final Offer & Onboarding',
];

$isRecruitmentProcess = ($selectedCategory === 'Recruitment Process');

// Connect to MySQL with warning suppression so connection issues can be handled cleanly.
require_once "settings.php";
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect($host, $user, $pwd, $sql_db);

$categories = [];
$jobs = [];
$databaseError = false;

$hasSearchCriteria = ($selectedTitle !== '') || ($selectedCategory !== '');
$showRecruitmentProcess = false;

if ($conn) {
    // Load active categories dynamically for the filter dropdown.
    $categories = fetchJobCategories($conn);

    if ($isRecruitmentProcess) {
        if ($selectedTitle === '') {
            $showRecruitmentProcess = true;
        } else {
            // Only show recruitment steps when the query matches actual recruitment process words,
            // never short job/reference codes like "fe" or "pl".
            $normQuery = normalizeSearchText($selectedTitle);
            $compactQuery = str_replace(' ', '', $normQuery);
            $blockedCodes = ['fe', 'pl', 'ux', 'ui', 'it', 'fe102', 'pl102', 'ux102'];

            if ($normQuery !== '' && !in_array($compactQuery, $blockedCodes, true)) {
                $processWords = preg_split(
                    '/\s+/',
                    normalizeSearchText('Recruitment Process ' . implode(' ', $recruitmentSteps)),
                    -1,
                    PREG_SPLIT_NO_EMPTY
                ) ?: [];
                $queryTokens = preg_split('/\s+/', $normQuery, -1, PREG_SPLIT_NO_EMPTY) ?: [];

                $allMatchProcess = !empty($queryTokens);
                foreach ($queryTokens as $tok) {
                    $tokMatched = false;
                    if (strlen($tok) >= 3) {
                        foreach ($processWords as $pw) {
                            if (strpos($pw, $tok) !== false) {
                                $tokMatched = true;
                                break;
                            }
                            if (strlen($tok) >= 4
                                && abs(strlen($pw) - strlen($tok)) <= 1
                                && editDistanceWithTranspose($tok, $pw) <= 1) {
                                $tokMatched = true;
                                break;
                            }
                        }
                    }
                    if (!$tokMatched) {
                        $allMatchProcess = false;
                        break;
                    }
                }
                $showRecruitmentProcess = $allMatchProcess;
            }
        }
    } elseif ($hasSearchCriteria) {
        // Fetch matching jobs along with their normalized responsibilities and skills.
        $fetched = fetchJobsWithDetails($conn, $selectedCategory, $selectedTitle);
        $jobs = $fetched['jobs'];
        $databaseError = $fetched['error'];
    }

    mysqli_close($conn);
} else {
    if ($hasSearchCriteria && !$isRecruitmentProcess) {
        $databaseError = true;
    }
}

include "include/header.inc";
?>
    <link rel="stylesheet" href="styles/search_result.css">
</head>

<body>
    <?php include 'include/nav.inc'; ?>

    <!-- Hero banner and search form -->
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

    <!-- Main search results container -->
    <main class="search-results-main">
        <?php if ($showRecruitmentProcess): ?>
            <section class="rp search-results-process">
                <h2>Recruitment Process</h2>
                <ol>
                    <?php foreach ($recruitmentSteps as $step): ?>
                        <li><?php echo htmlspecialchars($step, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ol>
            </section>
        <?php elseif (!$hasSearchCriteria): ?>
            <section class="open-positions search-results-positions">
                <h2>Search Jobs</h2>
                <p class="search-results-empty">Enter a job title or keyword, or choose a department to see matching positions.</p>
            </section>
        <?php elseif ($isRecruitmentProcess): ?>
            <section class="open-positions search-results-positions">
                <h2>Recruitment Process</h2>
                <p class="search-results-empty">No matching jobs found. Try a different keyword or category.</p>
            </section>
        <?php else: ?>
            <section class="open-positions search-results-positions">
                <h2>Open Positions</h2>

                <div class="card-job">
                    <?php if ($databaseError): ?>
                        <p class="search-results-empty">Could not load job listings. Please check the jobs table.</p>
                    <?php elseif (!empty($jobs)): ?>
                        <?php foreach ($jobs as $row): ?>
                            <?php
                                $responsibilities = !empty($row['responsibilities']) ? $row['responsibilities'] : ['Not specified yet'];
                                $skills = !empty($row['skills']) ? $row['skills'] : ['Not specified yet'];
                                $requirementsHeading = ($row['reference_number'] === 'UX102')
                                    ? 'Requirements:'
                                    : 'Requirements & Framework:';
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
                                        <strong><?php echo htmlspecialchars($requirementsHeading, ENT_QUOTES, 'UTF-8'); ?></strong>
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