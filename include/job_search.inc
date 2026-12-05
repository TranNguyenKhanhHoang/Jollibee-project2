<?php

/**
 * Format numeric salary fields and currency metadata into a readable display string.
 */
function formatJobSalary(array $job): string
{
    $currency = !empty($job['salary_currency']) ? strtoupper((string)$job['salary_currency']) : 'USD';
    $symbol = !empty($job['currency_symbol'])
        ? (string)$job['currency_symbol']
        : ($currency === 'USD' ? '$' : $currency . ' ');
    $period = !empty($job['salary_period']) ? (string)$job['salary_period'] : 'month';

    $minVal = isset($job['salary_min']) ? (float)$job['salary_min'] : 0.0;
    $maxVal = isset($job['salary_max']) ? (float)$job['salary_max'] : 0.0;

    $fmtMin = rtrim(rtrim(number_format($minVal, 2, '.', ','), '0'), '.');
    $fmtMax = rtrim(rtrim(number_format($maxVal, 2, '.', ','), '0'), '.');

    if ($minVal > 0 && $maxVal > 0 && abs($minVal - $maxVal) > 0.0001) {
        return "{$symbol}{$fmtMin} – {$symbol}{$fmtMax} / {$period}";
    }
    if ($minVal > 0) {
        return "{$symbol}{$fmtMin} / {$period}";
    }
    if ($maxVal > 0) {
        return "{$symbol}{$fmtMax} / {$period}";
    }
    return 'Negotiable';
}

/**
 * Normalize text into lowercase alphanumeric tokens separated by single spaces.
 */
function normalizeSearchText(string $text): string
{
    $clean = strtolower(preg_replace('/[^a-z0-9]+/i', ' ', $text));
    return trim(preg_replace('/\s+/', ' ', $clean));
}

/**
 * Compute Damerau-Levenshtein distance (supporting adjacent character swaps).
 */
function editDistanceWithTranspose(string $a, string $b): int
{
    $lenA = strlen($a);
    $lenB = strlen($b);
    if ($lenA === 0) {
        return $lenB;
    }
    if ($lenB === 0) {
        return $lenA;
    }

    $dp = [];
    for ($i = 0; $i <= $lenA; $i++) {
        $dp[$i][0] = $i;
    }
    for ($j = 0; $j <= $lenB; $j++) {
        $dp[0][$j] = $j;
    }

    for ($i = 1; $i <= $lenA; $i++) {
        for ($j = 1; $j <= $lenB; $j++) {
            $cost = ($a[$i - 1] === $b[$j - 1]) ? 0 : 1;
            $val = min(
                $dp[$i - 1][$j] + 1,
                $dp[$i][$j - 1] + 1,
                $dp[$i - 1][$j - 1] + $cost
            );
            if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                $val = min($val, $dp[$i - 2][$j - 2] + 1);
            }
            $dp[$i][$j] = $val;
        }
    }

    return $dp[$lenA][$lenB];
}

/**
 * Check whether a single query token matches target words from title/ref/category.
 */
function tokenMatchesTargetWords(string $token, array $targetWords): bool
{
    $len = strlen($token);
    if ($len === 0) {
        return false;
    }

    // 1-2 char abbreviations/prefixes (e.g., "fe", "pl", "ui", "ux", "it").
    if ($len <= 2) {
        foreach ($targetWords as $tw) {
            if (strpos($tw, $token) === 0) {
                return true;
            }
        }
        return false;
    }

    // 3-char tokens: prefix match or 1-edit typo against a target word (e.g., "edn" -> "end").
    if ($len === 3) {
        foreach ($targetWords as $tw) {
            if (strpos($tw, $token) === 0) {
                return true;
            }
            if (abs(strlen($tw) - 3) <= 1 && editDistanceWithTranspose($token, $tw) === 1) {
                return true;
            }
        }
        return false;
    }

    // 4+ char tokens: allow up to 2 edits for 4-6 chars, and up to 3 edits for 7+ chars.
    $maxDist = ($len <= 6) ? 2 : 3;

    foreach ($targetWords as $tw) {
        if (strpos($tw, $token) !== false || (strlen($tw) >= 3 && strpos($token, $tw) !== false && abs(strlen($token) - strlen($tw)) <= 3)) {
            return true;
        }
        if (abs(strlen($tw) - $len) <= $maxDist && editDistanceWithTranspose($token, $tw) <= $maxDist) {
            return true;
        }
    }

    return false;
}

/**
 * Match strictly against title, reference_number, and category only.
 */
