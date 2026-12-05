CREATE TABLE IF NOT EXISTS categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    CONSTRAINT uq_categories_name UNIQUE (category_name)
);

CREATE TABLE IF NOT EXISTS salary_currencies (
    currency_id INT AUTO_INCREMENT PRIMARY KEY,
    currency_code VARCHAR(10) NOT NULL,
    currency_symbol VARCHAR(10) NOT NULL,
    CONSTRAINT uq_salary_currencies_code UNIQUE (currency_code)
);

CREATE TABLE IF NOT EXISTS salary_periods (
    period_id INT AUTO_INCREMENT PRIMARY KEY,
    period_name VARCHAR(20) NOT NULL,
    CONSTRAINT uq_salary_periods_name UNIQUE (period_name)
);

CREATE TABLE IF NOT EXISTS jobs (
    job_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    reference_number VARCHAR(50) NOT NULL,
    category_id INT NOT NULL,
    description TEXT NOT NULL,
    salary_min DECIMAL(10, 2) NOT NULL,
    salary_max DECIMAL(10, 2) NOT NULL,
    currency_id INT NOT NULL,
    period_id INT NOT NULL,
    reporting_line VARCHAR(255) NOT NULL,
    CONSTRAINT uq_jobs_reference_number UNIQUE (reference_number),
    CONSTRAINT fk_jobs_category
        FOREIGN KEY (category_id) REFERENCES categories(category_id),
    CONSTRAINT fk_jobs_currency
        FOREIGN KEY (currency_id) REFERENCES salary_currencies(currency_id),
    CONSTRAINT fk_jobs_period
        FOREIGN KEY (period_id) REFERENCES salary_periods(period_id),
    CONSTRAINT chk_jobs_salary_range CHECK (salary_min >= 0 AND salary_max >= salary_min)
);

