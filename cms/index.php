<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/api/database.php';

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

session_set_cookie_params([
    'httponly' => true,
    'secure' => $isHttps,
    'samesite' => 'Lax',
]);
@session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cleanCmsContent($value)
{
    if (is_array($value)) {
        foreach ($value as $key => $item) {
            $value[$key] = cleanCmsContent($item);
        }
        return $value;
    }
    return is_string($value) && preg_match('/^\[[^\]]+\]$/', trim($value)) ? '' : $value;
}

function fieldHint(string $label): string
{
    $hints = [
        'Greeting' => 'e.g., Hi! This is',
        'Headline' => 'e.g., Graziella Marife Saavedra',
        'Professional role' => 'e.g., Aspiring Full-Stack Developer',
        'Introduction' => 'e.g., I create web applications by combining thoughtful frontend experiences with functional backend systems and databases.',
        'Biography' => "e.g., I'm a Computer Science student who enjoys turning ideas into working web applications...",
        'Year' => 'e.g., 2026',
        'Position' => 'e.g., ICT / Web Development Intern',
        'Organization' => 'e.g., DepEd Zamboanga',
        'Responsibilities' => 'e.g., Developed web-based systems using PHP, Laravel, and MySQL',
        'Category' => 'e.g., Frontend, Backend, Database, Tools',
        'Skill' => 'e.g., HTML, CSS, JavaScript, PHP, Laravel, MySQL',
        'Short description' => 'e.g., UI, styling & interactivity',
        'Project name' => 'e.g., LMS Management System',
        'Description' => 'e.g., A full-stack learning management platform built to streamline user roles, assessments, and digital modules.',
        'Image overlay text' => 'e.g., Users, Assessments, Learning materials',
        'Technologies' => 'e.g., Laravel, PHP, MySQL, JavaScript, Tailwind CSS',
        'GitHub URL' => 'e.g., https://github.com/GraziellaMS21/project-repo',
        'Live demo URL' => 'e.g., https://example.com',
        'Years' => 'e.g., 2024 – Present',
        'Degree or program' => 'e.g., Bachelor of Science in Computer Science',
        'Institution' => 'e.g., Western Mindanao State University',
        'Details' => 'e.g., Focus on software engineering, relational databases, and web application development.',
        'Areas of focus' => 'e.g., Data Structures, Database Systems, Web Development',
        'Contact message' => 'e.g., Have a project, internship, or collaboration in mind? Send a message directly.',
        'Email address' => 'e.g., graziellamssaavedra06@gmail.com',
        'GitHub username or URL' => 'e.g., https://github.com/GraziellaMS21',
        'LinkedIn username or URL' => 'e.g., https://www.linkedin.com/in/graziella-marife-saavedra-32b37a3a7/',
    ];
    return $hints[$label] ?? 'e.g., Enter ' . strtolower($label);
}

function textValue($value): string
{
    return is_string($value) ? trim($value) : '';
}

function uploadAtIndex(array $files, int $index): ?array
{
    if (!isset($files['name'][$index])) {
        return null;
    }
    return [
        'name' => $files['name'][$index],
        'type' => $files['type'][$index] ?? '',
        'tmp_name' => $files['tmp_name'][$index] ?? '',
        'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
        'size' => $files['size'][$index] ?? 0,
    ];
}

function cmsIsDisplayableImage($value): bool
{
    $value = is_string($value) ? trim($value) : '';
    if ($value === '' || strpos($value, '..') !== false) {
        return false;
    }
    return strpos($value, 'public/storage/images/') === 0
        || preg_match('#^/?api/image\.php\?id=[1-9]\d*$#', $value) === 1;
}

function cmsExtractDbImageIds($value): array
{
    $ids = [];
    if (is_array($value)) {
        foreach ($value as $item) {
            foreach (cmsExtractDbImageIds($item) as $id) {
                $ids[$id] = true;
            }
        }
    } elseif (is_string($value) && preg_match_all('#(?:^|/)api/image\.php\?id=([1-9]\d*)#', $value, $matches)) {
        foreach ($matches[1] as $id) {
            $ids[(int) $id] = true;
        }
    }
    return array_keys($ids);
}

function storeImage(PDO $db, ?array $file): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new RuntimeException('Images must be 2 MB or smaller.');
        }
        throw new RuntimeException('An image upload failed. Please try again.');
    }
    $tmpName = (string) ($file['tmp_name'] ?? '');
    $fileSize = (int) ($file['size'] ?? 0);
    if ($tmpName === '' || !is_uploaded_file($tmpName) || $fileSize <= 0 || $fileSize > 2 * 1024 * 1024) {
        throw new RuntimeException('Images must be valid uploads of 2 MB or less.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!is_string($mime) || !isset($allowedMimes[$mime])) {
        throw new RuntimeException('Use a valid JPEG, PNG, or WebP image.');
    }

    $binary = file_get_contents($tmpName);
    if (!is_string($binary) || $binary === '') {
        throw new RuntimeException('The uploaded image could not be read.');
    }

    $originalName = basename((string) ($file['name'] ?? 'upload.' . $allowedMimes[$mime]));
    $safeName = substr(preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName) ?: ('image.' . $allowedMimes[$mime]), 0, 255);

    $statement = $db->prepare('INSERT INTO portfolio_images (filename, mime_type, file_size, image_data) VALUES (:filename, :mime_type, :file_size, :image_data)');
    $statement->bindValue(':filename', $safeName, PDO::PARAM_STR);
    $statement->bindValue(':mime_type', $mime, PDO::PARAM_STR);
    $statement->bindValue(':file_size', strlen($binary), PDO::PARAM_INT);
    $statement->bindValue(':image_data', $binary, PDO::PARAM_LOB);
    $statement->execute();

    return 'api/image.php?id=' . (int) $db->lastInsertId();
}

function normalizeSkillsForCms(array $rawSkills): array
{
    $categories = [];
    foreach ($rawSkills as $item) {
        if (!is_array($item)) continue;
        if (isset($item['skills']) && is_array($item['skills'])) {
            $categories[] = [
                'name' => (string) ($item['category'] ?? ''),
                'description' => (string) ($item['description'] ?? ''),
                'skills' => $item['skills'],
            ];
        } else {
            $catName = (string) ($item['category'] ?? '');
            $catDesc = (string) ($item['description'] ?? '');
            $rawTitle = (string) ($item['title'] ?? '');
            $individualTitles = array_filter(array_map('trim', explode(',', $rawTitle)));
            if (empty($individualTitles) && $rawTitle !== '') {
                $individualTitles = [$rawTitle];
            }
            $skillsList = [];
            foreach ($individualTitles as $title) {
                $skillsList[] = [
                    'title' => $title,
                    'description' => '',
                    'image' => (string) ($item['image'] ?? ''),
                ];
            }
            $categories[] = [
                'name' => $catName,
                'description' => $catDesc,
                'skills' => $skillsList,
            ];
        }
    }
    if (empty($categories)) {
        $categories = [
            [
                'name' => 'Frontend',
                'description' => 'Interfaces people see and use',
                'skills' => [
                    ['title' => 'HTML', 'description' => 'Semantic structure', 'image' => ''],
                    ['title' => 'CSS', 'description' => 'Responsive layouts', 'image' => ''],
                    ['title' => 'JavaScript', 'description' => 'Interactive UI logic', 'image' => ''],
                ],
            ],
        ];
    }
    return $categories;
}

$sections = [
    'home' => [
        'label' => 'Home',
        'description' => 'The introduction and primary message shown in the hero section.',
        'fields' => [
            'greeting' => ['label' => 'Greeting', 'type' => 'text'],
            'headline' => ['label' => 'Headline', 'type' => 'text'],
            'role' => ['label' => 'Professional role', 'type' => 'text'],
            'intro' => ['label' => 'Introduction', 'type' => 'textarea'],
        ],
        'defaults' => ['greeting' => '', 'headline' => '', 'role' => '', 'intro' => ''],
    ],
    'about' => [
        'label' => 'About',
        'description' => 'Your biography and profile image.',
        'fields' => ['biography' => ['label' => 'Biography', 'type' => 'textarea', 'help' => 'Separate paragraphs with a blank line.']],
        'defaults' => ['biography' => '', 'profile_image' => ''],
    ],
    'experience' => [
        'label' => 'Experience',
        'description' => 'Add, edit, or remove experience entries.',
        'repeater' => [
            'year' => ['label' => 'Year', 'type' => 'text'],
            'title' => ['label' => 'Position', 'type' => 'text'],
            'organization' => ['label' => 'Organization', 'type' => 'text'],
            'tasks' => ['label' => 'Responsibilities', 'type' => 'tags', 'separator' => "\n", 'help' => 'Press Enter or comma to add each responsibility.'],
        ],
        'defaults' => [],
    ],
    'skills' => [
        'label' => 'Skills',
        'description' => 'Organize skills by category, add individual skills with image logos, and provide short descriptions.',
        'custom' => 'skills',
        'defaults' => [],
    ],
    'projects' => [
        'label' => 'Projects',
        'description' => 'Edit project details and upload screenshots to the project image directory.',
        'repeater' => [
            'title' => ['label' => 'Project name', 'type' => 'text'],
            'description' => ['label' => 'Description', 'type' => 'textarea'],
            'highlight' => ['label' => 'Image overlay text', 'type' => 'text'],
            'technologies' => ['label' => 'Technologies', 'type' => 'tags', 'separator' => ',', 'help' => 'Press Enter or comma to add each technology.'],
            'github_url' => ['label' => 'GitHub URL', 'type' => 'url'],
            'demo_url' => ['label' => 'Live demo URL', 'type' => 'url'],
        ],
        'defaults' => [],
    ],
    'education' => [
        'label' => 'Education',
        'description' => 'Manage education history and supporting details.',
        'repeater' => [
            'years' => ['label' => 'Years', 'type' => 'text'],
            'degree' => ['label' => 'Degree or program', 'type' => 'text'],
            'institution' => ['label' => 'Institution', 'type' => 'text'],
            'description' => ['label' => 'Details', 'type' => 'textarea'],
            'focus' => ['label' => 'Areas of focus', 'type' => 'tags', 'separator' => ',', 'help' => 'Press Enter or comma to add each area of focus.'],
        ],
        'defaults' => [],
    ],
    'contact' => [
        'label' => 'Contact',
        'description' => 'Update the contact call-to-action and social profile links.',
        'fields' => [
            'message' => ['label' => 'Contact message', 'type' => 'textarea'],
            'email' => ['label' => 'Email address', 'type' => 'email'],
            'github' => ['label' => 'GitHub username or URL', 'type' => 'text'],
            'linkedin' => ['label' => 'LinkedIn username or URL', 'type' => 'text'],
        ],
        'defaults' => ['message' => '', 'email' => '', 'github' => '', 'linkedin' => ''],
    ],
];

