-- Create the jobs table using only the fields supplied for each position.
CREATE TABLE IF NOT EXISTS jobs (
    job_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    reference_number VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    salary VARCHAR(100) NOT NULL,
    reporting_line VARCHAR(255) NOT NULL,
    responsibility_1 TEXT NULL,
    responsibility_2 TEXT NULL,
    skill_1 VARCHAR(255),
    skill_2 VARCHAR(255)
);

-- Remove the unused category and location columns added by earlier versions of this file.
SET @jobs_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'jobs'
      AND column_name = 'category'
);
SET @jobs_migration = IF(
    @jobs_column_exists > 0,
    'ALTER TABLE jobs DROP COLUMN category',
    'SELECT 1'
);
PREPARE jobs_stmt FROM @jobs_migration;
EXECUTE jobs_stmt;
DEALLOCATE PREPARE jobs_stmt;

SET @jobs_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'jobs'
      AND column_name = 'location'
);
SET @jobs_migration = IF(
    @jobs_column_exists > 0,
    'ALTER TABLE jobs DROP COLUMN location',
    'SELECT 1'
);
PREPARE jobs_stmt FROM @jobs_migration;
EXECUTE jobs_stmt;
DEALLOCATE PREPARE jobs_stmt;

-- Add responsibility columns when upgrading a jobs table created by the original project.
SET @jobs_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'jobs'
      AND column_name = 'responsibility_1'
);
SET @jobs_migration = IF(
    @jobs_column_exists = 0,
    'ALTER TABLE jobs ADD COLUMN responsibility_1 TEXT NULL',
    'SELECT 1'
);
PREPARE jobs_stmt FROM @jobs_migration;
EXECUTE jobs_stmt;
DEALLOCATE PREPARE jobs_stmt;

SET @jobs_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'jobs'
      AND column_name = 'responsibility_2'
);
SET @jobs_migration = IF(
    @jobs_column_exists = 0,
    'ALTER TABLE jobs ADD COLUMN responsibility_2 TEXT NULL',
    'SELECT 1'
);
PREPARE jobs_stmt FROM @jobs_migration;
EXECUTE jobs_stmt;
DEALLOCATE PREPARE jobs_stmt;

-- Update the existing Front-End role with the details provided in the job description.
UPDATE jobs
SET title = 'Front-End Web Developer',
    reference_number = 'FE102',
    description = 'We are seeking a talented Front-End Web Developer to build, optimize, and maintain responsive, accessible customer-facing web interfaces for our online retail platform.',
    salary = '$1,200 – $1,800 / month',
    reporting_line = 'Reports to the Technical Lead / Engineering Manager',
    responsibility_1 = 'Develop user-facing features using modern web technologies.',
    responsibility_2 = 'Ensure the technical feasibility of UI/UX designs.',
    skill_1 = 'Professional Communication and Presentation',
    skill_2 = 'Teamwork Framework'
WHERE title = 'Front-End Web Developer' OR reference_number = 'FE102';

-- Add the Front-End role only when it is not already in the jobs table.
INSERT INTO jobs (title, reference_number, description, salary, reporting_line, responsibility_1, responsibility_2, skill_1, skill_2)
SELECT
    'Front-End Web Developer', 'FE102',
    'We are seeking a talented Front-End Web Developer to build, optimize, and maintain responsive, accessible customer-facing web interfaces for our online retail platform.',
    '$1,200 – $1,800 / month', 'Reports to the Technical Lead / Engineering Manager',
    'Develop user-facing features using modern web technologies.',
    'Ensure the technical feasibility of UI/UX designs.',
    'Professional Communication and Presentation', 'Teamwork Framework'
WHERE NOT EXISTS (SELECT 1 FROM jobs WHERE reference_number = 'FE102');

-- Update the existing UX/UI role, including older reference UX201 from the first data version.
UPDATE jobs
SET title = 'UX/UI Designer',
    reference_number = 'UX102',
    description = 'We are seeking a creative UX/UI Designer to design intuitive, engaging, and user-centric digital interfaces for our e-commerce platform.',
    salary = '$1,200 – $1,800 / month',
    reporting_line = 'Reports to the Product Manager / Head of Design',
    responsibility_1 = 'Design user flows, wireframes, prototypes, and high-fidelity mockups.',
    responsibility_2 = 'Collaborate with developers to ensure design integrity.',
    skill_1 = 'Proficiency in Figma, Adobe XD, or similar design tools.',
    skill_2 = 'Strong portfolio demonstrating professional communication and teamwork framework.'
WHERE title = 'UX/UI Designer' OR reference_number = 'UX102' OR reference_number = 'UX201';

-- Add the UX/UI role only when the requested reference is not already in the jobs table.
INSERT INTO jobs (title, reference_number, description, salary, reporting_line, responsibility_1, responsibility_2, skill_1, skill_2)
SELECT
    'UX/UI Designer', 'UX102',
    'We are seeking a creative UX/UI Designer to design intuitive, engaging, and user-centric digital interfaces for our e-commerce platform.',
    '$1,200 – $1,800 / month', 'Reports to the Product Manager / Head of Design',
    'Design user flows, wireframes, prototypes, and high-fidelity mockups.',
    'Collaborate with developers to ensure design integrity.',
    'Proficiency in Figma, Adobe XD, or similar design tools.',
    'Strong portfolio demonstrating professional communication and teamwork framework.'
WHERE NOT EXISTS (SELECT 1 FROM jobs WHERE reference_number = 'UX102');

-- Update the existing Product Listing role, including older reference PL305 from the first data version.
UPDATE jobs
SET title = 'Product Listing Specialist',
    reference_number = 'PL102',
    description = 'We are seeking a detail-oriented Product Listing Specialist to manage, optimize, and organize e-commerce product catalogs and metadata efficiently.',
    salary = '$1,000 – $1,500 / month',
    reporting_line = 'Reports to the E-commerce Manager / Operations Lead',
    responsibility_1 = 'Upload and manage product inventories, descriptions, and pricing data.',
    responsibility_2 = 'Optimize listings for search visibility and conversion rates.',
    skill_1 = 'Professional Communication and Presentation',
    skill_2 = 'Teamwork Framework'
WHERE title = 'Product Listing Specialist' OR reference_number = 'PL102' OR reference_number = 'PL305';

-- Add the Product Listing role only when the requested reference is not already in the jobs table.
INSERT INTO jobs (title, reference_number, description, salary, reporting_line, responsibility_1, responsibility_2, skill_1, skill_2)
SELECT
    'Product Listing Specialist', 'PL102',
    'We are seeking a detail-oriented Product Listing Specialist to manage, optimize, and organize e-commerce product catalogs and metadata efficiently.',
    '$1,000 – $1,500 / month', 'Reports to the E-commerce Manager / Operations Lead',
    'Upload and manage product inventories, descriptions, and pricing data.',
    'Optimize listings for search visibility and conversion rates.',
    'Professional Communication and Presentation', 'Teamwork Framework'
WHERE NOT EXISTS (SELECT 1 FROM jobs WHERE reference_number = 'PL102');