CREATE TABLE IF NOT EXISTS job_responsibilities (
    responsibility_id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    sort_order INT NOT NULL DEFAULT 1,
    responsibility_text TEXT NOT NULL,
    CONSTRAINT uq_job_resp_order UNIQUE (job_id, sort_order),
    CONSTRAINT fk_responsibilities_job
        FOREIGN KEY (job_id) REFERENCES jobs(job_id)
        ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS job_skills (
    skill_id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    sort_order INT NOT NULL DEFAULT 1,
    skill_text VARCHAR(255) NOT NULL,
    CONSTRAINT uq_job_skill_order UNIQUE (job_id, sort_order),
    CONSTRAINT fk_skills_job
        FOREIGN KEY (job_id) REFERENCES jobs(job_id)
        ON DELETE CASCADE
);

-- Seed reference tables (3NF)
INSERT INTO categories (category_name) VALUES
    ('Information Technology'),
    ('Business / Sales'),
    ('General')
ON DUPLICATE KEY UPDATE category_name = VALUES(category_name);

INSERT INTO salary_currencies (currency_code, currency_symbol) VALUES
    ('USD', '$')
ON DUPLICATE KEY UPDATE currency_symbol = VALUES(currency_symbol);

INSERT INTO salary_periods (period_name) VALUES
    ('month'),
    ('year')
ON DUPLICATE KEY UPDATE period_name = VALUES(period_name);

-- Seed / upsert jobs with foreign key references
INSERT INTO jobs (
    title, reference_number, category_id, description,
    salary_min, salary_max, currency_id, period_id, reporting_line
)
SELECT
    'Front-End Web Developer',
    'FE102',
    c.category_id,
    'We are seeking a talented Front-End Web Developer to build, optimize, and maintain responsive, accessible customer-facing web interfaces for our online retail platform.',
    1200.00,
    1800.00,
    cur.currency_id,
    per.period_id,
    'Reports to the Technical Lead / Engineering Manager'
FROM categories c
CROSS JOIN salary_currencies cur
CROSS JOIN salary_periods per
WHERE c.category_name = 'Information Technology'
  AND cur.currency_code = 'USD'
  AND per.period_name = 'month'
ON DUPLICATE KEY UPDATE
    title = VALUES(title),
    category_id = VALUES(category_id),
    description = VALUES(description),
    salary_min = VALUES(salary_min),
    salary_max = VALUES(salary_max),
    currency_id = VALUES(currency_id),
    period_id = VALUES(period_id),
    reporting_line = VALUES(reporting_line);

INSERT INTO jobs (
    title, reference_number, category_id, description,
    salary_min, salary_max, currency_id, period_id, reporting_line
)
SELECT
    'UX/UI Designer',
    'UX102',
    c.category_id,
    'We are seeking a creative UX/UI Designer to design intuitive, engaging, and user-centric digital interfaces for our e-commerce platform.',
    1200.00,
    1800.00,
    cur.currency_id,
    per.period_id,
    'Reports to the Product Manager / Head of Design'
FROM categories c
CROSS JOIN salary_currencies cur
CROSS JOIN salary_periods per
WHERE c.category_name = 'Information Technology'
  AND cur.currency_code = 'USD'
  AND per.period_name = 'month'
ON DUPLICATE KEY UPDATE
    title = VALUES(title),
    category_id = VALUES(category_id),
    description = VALUES(description),
    salary_min = VALUES(salary_min),
    salary_max = VALUES(salary_max),
    currency_id = VALUES(currency_id),
    period_id = VALUES(period_id),
    reporting_line = VALUES(reporting_line);

INSERT INTO jobs (
    title, reference_number, category_id, description,
    salary_min, salary_max, currency_id, period_id, reporting_line
)
SELECT
    'Product Listing Specialist',
    'PL102',
    c.category_id,
    'We are seeking a detail-oriented Product Listing Specialist to manage, optimize, and organize e-commerce product catalogs and metadata efficiently.',
    1000.00,
    1500.00,
    cur.currency_id,
    per.period_id,
    'Reports to the E-commerce Manager / Operations Lead'
FROM categories c
CROSS JOIN salary_currencies cur
CROSS JOIN salary_periods per
WHERE c.category_name = 'Business / Sales'
  AND cur.currency_code = 'USD'
  AND per.period_name = 'month'
ON DUPLICATE KEY UPDATE
    title = VALUES(title),
    category_id = VALUES(category_id),
    description = VALUES(description),
    salary_min = VALUES(salary_min),
    salary_max = VALUES(salary_max),
    currency_id = VALUES(currency_id),
    period_id = VALUES(period_id),
    reporting_line = VALUES(reporting_line);

-- Sync responsibilities and skills
DELETE r FROM job_responsibilities r
JOIN jobs j ON j.job_id = r.job_id
WHERE j.reference_number IN ('FE102', 'UX102', 'PL102');

INSERT INTO job_responsibilities (job_id, sort_order, responsibility_text)
SELECT j.job_id, x.sort_order, x.responsibility_text
FROM jobs j
JOIN (
    SELECT 'FE102' AS ref_no, 1 AS sort_order, 'Develop user-facing features using modern web technologies.' AS responsibility_text
    UNION ALL SELECT 'FE102', 2, 'Ensure the technical feasibility of UI/UX designs.'
    UNION ALL SELECT 'UX102', 1, 'Design user flows, wireframes, prototypes, and high-fidelity mockups.'
    UNION ALL SELECT 'UX102', 2, 'Collaborate with developers to ensure design integrity.'
    UNION ALL SELECT 'PL102', 1, 'Upload and manage product inventories, descriptions, and pricing data.'
    UNION ALL SELECT 'PL102', 2, 'Optimize listings for search visibility and conversion rates.'
) x ON j.reference_number = x.ref_no;

DELETE s FROM job_skills s
JOIN jobs j ON j.job_id = s.job_id
WHERE j.reference_number IN ('FE102', 'UX102', 'PL102');

INSERT INTO job_skills (job_id, sort_order, skill_text)
SELECT j.job_id, x.sort_order, x.skill_text
FROM jobs j
JOIN (
    SELECT 'FE102' AS ref_no, 1 AS sort_order, 'Professional Communication and Presentation' AS skill_text
    UNION ALL SELECT 'FE102', 2, 'Teamwork Framework'
    UNION ALL SELECT 'UX102', 1, 'Proficiency in Figma, Adobe XD, or similar design tools.'
    UNION ALL SELECT 'UX102', 2, 'Strong portfolio demonstrating professional communication and teamwork framework.'
    UNION ALL SELECT 'PL102', 1, 'Professional Communication and Presentation'
    UNION ALL SELECT 'PL102', 2, 'Teamwork Framework'
) x ON j.reference_number = x.ref_no;