$db = null;
$dbError = '';
try {
    $db = getDatabaseConnection();
    $db->exec('CREATE TABLE IF NOT EXISTS portfolio_cms_content (
        section_key VARCHAR(40) NOT NULL PRIMARY KEY,
        content_json LONGTEXT NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $db->exec('CREATE TABLE IF NOT EXISTS portfolio_cms_settings (
        setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
        setting_value LONGTEXT NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $db->exec('CREATE TABLE IF NOT EXISTS portfolio_images (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        filename VARCHAR(255) NOT NULL,
        mime_type VARCHAR(64) NOT NULL,
        file_size INT UNSIGNED NOT NULL,
        image_data LONGBLOB NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP()
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
} catch (Throwable $exception) {
    $dbError = 'Could not connect to the portfolio database. Check DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD, and DB_SSL.';
    $db = null;
}

$isVercel = dbEnvValue('VERCEL') !== '' || dbEnvValue('VERCEL_ENV') !== '';
$cmsSecret = dbEnvValue('CMS_SECRET');
if ($cmsSecret === '') {
    $cmsSecret = hash('sha256', dbEnvValue('DB_PASSWORD', 'local') . '|' . dbEnvValue('DB_USER', 'root') . '|' . __FILE__);
}

function cmsSignValue(string $payload, string $secret): string
{
    return $payload . '.' . hash_hmac('sha256', $payload, $secret);
}

function cmsVerifySignedValue(string $cookieValue, string $secret): ?string
{
    $dotPos = strrpos($cookieValue, '.');
    if ($dotPos === false) {
        return null;
    }
    $payload = substr($cookieValue, 0, $dotPos);
    $sig = substr($cookieValue, $dotPos + 1);
    if (!hash_equals(hash_hmac('sha256', $payload, $secret), $sig)) {
        return null;
    }
    return $payload;
}

function cmsSetCookie(string $name, string $value, int $expires, bool $isHttps): void
{
    setcookie($name, $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function cmsSetNotice(string $message, bool $isHttps): void
{
    $_SESSION['cms_notice'] = $message;
    cmsSetCookie('cms_notice', base64_encode($message), time() + 60, $isHttps);
}

$csrf = cmsVerifySignedValue((string) ($_COOKIE['cms_csrf'] ?? ''), $cmsSecret);
if ($csrf === null) {
    $csrf = $_SESSION['cms_csrf'] ?? bin2hex(random_bytes(32));
    $_SESSION['cms_csrf'] = $csrf;
    cmsSetCookie('cms_csrf', cmsSignValue($csrf, $cmsSecret), 0, $isHttps);
}

$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
$isLocalRequest = !$isVercel && in_array($remoteAddress, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
$configuredCmsPassword = dbEnvValue('CMS_PASSWORD');

$cmsAuthorized = $isLocalRequest;
if (!$cmsAuthorized && $configuredCmsPassword !== '') {
    $authPayload = cmsVerifySignedValue((string) ($_COOKIE['cms_auth'] ?? ''), $cmsSecret);
    if ($authPayload !== null && ctype_digit($authPayload) && (int) $authPayload > time()) {
        $cmsAuthorized = true;
    }
}

$notice = $_SESSION['cms_notice'] ?? '';
unset($_SESSION['cms_notice']);
if ($notice === '' && !empty($_COOKIE['cms_notice'])) {
    $decodedNotice = base64_decode((string) $_COOKIE['cms_notice'], true);
    if (is_string($decodedNotice)) {
        $notice = $decodedNotice;
    }
    cmsSetCookie('cms_notice', '', time() - 3600, $isHttps);
}

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    cmsSetCookie('cms_auth', '', time() - 3600, $isHttps);
    header('Location: index.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['cms_login'])) {
    $postedToken = $_POST['csrf_token'] ?? '';
    $postedPassword = (string) ($_POST['cms_login_password'] ?? '');
    if (!is_string($postedToken) || !hash_equals($csrf, $postedToken)) {
        $notice = 'Your session token expired. Refresh the page and try again.';
    } elseif ($configuredCmsPassword !== '' && hash_equals($configuredCmsPassword, $postedPassword)) {
        $expiresAt = time() + 86400;
        cmsSetCookie('cms_auth', cmsSignValue((string) $expiresAt, $cmsSecret), $expiresAt, $isHttps);
        header('Location: index.php');
        exit;
    } else {
        $notice = 'Invalid CMS password.';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !isset($_POST['cms_login']) && $dbError === '') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($csrf, $postedToken)) {
        $notice = 'Your session token expired. Refresh the page and try again.';
    } elseif ($cmsAuthorized) {
        try {
            if (isset($_POST['save_navbar_logo'])) {
                $prevLogoStmt = $db->prepare('SELECT setting_value FROM portfolio_cms_settings WHERE setting_key = :key LIMIT 1');
                $prevLogoStmt->execute(['key' => 'navbar_logo']);
                $prevLogoVal = (string) ($prevLogoStmt->fetchColumn() ?: '');
                $prevLogoIds = cmsExtractDbImageIds($prevLogoVal);

                $navbarLogo = textValue($_POST['existing_navbar_logo'] ?? '');
                $savedLogo = storeImage($db, $_FILES['navbar_logo'] ?? null);
                if ($savedLogo !== null) {
                    $navbarLogo = $savedLogo;
                }

                $statement = $db->prepare('INSERT INTO portfolio_cms_settings (setting_key, setting_value) VALUES (:key, :value) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
                $statement->execute(['key' => 'navbar_logo', 'value' => $navbarLogo]);

                if ($prevLogoIds !== []) {
                    $newLogoIds = cmsExtractDbImageIds($navbarLogo);
                    $removedIds = array_diff($prevLogoIds, $newLogoIds);
                    if ($removedIds !== []) {
                        $stillUsedIds = [];
                        foreach ($db->query('SELECT content_json FROM portfolio_cms_content')->fetchAll() as $rowJson) {
                            foreach (cmsExtractDbImageIds(json_decode((string) ($rowJson['content_json'] ?? ''), true)) as $usedId) {
                                $stillUsedIds[$usedId] = true;
                            }
                        }
                        $deleteStmt = $db->prepare('DELETE FROM portfolio_images WHERE id = :id');
                        foreach ($removedIds as $orphanId) {
                            if (!isset($stillUsedIds[$orphanId])) {
                                $deleteStmt->execute(['id' => $orphanId]);
                            }
                        }
                    }
                }

                cmsSetNotice('Navbar logo saved.', $isHttps);
                header('Location: index.php?section=layout');
                exit;
            }
            if (isset($_POST['save_order'])) {
                $submittedOrder = $_POST['order'] ?? [];
                $validOrder = is_array($submittedOrder)
                    && count($submittedOrder) === count($sections)
                    && count(array_filter($submittedOrder, 'is_string')) === count($sections)
                    && count(array_unique($submittedOrder)) === count($sections)
                    && count(array_diff($submittedOrder, array_keys($sections))) === 0;
                if (!$validOrder) {
                    throw new RuntimeException('The section order was invalid. Please try again.');
                }
                $statement = $db->prepare('INSERT INTO portfolio_cms_settings (setting_key, setting_value) VALUES (:key, :value) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
                $statement->execute(['key' => 'section_order', 'value' => json_encode(array_values($submittedOrder), JSON_THROW_ON_ERROR)]);
                cmsSetNotice('Section order saved.', $isHttps);
                header('Location: index.php?section=layout');
                exit;
            }
            if (isset($_POST['save_section'])) {
                $sectionKey = textValue($_POST['section_key'] ?? '');
                if (!isset($sections[$sectionKey])) {
                    throw new RuntimeException('Choose a valid section before saving.');
                }
                $definition = $sections[$sectionKey];
                $content = [];
                $submittedFields = $_POST['fields'][$sectionKey] ?? [];
                foreach (($definition['fields'] ?? []) as $fieldKey => $fieldDefinition) {
                    $value = textValue($submittedFields[$fieldKey] ?? '');
                    if ($fieldDefinition['type'] === 'url' && $value !== '' && filter_var($value, FILTER_VALIDATE_URL) === false) {
                        throw new RuntimeException('Enter a valid URL or leave the URL field empty.');
                    }
                    $content[$fieldKey] = $value;
                }
                if ($sectionKey === 'skills') {
                    $submittedCategories = $_POST['skill_categories'] ?? [];
                    if (!is_array($submittedCategories)) {
                        $submittedCategories = [];
                    }
                    foreach ($submittedCategories as $catIndex => $categoryRow) {
                        if (!is_array($categoryRow)) continue;
                        $categoryName = textValue($categoryRow['name'] ?? '');
                        $categoryDesc = textValue($categoryRow['description'] ?? '');
                        $submittedSkills = $categoryRow['skills'] ?? [];
                        $skillsList = [];
                        if (is_array($submittedSkills)) {
                            foreach ($submittedSkills as $skillIndex => $skillRow) {
                                if (!is_array($skillRow)) continue;
                                $skillTitle = textValue($skillRow['title'] ?? '');
                                $skillDesc = textValue($skillRow['description'] ?? '');
                                $existingImage = textValue($skillRow['existing_image'] ?? '');

                                $skillFile = null;
                                if (isset($_FILES['skill_images']['name'][$catIndex][$skillIndex])) {
                                    $skillFile = [
                                        'name' => $_FILES['skill_images']['name'][$catIndex][$skillIndex],
                                        'type' => $_FILES['skill_images']['type'][$catIndex][$skillIndex] ?? '',
                                        'tmp_name' => $_FILES['skill_images']['tmp_name'][$catIndex][$skillIndex] ?? '',
                                        'error' => $_FILES['skill_images']['error'][$catIndex][$skillIndex] ?? UPLOAD_ERR_NO_FILE,
                                        'size' => $_FILES['skill_images']['size'][$catIndex][$skillIndex] ?? 0,
                                    ];
                                }
                                $savedImage = storeImage($db, $skillFile);
                                $finalImage = $savedImage !== null ? $savedImage : $existingImage;

                                if ($skillTitle !== '' || $finalImage !== '' || $skillDesc !== '') {
                                    $skillsList[] = [
                                        'title' => $skillTitle,
                                        'description' => $skillDesc,
                                        'image' => $finalImage,
                                    ];
                                }
                            }
                        }
                        if ($categoryName !== '' || !empty($skillsList)) {
                            $content[] = [
                                'category' => $categoryName,
                                'description' => $categoryDesc,
                                'skills' => $skillsList,
                            ];
                        }
                    }
                } elseif (isset($definition['repeater'])) {
                    $submittedRows = $_POST['lists'][$sectionKey] ?? [];
                    if (!is_array($submittedRows)) {
                        $submittedRows = [];
                    }
                    foreach ($submittedRows as $rowIndex => $submittedRow) {
                        if (!is_array($submittedRow)) {
                            continue;
                        }
                        $row = [];
                        $hasValue = false;
                        foreach ($definition['repeater'] as $fieldKey => $fieldDefinition) {
                            $value = textValue($submittedRow[$fieldKey] ?? '');
                            if ($fieldDefinition['type'] === 'url' && $value !== '' && filter_var($value, FILTER_VALIDATE_URL) === false) {
                                throw new RuntimeException('Enter a valid URL or leave the URL field empty.');
                            }
                            $row[$fieldKey] = $value;
                            $hasValue = $hasValue || $value !== '';
                        }
                        if (!$hasValue) {
                            continue;
                        }
                        if ($sectionKey === 'projects') {
                            $oldImages = $_POST['existing_images'] ?? [];
                            $row['image'] = textValue($oldImages[$rowIndex] ?? '');
                            $savedImage = storeImage($db, uploadAtIndex($_FILES['project_images'] ?? [], (int) $rowIndex));
                            if ($savedImage !== null) {
                                $row['image'] = $savedImage;
                            }
                        }
                        $content[] = $row;
                    }
                }
                if ($sectionKey === 'about') {
                    $content['profile_image'] = textValue($_POST['existing_profile_image'] ?? '');
                    $savedImage = storeImage($db, $_FILES['profile_image'] ?? null);
                    if ($savedImage !== null) {
                        $content['profile_image'] = $savedImage;
                    }
                }
                $prevStmt = $db->prepare('SELECT content_json FROM portfolio_cms_content WHERE section_key = :section LIMIT 1');
                $prevStmt->execute(['section' => $sectionKey]);
                $prevJson = $prevStmt->fetchColumn();
                $prevImageIds = is_string($prevJson) ? cmsExtractDbImageIds(json_decode($prevJson, true)) : [];

                $statement = $db->prepare('INSERT INTO portfolio_cms_content (section_key, content_json) VALUES (:section, :content) ON DUPLICATE KEY UPDATE content_json = VALUES(content_json)');
                $statement->execute(['section' => $sectionKey, 'content' => json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);

                if ($prevImageIds !== []) {
                    $newImageIds = cmsExtractDbImageIds($content);
                    $removedIds = array_diff($prevImageIds, $newImageIds);
                    if ($removedIds !== []) {
                        $stillUsedIds = [];
                        foreach ($db->query('SELECT content_json FROM portfolio_cms_content')->fetchAll() as $rowJson) {
                            foreach (cmsExtractDbImageIds(json_decode((string) ($rowJson['content_json'] ?? ''), true)) as $usedId) {
                                $stillUsedIds[$usedId] = true;
                            }
                        }
                        $deleteStmt = $db->prepare('DELETE FROM portfolio_images WHERE id = :id');
                        foreach ($removedIds as $orphanId) {
                            if (!isset($stillUsedIds[$orphanId])) {
                                $deleteStmt->execute(['id' => $orphanId]);
                            }
                        }
                    }
                }
                cmsSetNotice($sections[$sectionKey]['label'] . ' content saved.', $isHttps);
                header('Location: index.php?section=' . rawurlencode($sectionKey));
                exit;
            }
        } catch (Throwable $exception) {
            $notice = $exception instanceof RuntimeException ? $exception->getMessage() : 'The changes could not be saved. Check database and upload permissions.';
        }
    }
}

$selectedSection = textValue($_GET['section'] ?? 'home');
if ($selectedSection !== 'layout' && !isset($sections[$selectedSection])) {
    $selectedSection = 'home';
}
$allContent = [];
$sectionOrder = array_keys($sections);
$navbarLogo = '';
if ($db !== null) {
    try {
        foreach ($db->query('SELECT section_key, content_json FROM portfolio_cms_content')->fetchAll() as $record) {
            $decoded = json_decode($record['content_json'], true);
            if (isset($sections[$record['section_key']]) && is_array($decoded)) {
                $allContent[$record['section_key']] = cleanCmsContent($decoded);
            }
        }
        $orderStatement = $db->prepare('SELECT setting_value FROM portfolio_cms_settings WHERE setting_key = :key');
        $orderStatement->execute(['key' => 'section_order']);
        $savedOrder = json_decode((string) $orderStatement->fetchColumn(), true);
        if (
            is_array($savedOrder) && count($savedOrder) === count($sections)
            && count(array_filter($savedOrder, 'is_string')) === count($sections)
            && count(array_unique($savedOrder)) === count($sections)
            && count(array_diff($savedOrder, array_keys($sections))) === 0
        ) {
            $sectionOrder = $savedOrder;
        }
        $logoStatement = $db->prepare('SELECT setting_value FROM portfolio_cms_settings WHERE setting_key = :key');
        $logoStatement->execute(['key' => 'navbar_logo']);
        $savedLogo = $logoStatement->fetchColumn();
        if (is_string($savedLogo)) {
            $navbarLogo = trim($savedLogo);
        }
    } catch (Throwable $exception) {
        $dbError = 'The CMS tables could not be read. Check database permissions.';
    }
}
$headlineForInitials = (string) ($allContent['home']['headline'] ?? '');
$headlineWords = preg_split('/\s+/u', trim($headlineForInitials), -1, PREG_SPLIT_NO_EMPTY);
if ($headlineWords && count($headlineWords) >= 2) {
    $derivedBrandInitials = strtoupper(substr($headlineWords[0], 0, 1) . substr($headlineWords[1], 0, 1));
} elseif ($headlineWords && count($headlineWords) === 1) {
    $derivedBrandInitials = strtoupper(substr($headlineWords[0], 0, 2));
} else {
    $derivedBrandInitials = 'GM';
}
?><!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portfolio CMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../public/css/cms.css">
</head>

<body>
    <?php if (!$cmsAuthorized): ?>
        <main class="login-wrap">
            <section class="login-panel" aria-labelledby="access-title">
                <div class="eyebrow">Portfolio administration</div>
                <?php if ($configuredCmsPassword !== ''): ?>
                    <h1 id="access-title">Sign in to CMS</h1>
                    <p>Enter your CMS password to manage portfolio content.</p>
                    <?php if ($notice !== ''): ?>
                        <div class="notice error"><?= h($notice) ?></div>
                    <?php endif; ?>
                    <form method="post" style="margin-top:18px;display:grid;gap:14px;">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                        <div class="field">
                            <label for="cms-login-password">Password</label>
                            <input id="cms-login-password" type="password" name="cms_login_password" required autocomplete="current-password">
                        </div>
                        <button type="submit" name="cms_login" value="1" class="button">Sign in</button>
                    </form>
                <?php else: ?>
                    <h1 id="access-title">CMS password required</h1>
                    <p>Set the <strong>CMS_PASSWORD</strong> environment variable in Vercel to enable remote CMS login, or open locally on XAMPP.</p>
                <?php endif; ?>
                <?php if ($dbError !== ''): ?>
                    <div class="notice error" style="margin-top:14px;"><?= h($dbError) ?></div><?php endif; ?>
            </section>
        </main>
    <?php else: ?>
        <aside class="sidebar">
            <div class="brand"><small>Portfolio dashboard</small><strong>Content Manager</strong></div>
            <div class="nav-label">Website content</div>
            <nav class="nav-list" aria-label="CMS sections">
                <?php foreach ($sections as $key => $definition): ?>
                    <?php $navIcons = ['home' => 'fa-house', 'about' => 'fa-user', 'experience' => 'fa-briefcase', 'skills' => 'fa-code', 'projects' => 'fa-diagram-project', 'education' => 'fa-graduation-cap', 'contact' => 'fa-envelope']; ?>
                    <a class="nav-link<?= $selectedSection === $key ? ' active' : '' ?>" href="?section=<?= h($key) ?>"><span class="nav-icon fa-solid <?= h($navIcons[$key]) ?>" aria-hidden="true"></span><?= h($definition['label']) ?></a>
                <?php endforeach; ?>
                </nav>
                <div class="nav-label">Settings</div>
                <nav class="nav-list" aria-label="Settings">
                <a class="nav-link<?= $selectedSection === 'layout' ? ' active' : '' ?>" href="?section=layout"><span
                    class="nav-icon fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></span>Layout Settings</a>
                <a class="nav-link" href="../" target="_blank" rel="noopener noreferrer"><span
                    class="nav-icon fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></span>View Website</a>
                <?php if (!$isLocalRequest && $configuredCmsPassword !== ''): ?>
                    <a class="nav-link" href="?logout=1" id="cms-logout-link"><span
                        class="nav-icon fa-solid fa-right-from-bracket" aria-hidden="true"></span>Logout</a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-footer">
                Portfolio CMS · <?= $isVercel ? 'TiDB / Vercel' : 'MySQL storage' ?>
            </div>
        </aside>
        <main class="main">
            <header class="topbar">
                <div>
                    <div class="eyebrow">Content management</div>
                    <h1 class="page-title">
                        <?= $selectedSection === 'layout' ? 'Layout Settings' : h($sections[$selectedSection]['label']) ?>
                    </h1>
                </div>
            </header>
            <?php if ($selectedSection === 'layout'): ?>
                <section class="panel" style="margin-bottom:24px;">
                    <div class="panel-heading">
                        <h2>Navbar Logo</h2>
                        <p>By default, the top-left navbar brand displays the first letter of the 1st and 2nd word from your Home headline (currently <strong><?= h($derivedBrandInitials) ?></strong>). Upload a custom logo image below if you want to override it.</p>
                    </div>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                        <input type="hidden" name="existing_navbar_logo" value="<?= h($navbarLogo) ?>">
                        <?php $hasNavbarLogo = cmsIsDisplayableImage($navbarLogo); ?>
                        <div class="field upload-field">
                            <label for="navbar-logo-input">Custom Navbar Logo (Optional)</label>
                            <div class="image-dropzone<?= $hasNavbarLogo ? ' has-preview' : '' ?>">
                                <?php if ($hasNavbarLogo): ?>
                                    <div class="image-preview-wrapper">
                                        <img class="image-preview" src="../<?= h($navbarLogo) ?>" alt="Current navbar logo">
                                        <button type="button" class="preview-remove-btn" aria-label="Remove image">&times;</button>
                                    </div>
                                <?php endif; ?>
                                <div class="dropzone-empty">
                                    <span class="dropzone-icon" aria-hidden="true"><i class="fa-regular fa-image"></i></span>
                                    <span>Drag an image here or <button type="button" class="dropzone-browse-link">upload a file</button></span>
                                </div>
                                <input id="navbar-logo-input" class="dropzone-file-input" type="file" name="navbar_logo"
                                    accept="image/jpeg,image/png,image/webp">
                            </div>
                            <span class="help">Maximum 2 MB. JPG, PNG, or WEBP. Remove the logo and save to revert to your derived initials (<?= h($derivedBrandInitials) ?>).</span>
                        </div>
                        <div class="actions">
                            <button type="button" class="button secondary clear-fields-btn"><i class="fa-solid fa-eraser" aria-hidden="true"></i>Clear Fields</button>
                            <button type="button" class="button secondary cancel-changes-btn" disabled><i class="fa-solid fa-rotate-left" aria-hidden="true"></i>Cancel Changes</button>
                            <button class="button" type="submit" name="save_navbar_logo" value="1" disabled><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Save Navbar Logo</button>
                        </div>
                    </form>
                </section>
                <section class="panel">
                    <div class="panel-heading">
                        <h2>Section order</h2>
                        <p>Move sections to set their display order in both the page and header navigation. The CMS stores this order in MySQL.</p>
                    </div>
                    <form method="post"><input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                        <ol class="order-list">
                            <?php foreach ($sectionOrder as $index => $key): ?>
                                <li class="order-item"><span class="order-grip drag-handle" title="Drag to reorder" aria-hidden="true"><i class="fa-solid fa-grip-vertical"></i></span><span
                                        class="order-name"><?= h($sections[$key]['label']) ?></span><input type="hidden"
                                        name="order[]" value="<?= h($key) ?>">
                                        <div class="order-buttons"><button type="button" class="button secondary small move-up"
                                            aria-label="Move <?= h($sections[$key]['label']) ?> up" <?= $index === 0 ? 'disabled' : '' ?>><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></button><button type="button" class="button secondary small move-down"
                                            aria-label="Move <?= h($sections[$key]['label']) ?> down"
                                            <?= $index === count($sectionOrder) - 1 ? 'disabled' : '' ?>><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></button></div>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                        <div class="reset-content-row">
                            <div class="reset-content-info">
                                <strong>Reset / Clear Content</strong>
                                <p class="help">Clear all input fields across every CMS section without overwriting the database until you save.</p>
                            </div>
                            <button type="button" class="button clear-all-fields-btn" id="clear-all-cms-btn">
                                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Clear All Fields
                            </button>
                        </div>
                        <div class="actions">
                            <button type="button" class="button secondary clear-fields-btn"><i class="fa-solid fa-eraser" aria-hidden="true"></i>Clear Fields</button>
                            <button type="button" class="button secondary cancel-changes-btn" disabled><i class="fa-solid fa-rotate-left" aria-hidden="true"></i>Cancel Changes</button>
                            <button class="button" type="submit" name="save_order" value="1" disabled><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Save section order</button>
                        </div>
                    </form>
                </section>
            <?php else: ?>
                <?php $definition = $sections[$selectedSection];
                $current = array_replace($definition['defaults'], $allContent[$selectedSection] ?? []); ?>
                <section class="panel">
                    <div class="panel-heading">
                        <h2>Edit <?= h($definition['label']) ?></h2>
                        <p><?= h($definition['description']) ?></p>
                    </div>
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="section_key"
                            value="<?= h($selectedSection) ?>">
                        <?php if (isset($definition['fields'])): ?>
                            <div class="field-grid">
                                <?php foreach ($definition['fields'] as $fieldKey => $field): ?>
                                    <div class="field<?= $field['type'] === 'textarea' ? ' full' : '' ?>"><label
                                            for="field-<?= h($fieldKey) ?>"><?= h($field['label']) ?></label>
                                        <?php if ($field['type'] === 'textarea'): ?><textarea id="field-<?= h($fieldKey) ?>"
                                                name="fields[<?= h($selectedSection) ?>][<?= h($fieldKey) ?>]"
                                                rows="5" placeholder="<?= h(fieldHint($field['label'])) ?>"><?= h($current[$fieldKey] ?? '') ?></textarea>
                                        <?php else: ?><input id="field-<?= h($fieldKey) ?>" type="<?= h($field['type']) ?>"
                                                name="fields[<?= h($selectedSection) ?>][<?= h($fieldKey) ?>]"
                                                value="<?= h($current[$fieldKey] ?? '') ?>" placeholder="<?= h(fieldHint($field['label'])) ?>"><?php endif; ?>
                                        <?php if (!empty($field['help'])): ?><span
                                                class="help"><?= h($field['help']) ?></span><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($selectedSection === 'about'): ?>
                            <?php $profileImage = $current['profile_image'] ?? '';
                            $hasProfilePreview = cmsIsDisplayableImage($profileImage); ?><input type="hidden"
                                name="existing_profile_image" value="<?= h($profileImage) ?>">
                            <div class="field upload-field" style="margin-top:20px"><label for="profile-image">Profile image</label>
                                <div class="image-dropzone<?= $hasProfilePreview ? ' has-preview' : '' ?>">
                                    <?php if ($hasProfilePreview): ?>
                                        <div class="image-preview-wrapper">
                                            <img class="image-preview" src="../<?= h($profileImage) ?>" alt="Current profile image">
                                            <button type="button" class="preview-remove-btn" aria-label="Remove image">&times;</button>
                                        </div>
                                    <?php endif; ?>
                                    <div class="dropzone-empty">
                                        <span class="dropzone-icon" aria-hidden="true"><i class="fa-regular fa-image"></i></span>
                                        <span>Drag an image here or <button type="button" class="dropzone-browse-link">upload a file</button></span>
                                    </div>
                                    <input id="profile-image" class="dropzone-file-input" type="file" name="profile_image"
                                        accept="image/jpeg,image/png,image/webp">
                                </div>
                                <span class="help">Maximum 2 MB. JPG, PNG, or WEBP.</span>
                            </div>
                        <?php endif; ?>
                        <?php if ($selectedSection === 'skills'): ?>
                            <?php $skillCategories = normalizeSkillsForCms($allContent['skills'] ?? []); ?>
                            <div class="list-toolbar" style="margin-top:20px;">
                                <span class="help"><?= count($skillCategories) ?> <?= count($skillCategories) === 1 ? 'category' : 'categories' ?></span>
                                <div class="list-toolbar-actions">
                                    <button type="button" class="button-link collapse-all-btn"><i class="fa-solid fa-compress" aria-hidden="true"></i> Collapse all</button>
                                    <button type="button" class="button-link expand-all-btn"><i class="fa-solid fa-expand" aria-hidden="true"></i> Expand all</button>
                                </div>
                            </div>
                            <div class="skill-categories-container" id="skill-categories-container">
                                <?php foreach ($skillCategories as $catIdx => $category): ?>
                                    <article class="repeat-item skill-category-block" data-category-index="<?= (int)$catIdx ?>">
                                        <div class="repeat-head">
                                            <div class="repeat-head-title-wrap">
                                                <span class="drag-handle" title="Drag to reorder category" aria-hidden="true"><i class="fa-solid fa-grip-vertical"></i></span>
                                                <i class="fa-solid fa-layer-group" style="color:var(--accent)"></i>
                                                <strong>Category: <span class="category-title-display"><?= h($category['name'] ?: 'New Category') ?></span></strong>
                                                <span class="category-count-badge"><?= count($category['skills'] ?? []) ?> skills</span>
                                            </div>
                                            <div class="card-head-actions">
                                                <button type="button" class="button secondary small collapse-toggle-btn" aria-label="Toggle category" title="Collapse / Expand">
                                                    <i class="fa-solid fa-chevron-down toggle-icon" aria-hidden="true"></i>
                                                </button>
                                                <button type="button" class="button danger small remove-category-btn" title="Remove category"><i class="fa-solid fa-trash-can" aria-hidden="true"></i> Remove</button>
                                            </div>
                                        </div>
                                        <div class="repeat-body">
                                            <div class="field-grid" style="margin-bottom:16px;">
                                                <div class="field">
                                                    <label>Category Name</label>
                                                    <input type="text"
                                                           class="category-name-input"
                                                           name="skill_categories[<?= (int)$catIdx ?>][name]"
                                                           value="<?= h($category['name']) ?>"
                                                           placeholder="e.g., Frontend, Backend, Database, Tools" required>
                                                </div>
                                                <div class="field">
                                                    <label>Category Short Description</label>
                                                    <input type="text"
                                                           name="skill_categories[<?= (int)$catIdx ?>][description]"
                                                           value="<?= h($category['description']) ?>"
                                                           placeholder="e.g., UI, styling & interactivity">
                                                    <span class="help">Shown under the category heading on the portfolio website.</span>
                                                </div>
                                            </div>

                                            <div class="skills-nested-section">
                                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                                                    <label style="font-weight:700;font-size:13px;color:var(--ink);">Skills in this Category</label>
                                                    <div class="list-toolbar-actions">
                                                        <button type="button" class="button-link collapse-category-skills-btn"><i class="fa-solid fa-compress" aria-hidden="true"></i> Collapse skills</button>
                                                        <button type="button" class="button-link expand-category-skills-btn"><i class="fa-solid fa-expand" aria-hidden="true"></i> Expand skills</button>
                                                    </div>
                                                </div>
                                                <div class="skills-list" data-skills-list>
                                                    <?php foreach (($category['skills'] ?? []) as $skillIdx => $skill): ?>
                                                        <div class="skill-item-card" data-skill-index="<?= (int)$skillIdx ?>">
                                                            <div class="skill-card-head">
                                                                <div class="skill-head-title-wrap">
                                                                    <span class="drag-handle" title="Drag to reorder skill" aria-hidden="true"><i class="fa-solid fa-grip-vertical"></i></span>
                                                                    <strong class="skill-title-display"><?= h($skill['title'] ?: 'Skill ' . ((int)$skillIdx + 1)) ?></strong>
                                                                    <span class="skill-desc-pill<?= empty($skill['description']) ? ' is-hidden' : '' ?>"><?= h($skill['description'] ?? '') ?></span>
                                                                </div>
                                                                <div class="card-head-actions">
                                                                    <button type="button" class="button secondary small collapse-toggle-btn" aria-label="Toggle skill details" title="Collapse / Expand">
                                                                        <i class="fa-solid fa-chevron-down toggle-icon" aria-hidden="true"></i>
                                                                    </button>
                                                                    <button type="button" class="button danger small remove-skill-btn" aria-label="Remove skill" title="Remove skill">
                                                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                            <div class="skill-card-body">
                                                                <div class="skill-fields-grid">
                                                                    <div class="field">
                                                                        <label>Skill Name</label>
                                                                        <input type="text"
                                                                               class="skill-title-input"
                                                                               name="skill_categories[<?= (int)$catIdx ?>][skills][<?= (int)$skillIdx ?>][title]"
                                                                               value="<?= h($skill['title'] ?? '') ?>"
                                                                               placeholder="e.g., HTML, CSS, JavaScript, PHP, Laravel, MySQL">
                                                                    </div>
                                                                    <div class="field">
                                                                        <label>Skill Short Description</label>
                                                                        <input type="text"
                                                                               class="skill-desc-input"
                                                                               name="skill_categories[<?= (int)$catIdx ?>][skills][<?= (int)$skillIdx ?>][description]"
                                                                               value="<?= h($skill['description'] ?? '') ?>"
                                                                               placeholder="e.g., Semantic structure & interactive UI">
                                                                    </div>
                                                                    <?php $hasSkillPreview = cmsIsDisplayableImage($skill['image'] ?? ''); ?>
                                                                    <div class="field full upload-field skill-upload-field">
                                                                        <label>Skill Logo / Icon</label>
                                                                        <input type="hidden"
                                                                               name="skill_categories[<?= (int)$catIdx ?>][skills][<?= (int)$skillIdx ?>][existing_image]"
                                                                               value="<?= h($skill['image'] ?? '') ?>">
                                                                        <div class="image-dropzone<?= $hasSkillPreview ? ' has-preview' : '' ?>">
                                                                            <?php if ($hasSkillPreview): ?>
                                                                                <div class="image-preview-wrapper">
                                                                                    <img class="image-preview" src="../<?= h($skill['image']) ?>" alt="Skill logo">
                                                                                    <button type="button" class="preview-remove-btn" aria-label="Remove image">&times;</button>
                                                                                </div>
                                                                            <?php endif; ?>
                                                                            <div class="dropzone-empty">
                                                                                <span class="dropzone-icon" aria-hidden="true"><i class="fa-regular fa-image"></i></span>
                                                                                <span>Drag an image here or <button type="button" class="dropzone-browse-link">upload a file</button></span>
                                                                            </div>
                                                                            <input class="dropzone-file-input" type="file"
                                                                                   name="skill_images[<?= (int)$catIdx ?>][<?= (int)$skillIdx ?>]"
                                                                                   accept="image/jpeg,image/png,image/webp">
                                                                        </div>
                                                                        <span class="help">Maximum 2 MB. JPG, PNG, or WEBP.</span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                                <button type="button" class="button secondary small add-skill-btn" style="margin-top:12px;">
                                                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Add Skill to Category
                                                </button>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                            <div style="margin-top:18px;">
                                <button type="button" class="button secondary add-category-btn">
                                    <i class="fa-solid fa-folder-plus" aria-hidden="true"></i> Add New Category
                                </button>
                            </div>
                            <template id="skill-template">
                                <div class="skill-item-card" data-skill-index="__SKILL_INDEX__">
                                    <div class="skill-card-head">
                                        <div class="skill-head-title-wrap">
                                            <span class="drag-handle" title="Drag to reorder skill" aria-hidden="true"><i class="fa-solid fa-grip-vertical"></i></span>
                                            <strong class="skill-title-display">Skill __SKILL_INDEX_PLUS_1__</strong>
                                            <span class="skill-desc-pill is-hidden"></span>
                                        </div>
                                        <div class="card-head-actions">
                                            <button type="button" class="button secondary small collapse-toggle-btn" aria-label="Toggle skill details" title="Collapse / Expand">
                                                <i class="fa-solid fa-chevron-down toggle-icon" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="button danger small remove-skill-btn" aria-label="Remove skill" title="Remove skill">
                                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="skill-card-body">
                                        <div class="skill-fields-grid">
                                            <div class="field">
                                                <label>Skill Name</label>
                                                <input type="text"
                                                       class="skill-title-input"
                                                       name="skill_categories[__CAT_INDEX__][skills][__SKILL_INDEX__][title]"
                                                       value=""
                                                       placeholder="e.g., HTML, CSS, JavaScript, PHP, Laravel, MySQL">
                                            </div>
                                            <div class="field">
                                                <label>Skill Short Description</label>
                                                <input type="text"
                                                       class="skill-desc-input"
                                                       name="skill_categories[__CAT_INDEX__][skills][__SKILL_INDEX__][description]"
                                                       value=""
                                                       placeholder="e.g., Semantic structure & interactive UI">
                                            </div>
                                            <div class="field full upload-field skill-upload-field">
                                                <label>Skill Logo / Icon</label>
                                                <input type="hidden"
                                                       name="skill_categories[__CAT_INDEX__][skills][__SKILL_INDEX__][existing_image]"
                                                       value="">
                                                <div class="image-dropzone">
                                                    <div class="dropzone-empty">
                                                        <span class="dropzone-icon" aria-hidden="true"><i class="fa-regular fa-image"></i></span>
                                                        <span>Drag an image here or <button type="button" class="dropzone-browse-link">upload a file</button></span>
                                                    </div>
                                                    <input class="dropzone-file-input" type="file"
                                                           name="skill_images[__CAT_INDEX__][__SKILL_INDEX__]"
                                                           accept="image/jpeg,image/png,image/webp">
                                                </div>
                                                <span class="help">Maximum 2 MB. JPG, PNG, or WEBP.</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <template id="category-template">
                                <article class="repeat-item skill-category-block" data-category-index="__CAT_INDEX__">
                                    <div class="repeat-head">
                                        <div class="repeat-head-title-wrap">
                                            <span class="drag-handle" title="Drag to reorder category" aria-hidden="true"><i class="fa-solid fa-grip-vertical"></i></span>
                                            <i class="fa-solid fa-layer-group" style="color:var(--accent)"></i>
                                            <strong>Category: <span class="category-title-display">New Category</span></strong>
                                            <span class="category-count-badge">0 skills</span>
                                        </div>
                                        <div class="card-head-actions">
                                            <button type="button" class="button secondary small collapse-toggle-btn" aria-label="Toggle category" title="Collapse / Expand">
                                                <i class="fa-solid fa-chevron-down toggle-icon" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="button danger small remove-category-btn" title="Remove category"><i class="fa-solid fa-trash-can" aria-hidden="true"></i> Remove</button>
                                        </div>
                                    </div>
                                    <div class="repeat-body">
                                        <div class="field-grid" style="margin-bottom:16px;">
                                            <div class="field">
                                                <label>Category Name</label>
                                                <input type="text"
                                                       class="category-name-input"
                                                       name="skill_categories[__CAT_INDEX__][name]"
                                                       value=""
                                                       placeholder="e.g., Frontend, Backend, Database, Tools" required>
                                            </div>
                                            <div class="field">
                                                <label>Category Short Description</label>
                                                <input type="text"
                                                       name="skill_categories[__CAT_INDEX__][description]"
                                                       value=""
                                                       placeholder="e.g., UI, styling & interactivity">
                                                <span class="help">Shown under the category heading on the portfolio website.</span>
                                            </div>
                                        </div>
                                        <div class="skills-nested-section">
                                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                                                <label style="font-weight:700;font-size:13px;color:var(--ink);">Skills in this Category</label>
                                                <div class="list-toolbar-actions">
                                                    <button type="button" class="button-link collapse-category-skills-btn"><i class="fa-solid fa-compress" aria-hidden="true"></i> Collapse skills</button>
                                                    <button type="button" class="button-link expand-category-skills-btn"><i class="fa-solid fa-expand" aria-hidden="true"></i> Expand skills</button>
                                                </div>
                                            </div>
                                            <div class="skills-list" data-skills-list>
                                            </div>
                                            <button type="button" class="button secondary small add-skill-btn" style="margin-top:12px;">
                                                <i class="fa-solid fa-plus" aria-hidden="true"></i> Add Skill to Category
                                            </button>
                                        </div>
                                    </div>
                                </article>
                            </template>
                        <?php endif; ?>
                        <?php if (isset($definition['repeater'])): ?>
                            <?php $rows = $allContent[$selectedSection] ?? $definition['defaults'];
                            if (!is_array($rows) || $rows === []) {
                                $rows = [[]];
                            } ?>
                            <div class="list-toolbar" style="margin-top:20px;">
                                <span class="help"><?= count($rows) ?> <?= count($rows) === 1 ? 'entry' : 'entries' ?></span>
                                <div class="list-toolbar-actions">
                                    <button type="button" class="button-link collapse-all-btn"><i class="fa-solid fa-compress" aria-hidden="true"></i> Collapse all</button>
                                    <button type="button" class="button-link expand-all-btn"><i class="fa-solid fa-expand" aria-hidden="true"></i> Expand all</button>
                                </div>
                            </div>
                            <div class="repeater" data-repeater>
                                <?php foreach ($rows as $rowIndex => $row): ?>
                                    <article class="repeat-item">
                                        <div class="repeat-head">
                                            <div class="repeat-head-title-wrap">
                                                <span class="drag-handle" title="Drag to reorder" aria-hidden="true"><i class="fa-solid fa-grip-vertical"></i></span>
                                                <strong><?= h($definition['label']) ?> entry <span class="entry-index-num"><?= (int) $rowIndex + 1 ?></span></strong>
                                                <?php
                                                $entrySummary = '';
                                                if (!empty($row['title'])) $entrySummary = $row['title'];
                                                elseif (!empty($row['degree'])) $entrySummary = $row['degree'];
                                                elseif (!empty($row['role'])) $entrySummary = $row['role'];
                                                elseif (!empty($row['institution'])) $entrySummary = $row['institution'];
                                                ?>
                                                <span class="entry-title-preview"><?= h($entrySummary !== '' ? '— ' . $entrySummary : '') ?></span>
                                            </div>
                                            <div class="card-head-actions">
                                                <button type="button" class="button secondary small collapse-toggle-btn" aria-label="Collapse / expand entry" title="Collapse / Expand">
                                                    <i class="fa-solid fa-chevron-down toggle-icon" aria-hidden="true"></i>
                                                </button>
                                                <button type="button" class="button danger small remove-row" title="Remove entry"><i class="fa-solid fa-trash-can" aria-hidden="true"></i> Remove</button>
                                            </div>
                                        </div>
                                        <div class="repeat-body">
                                            <?php if ($selectedSection === 'projects'): ?><input type="hidden"
                                                    name="existing_images[<?= (int) $rowIndex ?>]"
                                                    value="<?= h($row['image'] ?? '') ?>"><?php endif; ?>
                                            <div class="field-grid">
                                                <?php foreach ($definition['repeater'] as $fieldKey => $field):
                                                    $value = $row[$fieldKey] ?? '';
                                                    $isTags = ($field['type'] ?? '') === 'tags';
                                                    $separator = ($field['separator'] ?? ',') === "\n" ? '\n' : ','; ?>
                                                    <div class="field<?= ($field['type'] === 'textarea' || $isTags) ? ' full' : '' ?><?= $isTags ? ' tag-field' : '' ?>">
                                                        <label><?= h($field['label']) ?></label>
                                                        <?php if ($isTags): ?>
                                                            <div class="tag-input-container" data-tag-container data-separator="<?= h($separator) ?>">
                                                                <div class="tag-list" role="list"></div>
                                                                <input type="text" class="tag-new-input" placeholder="<?= h(fieldHint($field['label'])) ?>" aria-label="Add <?= h(strtolower($field['label'])) ?>">
                                                            </div>
                                                            <input type="hidden" class="tag-hidden-value" name="lists[<?= h($selectedSection) ?>][<?= (int) $rowIndex ?>][<?= h($fieldKey) ?>]" value="<?= h($value) ?>">
                                                        <?php elseif ($field['type'] === 'textarea'): ?><textarea
                                                                name="lists[<?= h($selectedSection) ?>][<?= (int) $rowIndex ?>][<?= h($fieldKey) ?>]"
                                                                    rows="4" placeholder="<?= h(fieldHint($field['label'])) ?>"><?= h($value) ?></textarea>
                                                        <?php else: ?><input type="<?= h($field['type']) ?>"
                                                                name="lists[<?= h($selectedSection) ?>][<?= (int) $rowIndex ?>][<?= h($fieldKey) ?>]"
                                                                    value="<?= h($value) ?>" placeholder="<?= h(fieldHint($field['label'])) ?>"><?php endif; ?>
                                                        <?php if (!empty($field['help'])): ?><span
                                                                class="help"><?= h($field['help']) ?></span><?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                                <?php if ($selectedSection === 'projects'): ?>
                                                    <?php $hasProjPreview = cmsIsDisplayableImage($row['image'] ?? ''); ?>
                                                    <div class="field full upload-field"><label>Project screenshot</label>
                                                        <div class="image-dropzone<?= $hasProjPreview ? ' has-preview' : '' ?>">
                                                            <?php if ($hasProjPreview): ?>
                                                                <div class="image-preview-wrapper">
                                                                    <img class="image-preview" src="../<?= h($row['image']) ?>" alt="Current project screenshot">
                                                                    <button type="button" class="preview-remove-btn" aria-label="Remove image">&times;</button>
                                                                </div>
                                                            <?php endif; ?>
                                                            <div class="dropzone-empty">
                                                                <span class="dropzone-icon" aria-hidden="true"><i class="fa-regular fa-image"></i></span>
                                                                <span>Drag an image here or <button type="button" class="dropzone-browse-link">upload a file</button></span>
                                                            </div>
                                                            <input class="dropzone-file-input" type="file" name="project_images[<?= (int) $rowIndex ?>]"
                                                                accept="image/jpeg,image/png,image/webp">
                                                        </div>
                                                        <span class="help">Maximum 2 MB. JPG, PNG, or WEBP.</span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                                <div class="repeater-actions"><button type="button" class="button secondary small add-row"><i class="fa-solid fa-plus" aria-hidden="true"></i>Add
                                    entry</button></div>
                            <template id="row-template">
                                <article class="repeat-item">
                                    <div class="repeat-head">
                                        <div class="repeat-head-title-wrap">
                                            <span class="drag-handle" title="Drag to reorder" aria-hidden="true"><i class="fa-solid fa-grip-vertical"></i></span>
                                            <strong><?= h($definition['label']) ?> entry <span class="entry-index-num">__INDEX_PLUS_1__</span></strong>
                                            <span class="entry-title-preview"></span>
                                        </div>
                                        <div class="card-head-actions">
                                            <button type="button" class="button secondary small collapse-toggle-btn" aria-label="Collapse / expand entry" title="Collapse / Expand">
                                                <i class="fa-solid fa-chevron-down toggle-icon" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="button danger small remove-row" title="Remove entry"><i class="fa-solid fa-trash-can" aria-hidden="true"></i> Remove</button>
                                        </div>
                                    </div>
                                    <div class="repeat-body">
                                        <?php if ($selectedSection === 'projects'): ?><input type="hidden"
                                                name="existing_images[__INDEX__]" value=""><?php endif; ?>
                                        <div class="field-grid">
                                            <?php foreach ($definition['repeater'] as $fieldKey => $field):
                                                $isTags = ($field['type'] ?? '') === 'tags';
                                                $separator = ($field['separator'] ?? ',') === "\n" ? '\n' : ','; ?>
                                                <div class="field<?= ($field['type'] === 'textarea' || $isTags) ? ' full' : '' ?><?= $isTags ? ' tag-field' : '' ?>">
                                                    <label><?= h($field['label']) ?></label>
                                                    <?php if ($isTags): ?>
                                                        <div class="tag-input-container" data-tag-container data-separator="<?= h($separator) ?>">
                                                            <div class="tag-list" role="list"></div>
                                                            <input type="text" class="tag-new-input" placeholder="<?= h(fieldHint($field['label'])) ?>" aria-label="Add <?= h(strtolower($field['label'])) ?>">
                                                        </div>
                                                        <input type="hidden" class="tag-hidden-value" name="lists[<?= h($selectedSection) ?>][__INDEX__][<?= h($fieldKey) ?>]" value="">
                                                    <?php elseif ($field['type'] === 'textarea'): ?><textarea
                                                            name="lists[<?= h($selectedSection) ?>][__INDEX__][<?= h($fieldKey) ?>]"
                                                            rows="4" placeholder="<?= h(fieldHint($field['label'])) ?>"></textarea>
                                                    <?php else: ?><input type="<?= h($field['type']) ?>"
                                                            name="lists[<?= h($selectedSection) ?>][__INDEX__][<?= h($fieldKey) ?>]"
                                                            value="" placeholder="<?= h(fieldHint($field['label'])) ?>"><?php endif; ?>
                                                    <?php if (!empty($field['help'])): ?><span
                                                            class="help"><?= h($field['help']) ?></span><?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                            <?php if ($selectedSection === 'projects'): ?>
                                                <div class="field full upload-field"><label>Project screenshot</label>
                                                    <div class="image-dropzone">
                                                        <div class="dropzone-empty">
                                                            <span class="dropzone-icon" aria-hidden="true"><i class="fa-regular fa-image"></i></span>
                                                            <span>Drag an image here or <button type="button" class="dropzone-browse-link">upload a file</button></span>
                                                        </div>
                                                        <input class="dropzone-file-input" type="file"
                                                            name="project_images[__INDEX__]"
                                                            accept="image/jpeg,image/png,image/webp">
                                                    </div>
                                                    <span class="help">Maximum 2 MB. JPG, PNG, or WEBP.</span>
                                                </div><?php endif; ?>
                                        </div>
                                    </div>
                                </article>
                            </template>
                        <?php endif; ?>
                        <div class="actions">
                            <button type="button" class="button secondary clear-fields-btn"><i class="fa-solid fa-eraser" aria-hidden="true"></i>Clear Fields</button>
                            <button type="button" class="button secondary cancel-changes-btn" disabled><i class="fa-solid fa-rotate-left" aria-hidden="true"></i>Cancel Changes</button>
                            <button class="button" type="submit" name="save_section" value="1" disabled><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Save
                            <?= h($definition['label']) ?></button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>
        </main>
        <!-- Toast Notification Container (Bottom-Right) -->
        <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true">
            <?php if ($dbError !== ''): ?>
                <div class="toast error" role="alert" data-auto-dismiss="7000">
                    <span class="toast-icon" aria-hidden="true"><i class="fa-solid fa-circle-exclamation"></i></span>
                    <div class="toast-body">
                        <div class="toast-title">Database Error</div>
                        <div class="toast-message"><?= h($dbError) ?></div>
                    </div>
                    <button type="button" class="toast-close-btn" aria-label="Close notification">&times;</button>
                    <div class="toast-progress" style="animation-duration: 7000ms;"></div>
                </div>
            <?php endif; ?>
            <?php if ($notice !== ''): ?>
                <?php $isSuccess = (strpos($notice, 'saved.') !== false && strpos($notice, 'could not') === false); ?>
                <div class="toast <?= $isSuccess ? 'success' : 'error' ?>" role="<?= $isSuccess ? 'status' : 'alert' ?>" data-auto-dismiss="<?= $isSuccess ? '4500' : '6500' ?>">
                    <span class="toast-icon" aria-hidden="true">
                        <i class="fa-solid <?= $isSuccess ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                    </span>
                    <div class="toast-body">
                        <div class="toast-title"><?= $isSuccess ? 'Success' : 'Notice' ?></div>
                        <div class="toast-message"><?= h($notice) ?></div>
                    </div>
                    <button type="button" class="toast-close-btn" aria-label="Close notification">&times;</button>
                    <div class="toast-progress" style="animation-duration: <?= $isSuccess ? '4500ms' : '6500ms' ?>;"></div>
                </div>
            <?php endif; ?>
        </div>
        <!-- Image Preview Lightbox Modal -->
        <div id="image-modal" class="cms-modal" role="dialog" aria-modal="true" aria-label="Image preview" hidden>
            <div class="cms-modal-dialog">
                <button type="button" class="cms-modal-close" id="image-modal-close" aria-label="Close preview">&times;</button>
                <img id="image-modal-img" class="cms-modal-img" src="" alt="Full size image preview">
            </div>
        </div>
        <!-- Logout Confirmation Modal -->
        <div id="logout-modal" class="cms-modal" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title" hidden>
            <div class="cms-modal-dialog cms-confirm-dialog">
                <h3 id="logout-modal-title">Log out of CMS?</h3>
                <p>Any unsaved changes on the current page will be lost.</p>
                <div class="cms-confirm-actions">
                    <button type="button" class="button secondary" id="logout-modal-cancel">Cancel</button>
                    <a href="?logout=1" class="button danger" id="logout-modal-confirm">Logout</a>
                </div>
            </div>
        </div>
        <script>
            // --- Requirement 1: Interactive Tag/Chip Inputs ---
            function initTagInput(container) {
                if (!container || container.dataset.tagInitialized === 'true') return;
                container.dataset.tagInitialized = 'true';

                const fieldWrapper = container.closest('.field') || container.parentElement;
                const hiddenInput = fieldWrapper ? fieldWrapper.querySelector('.tag-hidden-value') : null;
                const tagList = container.querySelector('.tag-list');
                const textInput = container.querySelector('.tag-new-input');
                if (!hiddenInput || !tagList || !textInput) return;

                const separatorAttr = container.dataset.separator;
                const isNewline = separatorAttr === '\\n' || separatorAttr === '\n';
                const joinDelimiter = isNewline ? '\n' : ', ';

                const tags = [];

                function syncHiddenInput() {
                    hiddenInput.value = tags.join(joinDelimiter);
                    hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                    hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                }

                function renderChip(text) {
                    const chip = document.createElement('span');
                    chip.className = 'tag-chip';
                    chip.setAttribute('role', 'listitem');

                    const textSpan = document.createElement('span');
                    textSpan.className = 'tag-chip-text';
                    textSpan.textContent = text;
                    chip.appendChild(textSpan);

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'tag-chip-remove';
                    removeBtn.setAttribute('aria-label', `Remove ${text}`);
                    removeBtn.setAttribute('tabindex', '-1');
                    removeBtn.innerHTML = '&times;';
                    removeBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const idx = tags.indexOf(text);
                        if (idx !== -1) tags.splice(idx, 1);
                        chip.remove();
                        syncHiddenInput();
                        textInput.focus();
                    });
                    chip.appendChild(removeBtn);

                    tagList.appendChild(chip);
                }

                function addTags(rawText) {
                    if (!rawText) return;
                    const items = rawText.split(/[,\r\n]+/);
                    let added = false;
                    items.forEach((item) => {
                        const trimmed = item.trim();
                        if (trimmed !== '') {
                            tags.push(trimmed);
                            renderChip(trimmed);
                            added = true;
                        }
                    });
                    if (added) {
                        syncHiddenInput();
                    }
                }

                // Populate initial tags from existing hidden input value
                const initialVal = hiddenInput.value || '';
                if (initialVal.trim() !== '') {
                    const initialItems = isNewline ? initialVal.split(/\r?\n/) : initialVal.split(',');
                    initialItems.forEach((item) => {
                        const trimmed = item.trim();
                        if (trimmed !== '') {
                            tags.push(trimmed);
                            renderChip(trimmed);
                        }
                    });
                }

                // Click on container focuses input
                container.addEventListener('click', (e) => {
                    if (e.target !== textInput && !e.target.closest('.tag-chip-remove')) {
                        textInput.focus();
                    }
                });

                // Enter or Comma creates tag; Backspace on empty removes last tag
                textInput.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ',') {
                        e.preventDefault();
                        if (textInput.value.trim() !== '') {
                            addTags(textInput.value);
                            textInput.value = '';
                        }
                    } else if (e.key === 'Backspace' && textInput.value === '' && tags.length > 0) {
                        tags.pop();
                        const lastChip = tagList.lastElementChild;
                        if (lastChip) lastChip.remove();
                        syncHiddenInput();
                    }
                });

                // Commit pending tag on blur
                textInput.addEventListener('blur', () => {
                    if (textInput.value.trim() !== '') {
                        addTags(textInput.value);
                        textInput.value = '';
                    }
                });

                // Support pasting multiple tags
                textInput.addEventListener('paste', (e) => {
                    const pasted = (e.clipboardData || window.clipboardData)?.getData('text');
                    if (pasted && (pasted.includes(',') || pasted.includes('\n'))) {
                        e.preventDefault();
                        addTags(pasted);
                        textInput.value = '';
                    }
                });

                container.__flushTagInput = () => {
                    if (textInput.value.trim() !== '') {
                        addTags(textInput.value);
                        textInput.value = '';
                    }
                };

                container.__clearTags = () => {
                    tags.length = 0;
                    tagList.innerHTML = '';
                    textInput.value = '';
                    syncHiddenInput();
                };
            }

            function initAllTagInputs(root = document) {
                root.querySelectorAll('[data-tag-container]').forEach(initTagInput);
            }

            // --- Requirement 2: Live Image Previews with 'X' Remove Button ---
            document.addEventListener('change', (event) => {
                const input = event.target;
                if (!(input instanceof HTMLInputElement) || input.type !== 'file') return;

                const file = input.files && input.files[0];
                const uploadField = input.closest('.upload-field') || input.parentElement;
                if (!uploadField) return;

                if (!file || !file.type.startsWith('image/')) return;

                const dropzone = input.closest('.image-dropzone');
                const previewUrl = URL.createObjectURL(file);
                let wrapper = uploadField.querySelector('.image-preview-wrapper');

                if (wrapper) {
                    let preview = wrapper.querySelector('.image-preview');
                    if (preview) {
                        if (preview.dataset.objectUrl) {
                            URL.revokeObjectURL(preview.dataset.objectUrl);
                        }
                        preview.src = previewUrl;
                        preview.dataset.objectUrl = previewUrl;
                    } else {
                        preview = document.createElement('img');
                        preview.className = 'image-preview';
                        preview.alt = 'Selected file preview';
                        preview.src = previewUrl;
                        preview.dataset.objectUrl = previewUrl;
                        wrapper.insertBefore(preview, wrapper.firstChild);
                    }
                    if (!wrapper.querySelector('.preview-remove-btn')) {
                        const removeBtn = document.createElement('button');
                        removeBtn.type = 'button';
                        removeBtn.className = 'preview-remove-btn';
                        removeBtn.setAttribute('aria-label', 'Remove image');
                        removeBtn.innerHTML = '&times;';
                        wrapper.appendChild(removeBtn);
                    }
                } else {
                    wrapper = document.createElement('div');
                    wrapper.className = 'image-preview-wrapper';

                    const preview = document.createElement('img');
                    preview.className = 'image-preview';
                    preview.alt = 'Selected file preview';
                    preview.src = previewUrl;
                    preview.dataset.objectUrl = previewUrl;
                    wrapper.appendChild(preview);

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'preview-remove-btn';
                    removeBtn.setAttribute('aria-label', 'Remove image');
                    removeBtn.innerHTML = '&times;';
                    wrapper.appendChild(removeBtn);

                    if (dropzone) {
                        dropzone.insertBefore(wrapper, dropzone.firstChild);
                    } else {
                        input.parentNode.insertBefore(wrapper, input);
                    }
                }
                if (dropzone) {
                    dropzone.classList.add('has-preview');
                }
            });

            // Handle dropzone browse link & preview 'X' button & image modal
            const imageModal = document.getElementById('image-modal');
            const imageModalImg = document.getElementById('image-modal-img');
            const imageModalClose = document.getElementById('image-modal-close');

            function closeImageModal() {
                if (!imageModal) return;
                imageModal.hidden = true;
                if (imageModalImg) imageModalImg.src = '';
            }

            if (imageModalClose) {
                imageModalClose.addEventListener('click', closeImageModal);
            }
            if (imageModal) {
                imageModal.addEventListener('click', (event) => {
                    if (event.target === imageModal) {
                        closeImageModal();
                    }
                });
            }
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && imageModal && !imageModal.hidden) {
                    closeImageModal();
                }
                if (event.key === 'Escape' && logoutModal && !logoutModal.hidden) {
                    closeLogoutModal();
                }
            });

            // Logout confirmation modal
            const logoutLink = document.getElementById('cms-logout-link');
            const logoutModal = document.getElementById('logout-modal');
            const logoutModalCancel = document.getElementById('logout-modal-cancel');

            function closeLogoutModal() {
                if (!logoutModal) return;
                logoutModal.hidden = true;
            }

            if (logoutLink && logoutModal) {
                logoutLink.addEventListener('click', (event) => {
                    event.preventDefault();
                    logoutModal.hidden = false;
                });
            }
            if (logoutModalCancel) {
                logoutModalCancel.addEventListener('click', closeLogoutModal);
            }
            if (logoutModal) {
                logoutModal.addEventListener('click', (event) => {
                    if (event.target === logoutModal) {
                        closeLogoutModal();
                    }
                });
            }

            document.addEventListener('click', (event) => {
                const browseBtn = event.target.closest('.dropzone-browse-link');
                if (browseBtn) {
                    const dropzone = browseBtn.closest('.image-dropzone');
                    const fileInput = dropzone ? dropzone.querySelector('input[type="file"]') : null;
                    if (fileInput) fileInput.click();
                    return;
                }

                const previewImg = event.target.closest('.image-preview');
                if (previewImg && imageModal && imageModalImg) {
                    imageModalImg.src = previewImg.src;
                    imageModalImg.alt = previewImg.alt || 'Full size image preview';
                    imageModal.hidden = false;
                    return;
                }

                const removeBtn = event.target.closest('.preview-remove-btn');
                if (!removeBtn) return;

                const wrapper = removeBtn.closest('.image-preview-wrapper');
                if (!wrapper) return;

                const dropzone = wrapper.closest('.image-dropzone');
                const uploadField = wrapper.closest('.upload-field') || wrapper.parentElement;
                const fileInput = uploadField ? uploadField.querySelector('input[type="file"]') : null;
                if (fileInput) {
                    fileInput.value = '';
                }

                // Clear any hidden existing image inputs
                let existingInput = uploadField ? uploadField.querySelector('input[type="hidden"][name*="existing"]') : null;
                if (!existingInput) {
                    const parentCard = wrapper.closest('.skill-item-card, .repeat-item, form');
                    if (parentCard) {
                        existingInput = parentCard.querySelector('input[type="hidden"][name*="existing"]');
                    }
                }
                if (existingInput) {
                    existingInput.value = '';
                }

                const preview = wrapper.querySelector('.image-preview');
                if (preview && preview.dataset.objectUrl) {
                    URL.revokeObjectURL(preview.dataset.objectUrl);
                }

                wrapper.remove();
                if (dropzone) {
                    dropzone.classList.remove('has-preview');
                }

                if (fileInput) {
                    fileInput.dispatchEvent(new Event('change', { bubbles: true }));
                } else if (existingInput) {
                    existingInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
                watchedForms.forEach(({ updateSaveState }) => updateSaveState());
            });

            // Drag & drop support for .image-dropzone
            document.addEventListener('dragover', (event) => {
                const dropzone = event.target.closest('.image-dropzone');
                if (!dropzone) return;
                event.preventDefault();
                dropzone.classList.add('is-dragover');
            });

            document.addEventListener('dragleave', (event) => {
                const dropzone = event.target.closest('.image-dropzone');
                if (!dropzone) return;
                if (!dropzone.contains(event.relatedTarget)) {
                    dropzone.classList.remove('is-dragover');
                }
            });

            document.addEventListener('drop', (event) => {
                const dropzone = event.target.closest('.image-dropzone');
                if (!dropzone) return;
                event.preventDefault();
                dropzone.classList.remove('is-dragover');

                const files = event.dataTransfer && event.dataTransfer.files;
                const fileInput = dropzone.querySelector('input[type="file"]');
                if (!files || files.length === 0 || !fileInput) return;

                try {
                    const dt = new DataTransfer();
                    dt.items.add(files[0]);
                    fileInput.files = dt.files;
                    fileInput.dispatchEvent(new Event('change', { bubbles: true }));
                } catch {
                    // Fallback if DataTransfer is restricted
                }
            });

            // --- Drag-and-Drop Unified Reordering (Skills, Layout Settings, Repeaters) ---
            let draggedElement = null;
            let dragContainer = null;

            function updateOrderListState(list) {
                if (!list) return;
                const items = list.querySelectorAll('.order-item');
                items.forEach((row, index) => {
                    const upBtn = row.querySelector('.move-up');
                    const downBtn = row.querySelector('.move-down');
                    if (upBtn) upBtn.disabled = index === 0;
                    if (downBtn) downBtn.disabled = index === items.length - 1;
                });
            }

            function reindexSkillsInCategory(categoryBlock) {
                if (!categoryBlock) return;
                const catIdx = categoryBlock.dataset.categoryIndex;
                const skillsList = categoryBlock.querySelector('[data-skills-list]');
                if (!skillsList) return;

                skillsList.querySelectorAll('.skill-item-card').forEach((card, skillIdx) => {
                    card.dataset.skillIndex = String(skillIdx);
                    const titleDisplay = card.querySelector('.skill-title-display');
                    const titleInput = card.querySelector('.skill-title-input');
                    if (titleDisplay && titleInput && !titleInput.value.trim()) {
                        titleDisplay.textContent = `Skill ${skillIdx + 1}`;
                    }
                    card.querySelectorAll('[name]').forEach((input) => {
                        input.name = input.name.replace(/\[skills\]\[\d+\]/, `[skills][${skillIdx}]`);
                        input.name = input.name.replace(/skill_images\[\d+\]\[\d+\]/, `skill_images[${catIdx}][${skillIdx}]`);
                    });
                });

                const countBadge = categoryBlock.querySelector('.category-count-badge');
                if (countBadge) {
                    const count = skillsList.querySelectorAll('.skill-item-card').length;
                    countBadge.textContent = `${count} ${count === 1 ? 'skill' : 'skills'}`;
                }
            }

            function reindexAllCategories() {
                const container = document.getElementById('skill-categories-container');
                if (!container) return;
                container.querySelectorAll('.skill-category-block').forEach((block, catIdx) => {
                    block.dataset.categoryIndex = String(catIdx);
                    block.querySelectorAll('.category-name-input').forEach((input) => {
                        input.name = `skill_categories[${catIdx}][name]`;
                    });
                    const descInput = block.querySelector('[name*="[description]"]');
                    if (descInput && !descInput.closest('.skill-item-card')) {
                        descInput.name = `skill_categories[${catIdx}][description]`;
                    }
                    reindexSkillsInCategory(block);
                });
            }

            function reindexRepeater(repeater) {
                if (!repeater) return;
                repeater.querySelectorAll('.repeat-item').forEach((item, index) => {
                    const numBadge = item.querySelector('.entry-index-num');
                    if (numBadge) numBadge.textContent = String(index + 1);
                    item.querySelectorAll('[name]').forEach((input) => {
                        input.name = input.name.replace(/\[\d+\]/, `[${index}]`);
                    });
                });
            }

            // Drag handle activation on mousedown
            document.addEventListener('mousedown', (e) => {
                const grip = e.target.closest('.drag-handle, .order-grip');
                if (!grip) return;
                const draggable = grip.closest('.order-item, .skill-item-card, .skill-category-block, .repeat-item');
                if (draggable) {
                    draggable.setAttribute('draggable', 'true');
                }
            });

            document.addEventListener('mouseup', () => {
                if (!draggedElement) {
                    document.querySelectorAll('[draggable="true"]').forEach((el) => el.removeAttribute('draggable'));
                }
            });

            document.addEventListener('dragstart', (e) => {
                const item = e.target.closest('.order-item, .skill-item-card, .skill-category-block, .repeat-item');
                if (!item || item.getAttribute('draggable') !== 'true') {
                    e.preventDefault();
                    return;
                }
                draggedElement = item;
                dragContainer = item.parentElement;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', '');

                requestAnimationFrame(() => {
                    if (draggedElement) {
                        draggedElement.classList.add('is-dragging');
                    }
                });
            });

            document.addEventListener('dragover', (e) => {
                if (!draggedElement || !dragContainer) return;
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';

                const target = e.target.closest('.order-item, .skill-item-card, .skill-category-block, .repeat-item');
                if (!target || target === draggedElement || target.parentElement !== dragContainer) {
                    return;
                }

                const rect = target.getBoundingClientRect();
                const midY = rect.top + rect.height / 2;

                if (e.clientY < midY) {
                    if (target.previousElementSibling !== draggedElement) {
                        dragContainer.insertBefore(draggedElement, target);
                    }
                } else {
                    if (target.nextElementSibling !== draggedElement) {
                        dragContainer.insertBefore(draggedElement, target.nextSibling);
                    }
                }
            });

            document.addEventListener('dragend', () => {
                if (!draggedElement) return;

                draggedElement.classList.remove('is-dragging');
                draggedElement.removeAttribute('draggable');

                const container = dragContainer;
                draggedElement = null;
                dragContainer = null;

                if (!container) return;

                if (container.classList.contains('order-list')) {
                    updateOrderListState(container);
                } else if (container.hasAttribute('data-skills-list')) {
                    const catBlock = container.closest('.skill-category-block');
                    if (catBlock) reindexSkillsInCategory(catBlock);
                } else if (container.id === 'skill-categories-container') {
                    reindexAllCategories();
                } else if (container.hasAttribute('data-repeater')) {
                    reindexRepeater(container);
                }

                watchedForms.forEach(({ updateSaveState }) => updateSaveState());
            });

            // --- Collapsible Cards & Toolbar Controls ---
            document.addEventListener('click', (event) => {
                // Collapse / Expand toggle button click
                const toggleBtn = event.target.closest('.collapse-toggle-btn');
                if (toggleBtn) {
                    const card = toggleBtn.closest('.repeat-item, .skill-item-card');
                    if (card) card.classList.toggle('is-collapsed');
                    return;
                }

                // Header click toggles collapse (outside buttons, inputs, links, drag grips)
                const head = event.target.closest('.repeat-head, .skill-card-head');
                if (head && !event.target.closest('button, input, textarea, a, .drag-handle, .order-grip, .order-buttons')) {
                    const card = head.closest('.repeat-item, .skill-item-card');
                    if (card) card.classList.toggle('is-collapsed');
                    return;
                }

                // Collapse all in section
                const collapseAllBtn = event.target.closest('.collapse-all-btn');
                if (collapseAllBtn) {
                    const container = collapseAllBtn.closest('.panel') || document;
                    container.querySelectorAll('.repeat-item, .skill-item-card').forEach((card) => {
                        card.classList.add('is-collapsed');
                    });
                    return;
                }

                // Expand all in section
                const expandAllBtn = event.target.closest('.expand-all-btn');
                if (expandAllBtn) {
                    const container = expandAllBtn.closest('.panel') || document;
                    container.querySelectorAll('.repeat-item, .skill-item-card').forEach((card) => {
                        card.classList.remove('is-collapsed');
                    });
                    return;
                }

                // Collapse skills in category
                const collapseCatSkillsBtn = event.target.closest('.collapse-category-skills-btn');
                if (collapseCatSkillsBtn) {
                    const section = collapseCatSkillsBtn.closest('.skills-nested-section');
                    if (section) {
                        section.querySelectorAll('.skill-item-card').forEach((card) => card.classList.add('is-collapsed'));
                    }
                    return;
                }

                // Expand skills in category
                const expandCatSkillsBtn = event.target.closest('.expand-category-skills-btn');
                if (expandCatSkillsBtn) {
                    const section = expandCatSkillsBtn.closest('.skills-nested-section');
                    if (section) {
                        section.querySelectorAll('.skill-item-card').forEach((card) => card.classList.remove('is-collapsed'));
                    }
                    return;
                }
            });

            // Live Title & Summary Syncing
            document.addEventListener('input', (event) => {
                const input = event.target;
                if (!input) return;

                // Category name
                if (input.classList.contains('category-name-input')) {
                    const block = input.closest('.skill-category-block');
                    if (block) {
                        const titleDisplay = block.querySelector('.category-title-display');
                        if (titleDisplay) {
                            titleDisplay.textContent = input.value.trim() || 'New Category';
                        }
                    }
                    return;
                }

                // Skill card title and short description pill
                const skillCard = input.closest('.skill-item-card');
                if (skillCard) {
                    if (input.classList.contains('skill-title-input')) {
                        const display = skillCard.querySelector('.skill-title-display');
                        if (display) {
                            display.textContent = input.value.trim() || `Skill ${parseInt(skillCard.dataset.skillIndex, 10) + 1}`;
                        }
                    } else if (input.classList.contains('skill-desc-input')) {
                        const pill = skillCard.querySelector('.skill-desc-pill');
                        if (pill) {
                            pill.textContent = input.value.trim();
                            pill.classList.toggle('is-hidden', !input.value.trim());
                        }
                    }
                    return;
                }

                // Repeater item entry title preview
                const repeatItem = input.closest('.repeat-item');
                if (repeatItem && !repeatItem.classList.contains('skill-category-block')) {
                    const firstInput = repeatItem.querySelector('.repeat-body input[type="text"]');
                    if (input === firstInput) {
                        const preview = repeatItem.querySelector('.entry-title-preview');
                        if (preview) {
                            preview.textContent = input.value.trim() ? `— ${input.value.trim()}` : '';
                        }
                    }
                }
            });

            // --- Skills Category & Item Addition/Removal Handlers ---
            document.addEventListener('click', (event) => {
                // Add Category
                const addCatBtn = event.target.closest('.add-category-btn');
                if (addCatBtn) {
                    const container = document.getElementById('skill-categories-container');
                    const template = document.getElementById('category-template');
                    if (!container || !template) return;

                    const existingBlocks = container.querySelectorAll('.skill-category-block');
                    let maxCatIdx = -1;
                    existingBlocks.forEach((block) => {
                        const idx = parseInt(block.dataset.categoryIndex, 10);
                        if (!isNaN(idx) && idx > maxCatIdx) maxCatIdx = idx;
                    });
                    const nextCatIdx = maxCatIdx + 1;

                    const clone = template.content.cloneNode(true);
                    const categoryBlock = clone.querySelector('.skill-category-block');
                    categoryBlock.dataset.categoryIndex = String(nextCatIdx);

                    clone.querySelectorAll('[name]').forEach((input) => {
                        input.name = input.name.replaceAll('__CAT_INDEX__', String(nextCatIdx));
                    });

                    container.appendChild(clone);
                    watchedForms.forEach(({ updateSaveState }) => updateSaveState());
                    return;
                }

                // Remove Category
                const removeCatBtn = event.target.closest('.remove-category-btn');
                if (removeCatBtn) {
                    const block = removeCatBtn.closest('.skill-category-block');
                    if (block) {
                        block.remove();
                        reindexAllCategories();
                        watchedForms.forEach(({ updateSaveState }) => updateSaveState());
                    }
                    return;
                }

                // Add Skill to Category
                const addSkillBtn = event.target.closest('.add-skill-btn');
                if (addSkillBtn) {
                    const categoryBlock = addSkillBtn.closest('.skill-category-block');
                    const template = document.getElementById('skill-template');
                    if (!categoryBlock || !template) return;

                    const skillsList = categoryBlock.querySelector('[data-skills-list]');
                    if (!skillsList) return;

                    const catIdx = categoryBlock.dataset.categoryIndex || '0';
                    const existingCards = skillsList.querySelectorAll('.skill-item-card');
                    let maxSkillIdx = -1;
                    existingCards.forEach((card) => {
                        const idx = parseInt(card.dataset.skillIndex, 10);
                        if (!isNaN(idx) && idx > maxSkillIdx) maxSkillIdx = idx;
                    });
                    const nextSkillIdx = maxSkillIdx + 1;

                    const clone = template.content.cloneNode(true);
                    const skillCard = clone.querySelector('.skill-item-card');
                    skillCard.dataset.skillIndex = String(nextSkillIdx);

                    clone.querySelectorAll('[name]').forEach((input) => {
                        input.name = input.name
                            .replaceAll('__CAT_INDEX__', String(catIdx))
                            .replaceAll('__SKILL_INDEX__', String(nextSkillIdx));
                    });

                    const titleDisplay = clone.querySelector('.skill-title-display');
                    if (titleDisplay) {
                        titleDisplay.textContent = titleDisplay.textContent.replaceAll('__SKILL_INDEX_PLUS_1__', String(nextSkillIdx + 1));
                    }

                    skillsList.appendChild(clone);
                    reindexSkillsInCategory(categoryBlock);
                    watchedForms.forEach(({ updateSaveState }) => updateSaveState());
                    return;
                }

                // Remove Skill from Category
                const removeSkillBtn = event.target.closest('.remove-skill-btn');
                if (removeSkillBtn) {
                    const card = removeSkillBtn.closest('.skill-item-card');
                    if (card) {
                        const categoryBlock = card.closest('.skill-category-block');
                        card.remove();
                        if (categoryBlock) reindexSkillsInCategory(categoryBlock);
                        watchedForms.forEach(({ updateSaveState }) => updateSaveState());
                    }
                    return;
                }
            });

            // Initialize all tag inputs on load
            initAllTagInputs();

            // Ensure any uncommitted tag text is packaged before submitting
            document.querySelectorAll('form').forEach((form) => {
                form.addEventListener('submit', () => {
                    form.querySelectorAll('[data-tag-container]').forEach((container) => {
                        if (typeof container.__flushTagInput === 'function') {
                            container.__flushTagInput();
                        }
                    });
                });
            });

            // Form state watcher for Save & Cancel Changes button enablement
            const watchedForms = Array.from(document.querySelectorAll('form')).map((form) => {
                const saveButton = form.querySelector('button[name="save_section"], button[name="save_order"], button[name="save_navbar_logo"]');
                const cancelButton = form.querySelector('.cancel-changes-btn');
                if (!saveButton) return null;

                const signature = () => Array.from(form.elements)
                    .filter((field) => field.name && !['csrf_token', 'section_key'].includes(field.name) && !['button', 'submit'].includes(field.type))
                    .map((field) => {
                        const value = field.type === 'file'
                            ? Array.from(field.files || []).map((file) => file.name).join(',')
                            : (field.type === 'checkbox' || field.type === 'radio' ? String(field.checked) : field.value);
                        return `${field.name}:${field.type}:${value}`;
                    }).join('|');
                const initialSignature = signature();
                const updateSaveState = () => {
                    const unchanged = signature() === initialSignature;
                    saveButton.disabled = unchanged;
                    if (cancelButton) cancelButton.disabled = unchanged;
                };

                if (cancelButton) {
                    cancelButton.addEventListener('click', () => {
                        window.location.href = window.location.pathname + window.location.search;
                    });
                }

                form.addEventListener('input', updateSaveState);
                form.addEventListener('change', updateSaveState);
                return { form, updateSaveState };
            }).filter(Boolean);

            // Repeater Add Row handling
            document.querySelectorAll('.add-row').forEach((button) => {
                button.addEventListener('click', () => {
                    const repeater = document.querySelector('[data-repeater]');
                    const template = document.getElementById('row-template');
                    if (!repeater || !template) return;
                    const indexes = Array.from(repeater.querySelectorAll('[name]')).map((input) => {
                        const matches = input.name.match(/\[(\d+)\]/g) || [];
                        return matches.map((match) => Number(match.slice(1, -1))).pop() ?? -1;
                    });
                    const nextIndex = Math.max(-1, ...indexes) + 1;
                    const fragment = template.content.cloneNode(true);
                    fragment.querySelectorAll('[name]').forEach((input) => { input.name = input.name.replaceAll('__INDEX__', String(nextIndex)); });
                    const numBadge = fragment.querySelector('.entry-index-num');
                    if (numBadge) {
                        numBadge.textContent = numBadge.textContent.replaceAll('__INDEX_PLUS_1__', String(nextIndex + 1));
                    }
                    repeater.appendChild(fragment);
                    reindexRepeater(repeater);
                    initAllTagInputs(repeater);
                    watchedForms.find(({ form }) => form.contains(repeater))?.updateSaveState();
                });
            });

            // Remove Row & Move Up/Down handlers
            document.addEventListener('click', (event) => {
                const removeButton = event.target.closest('.remove-row');
                if (removeButton) {
                    const repeater = removeButton.closest('[data-repeater]');
                    removeButton.closest('.repeat-item').remove();
                    if (repeater) reindexRepeater(repeater);
                    watchedForms.find(({ form }) => form.contains(repeater))?.updateSaveState();
                }
                const moveButton = event.target.closest('.move-up, .move-down');
                if (moveButton) {
                    const item = moveButton.closest('.order-item');
                    if (moveButton.classList.contains('move-up') && item.previousElementSibling) item.parentNode.insertBefore(item, item.previousElementSibling);
                    if (moveButton.classList.contains('move-down') && item.nextElementSibling) item.parentNode.insertBefore(item.nextElementSibling, item);
                    updateOrderListState(item.parentNode);
                    watchedForms.find(({ form }) => form.contains(item))?.updateSaveState();
                }
            });

            // --- Toast Notification System (Bottom-Right) ---
            function initToast(toast) {
                if (!toast || toast.dataset.initialized === 'true') return;
                toast.dataset.initialized = 'true';

                // Trigger smooth CSS slide-in
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        toast.classList.add('is-visible');
                    });
                });

                const duration = parseInt(toast.dataset.autoDismiss, 10) || 4500;
                let dismissTimer = null;
                let remainingTime = duration;
                let startTime = Date.now();

                function startTimer() {
                    if (duration <= 0) return;
                    startTime = Date.now();
                    dismissTimer = setTimeout(() => {
                        hideToast(toast);
                    }, remainingTime);
                }

                function pauseTimer() {
                    if (!dismissTimer) return;
                    clearTimeout(dismissTimer);
                    dismissTimer = null;
                    remainingTime = Math.max(0, remainingTime - (Date.now() - startTime));
                    toast.classList.add('is-paused');
                }

                function resumeTimer() {
                    if (remainingTime > 0) {
                        toast.classList.remove('is-paused');
                        startTimer();
                    }
                }

                toast.addEventListener('mouseenter', pauseTimer);
                toast.addEventListener('mouseleave', resumeTimer);

                const closeBtn = toast.querySelector('.toast-close-btn');
                if (closeBtn) {
                    closeBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        hideToast(toast);
                    });
                }

                startTimer();
            }

            function hideToast(toast) {
                if (!toast || toast.classList.contains('is-hiding')) return;
                toast.classList.remove('is-visible');
                toast.classList.add('is-hiding');
                setTimeout(() => {
                    toast.remove();
                }, 350);
            }

            function escapeToastHtml(str) {
                const div = document.createElement('div');
                div.textContent = str;
                return div.innerHTML;
            }

            function showToast(message, type = 'success', duration = 4500, title = '') {
                let container = document.getElementById('toast-container');
                if (!container) {
                    container = document.createElement('div');
                    container.id = 'toast-container';
                    container.className = 'toast-container';
                    container.setAttribute('aria-live', 'polite');
                    container.setAttribute('aria-atomic', 'true');
                    document.body.appendChild(container);
                }

                const defaultTitle = type === 'success' ? 'Success' : (type === 'error' ? 'Error' : 'Notice');
                const toastTitle = title || defaultTitle;
                const iconClass = type === 'success' ? 'fa-circle-check' : (type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-info');

                const toast = document.createElement('div');
                toast.className = `toast ${type}`;
                toast.setAttribute('role', type === 'success' ? 'status' : 'alert');
                toast.dataset.autoDismiss = String(duration);

                toast.innerHTML = `
                    <span class="toast-icon" aria-hidden="true"><i class="fa-solid ${iconClass}"></i></span>
                    <div class="toast-body">
                        <div class="toast-title">${escapeToastHtml(toastTitle)}</div>
                        <div class="toast-message">${escapeToastHtml(message)}</div>
                    </div>
                    <button type="button" class="toast-close-btn" aria-label="Close notification">&times;</button>
                    ${duration > 0 ? `<div class="toast-progress" style="animation-duration: ${duration}ms;"></div>` : ''}
                `;

                container.appendChild(toast);
                initToast(toast);
                return toast;
            }

            window.showToast = showToast;

            // Initialize all existing server-rendered toasts on load
            document.querySelectorAll('#toast-container .toast').forEach(initToast);

            // --- Clear Fields & Clear All Fields Handlers ---
            const DEFAULT_SECTION_ORDER = ['home', 'about', 'experience', 'skills', 'projects', 'education', 'contact'];

            function clearFormFields(form) {
                if (!form) return;

                // Clear text, email, url, search, tel inputs and textareas
                form.querySelectorAll('input, textarea').forEach((field) => {
                    if (field.name && ['csrf_token', 'section_key'].includes(field.name)) return;
                    if (field.type === 'hidden') {
                        if (field.name.includes('existing') || field.classList.contains('tag-hidden-value')) {
                            field.value = '';
                        }
                        return;
                    }
                    if (['text', 'email', 'url', 'search', 'tel'].includes(field.type) || field.tagName === 'TEXTAREA') {
                        field.value = '';
                    } else if (field.type === 'checkbox') {
                        field.checked = false;
                    } else if (field.type === 'file') {
                        field.value = '';
                    }
                });

                // Clear tag chips
                form.querySelectorAll('[data-tag-container]').forEach((container) => {
                    if (typeof container.__clearTags === 'function') {
                        container.__clearTags();
                    }
                });

                // Remove image previews
                form.querySelectorAll('.image-preview-wrapper').forEach((wrapper) => {
                    const dropzone = wrapper.closest('.image-dropzone');
                    const preview = wrapper.querySelector('.image-preview');
                    if (preview && preview.dataset.objectUrl) {
                        URL.revokeObjectURL(preview.dataset.objectUrl);
                    }
                    wrapper.remove();
                    if (dropzone) {
                        dropzone.classList.remove('has-preview');
                    }
                });

                // Reset layout order list if applicable
                const orderList = form.querySelector('.order-list');
                if (orderList) {
                    const itemsByKey = new Map();
                    orderList.querySelectorAll('.order-item').forEach((item) => {
                        const keyInput = item.querySelector('input[name="order[]"]');
                        if (keyInput) itemsByKey.set(keyInput.value, item);
                    });
                    DEFAULT_SECTION_ORDER.forEach((key) => {
                        const item = itemsByKey.get(key);
                        if (item) orderList.appendChild(item);
                    });
                    updateOrderListState(orderList);
                }

                // Update live title previews if present
                form.querySelectorAll('.entry-title-preview').forEach((preview) => {
                    preview.textContent = '';
                });
                form.querySelectorAll('.category-title-display').forEach((el) => {
                    el.textContent = 'New Category';
                });
                form.querySelectorAll('.skill-desc-pill').forEach((pill) => {
                    pill.textContent = '';
                    pill.classList.add('is-hidden');
                });

                watchedForms.forEach(({ updateSaveState }) => updateSaveState());
            }

            // Per-section Clear Fields button
            document.addEventListener('click', (event) => {
                const clearBtn = event.target.closest('.clear-fields-btn');
                if (!clearBtn) return;

                const form = clearBtn.closest('form');
                if (!form) return;

                clearFormFields(form);
                showToast('Fields cleared. Click Save to apply changes.', 'info');
            });

            // Global Clear All Fields button in Layout Settings
            const clearAllCmsBtn = document.getElementById('clear-all-cms-btn');
            if (clearAllCmsBtn) {
                clearAllCmsBtn.addEventListener('click', () => {
                    const confirmed = confirm(
                        "Clear all input fields across every CMS section? Your database won't be overwritten until you save."
                    );
                    if (!confirmed) return;

                    document.querySelectorAll('form').forEach(clearFormFields);
                    try {
                        sessionStorage.setItem(
                            'cms_clear_all_sections',
                            JSON.stringify(DEFAULT_SECTION_ORDER)
                        );
                    } catch {
                        // Ignore storage quota errors
                    }
                    showToast('All CMS fields cleared.', 'success');
                });
            }

            // Apply pending global clear when navigating to another CMS section
            try {
                const pendingRaw = sessionStorage.getItem('cms_clear_all_sections');
                if (pendingRaw) {
                    const pendingSections = JSON.parse(pendingRaw);
                    const currentSectionInput = document.querySelector('input[name="section_key"]');
                    const currentKey = currentSectionInput ? currentSectionInput.value : '';
                    if (Array.isArray(pendingSections) && currentKey && pendingSections.includes(currentKey)) {
                        const activeForm = currentSectionInput.closest('form');
                        clearFormFields(activeForm);
                        const remaining = pendingSections.filter((s) => s !== currentKey);
                        if (remaining.length > 0) {
                            sessionStorage.setItem('cms_clear_all_sections', JSON.stringify(remaining));
                        } else {
                            sessionStorage.removeItem('cms_clear_all_sections');
                        }
                        showToast('Fields cleared. Click Save to apply changes.', 'info');
                    }
                }
            } catch {
                // Ignore storage errors
            }
        </script>
    <?php endif; ?>
</body>

</html>