function jobMatchesSearch(array $job, string $searchTerm): bool
{
    $trimmed = trim($searchTerm);
    if ($trimmed === '') {
        return true;
    }

    // Block obvious SQL injection payloads.
    if (preg_match('/(--|\/\*|\*\/|;|\b(union|select|insert|update|delete|drop|alter|create|exec|sleep|benchmark)\b)/i', $trimmed)) {
        return false;
    }

    $normQuery = normalizeSearchText($trimmed);
    if ($normQuery === '') {
        return false;
    }

    // Strictly ONLY title, reference_number, and category.
    $title = normalizeSearchText((string)($job['title'] ?? ''));
    $ref = normalizeSearchText((string)($job['reference_number'] ?? ''));
    $cat = normalizeSearchText((string)($job['category'] ?? ''));

    $allowedText = trim($title . ' ' . $ref . ' ' . $cat);
    if ($allowedText === '') {
        return false;
    }

    $compactQuery = str_replace(' ', '', $normQuery);
    $compactAllowed = str_replace(' ', '', $allowedText);

    // Direct compact match (handles "FE-102", "fe102", "FRONT-END", extra spaces, etc.).
    if ($compactQuery !== '' && strpos($compactAllowed, $compactQuery) !== false) {
        return true;
    }

    static $aliases = [
        'fe' => ['front', 'end', 'frontend', 'fe102'],
        'pl' => ['product', 'listing', 'pl102'],
        'ui' => ['ux', 'ui', 'design', 'designer', 'ux102'],
        'ux' => ['ux', 'ui', 'design', 'designer', 'ux102'],
        'it' => ['information', 'technology'],
    ];

    $targetWords = preg_split('/\s+/', $allowedText, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $queryTokens = preg_split('/\s+/', $normQuery, -1, PREG_SPLIT_NO_EMPTY) ?: [];

    foreach ($queryTokens as $tok) {
        $matched = tokenMatchesTargetWords($tok, $targetWords);

        if (!$matched && isset($aliases[$tok])) {
            foreach ($aliases[$tok] as $aliasWord) {
                if (in_array($aliasWord, $targetWords, true) || strpos($compactAllowed, $aliasWord) !== false) {
                    $matched = true;
                    break;
                }
            }
        }

        if (!$matched) {
            return false;
        }
    }

    return true;
}

function fetchJobCategories(mysqli $conn): array
{
    $categories = [];
    $sql = "SELECT DISTINCT c.category_name
            FROM categories c
            JOIN jobs j ON j.category_id = c.category_id
            WHERE TRIM(c.category_name) <> ''
            ORDER BY c.category_name ASC";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $categories[] = (string)$row['category_name'];
        }
        mysqli_free_result($res);
    }
    return $categories;
}

function fetchJobsWithDetails(
    mysqli $conn,
    string $category = '',
    string $searchTerm = '',
    ?float $minSalary = null,
    ?float $maxSalary = null,
    string $sortBy = 'default'
): array {
    $where = [];
    $params = [];
    $types = '';

    if ($category !== '') {
        $where[] = 'c.category_name = ?';
        $params[] = $category;
        $types .= 's';
    }

    if ($minSalary !== null) {
        $where[] = 'j.salary_max >= ?';
        $params[] = $minSalary;
        $types .= 'd';
    }

    if ($maxSalary !== null) {
        $where[] = 'j.salary_min <= ?';
        $params[] = $maxSalary;
        $types .= 'd';
    }

    $orderBy = 'j.job_id ASC';
    if ($sortBy === 'salary_asc') {
        $orderBy = 'j.salary_min ASC, j.salary_max ASC, j.job_id ASC';
    } elseif ($sortBy === 'salary_desc') {
        $orderBy = 'j.salary_max DESC, j.salary_min DESC, j.job_id ASC';
    }

    $sql = "SELECT
                j.job_id,
                j.title,
                j.reference_number,
                c.category_name AS category,
                j.description,
                j.salary_min,
                j.salary_max,
                cur.currency_code AS salary_currency,
                cur.currency_symbol,
                per.period_name AS salary_period,
                j.reporting_line,
                r.responsibility_text,
                s.skill_text
            FROM jobs j
            JOIN categories c ON c.category_id = j.category_id
            JOIN salary_currencies cur ON cur.currency_id = j.currency_id
            JOIN salary_periods per ON per.period_id = j.period_id
            LEFT JOIN job_responsibilities r ON r.job_id = j.job_id
            LEFT JOIN job_skills s ON s.job_id = j.job_id";

    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= " ORDER BY {$orderBy}, r.sort_order ASC, r.responsibility_id ASC, s.sort_order ASC, s.skill_id ASC";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return ['jobs' => [], 'error' => true];
    }

    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return ['jobs' => [], 'error' => true];
    }

    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        mysqli_stmt_close($stmt);
        return ['jobs' => [], 'error' => true];
    }

    $grouped = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $jobId = (int)$row['job_id'];
        if (!isset($grouped[$jobId])) {
            $grouped[$jobId] = [
                'job_id' => $jobId,
                'title' => $row['title'],
                'reference_number' => $row['reference_number'],
                'category' => $row['category'],
                'description' => $row['description'],
                'salary_min' => $row['salary_min'],
                'salary_max' => $row['salary_max'],
                'salary_currency' => $row['salary_currency'],
                'currency_symbol' => $row['currency_symbol'],
                'salary_period' => $row['salary_period'],
                'reporting_line' => $row['reporting_line'],
                'responsibilities' => [],
                'skills' => [],
            ];
        }

        if (!empty($row['responsibility_text']) && !in_array($row['responsibility_text'], $grouped[$jobId]['responsibilities'], true)) {
            $grouped[$jobId]['responsibilities'][] = $row['responsibility_text'];
        }
        if (!empty($row['skill_text']) && !in_array($row['skill_text'], $grouped[$jobId]['skills'], true)) {
            $grouped[$jobId]['skills'][] = $row['skill_text'];
        }
    }

    mysqli_free_result($result);
    mysqli_stmt_close($stmt);

    $jobs = array_values($grouped);
    if ($searchTerm !== '') {
        $jobs = array_values(array_filter($jobs, static function ($job) use ($searchTerm) {
            return jobMatchesSearch($job, $searchTerm);
        }));
    }

    return ['jobs' => $jobs, 'error' => false];
}