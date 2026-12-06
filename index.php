<?php
require_once __DIR__ . '/api/database.php';

$portfolioCms = [];
$portfolioSectionOrder = ['home', 'about', 'experience', 'skills', 'projects', 'education', 'contact'];

function portfolioCleanContent($value)
{
    if (is_array($value)) {
        foreach ($value as $key => $item) {
            $value[$key] = portfolioCleanContent($item);
        }
        return $value;
    }
    if (is_string($value) && preg_match('/^\[[^\]]+\]$/', trim($value))) {
        return '';
    }
    return $value;
}

try {
    $portfolioDb = getDatabaseConnection();
    foreach ($portfolioDb->query('SELECT section_key, content_json FROM portfolio_cms_content')->fetchAll() as $portfolioRecord) {
        $portfolioDecoded = json_decode($portfolioRecord['content_json'], true);
        if (is_array($portfolioDecoded)) {
            $portfolioCms[$portfolioRecord['section_key']] = portfolioCleanContent($portfolioDecoded);
        }
    }
    $portfolioOrderStatement = $portfolioDb->prepare('SELECT setting_value FROM portfolio_cms_settings WHERE setting_key = :key');
    $portfolioOrderStatement->execute(['key' => 'section_order']);
    $portfolioSavedOrder = json_decode((string) $portfolioOrderStatement->fetchColumn(), true);
    if (
        is_array($portfolioSavedOrder) && count($portfolioSavedOrder) === count($portfolioSectionOrder)
        && count(array_filter($portfolioSavedOrder, 'is_string')) === count($portfolioSectionOrder)
        && count(array_unique($portfolioSavedOrder)) === count($portfolioSectionOrder)
        && count(array_diff($portfolioSavedOrder, $portfolioSectionOrder)) === 0
    ) {
        $portfolioSectionOrder = $portfolioSavedOrder;
    }
} catch (Throwable $exception) {
    $portfolioCms = [];
    $portfolioSectionOrder = ['home', 'about', 'experience', 'skills', 'projects', 'education', 'contact'];
}

function portfolioEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function portfolioSafeUrl($value): string
{
    $value = is_string($value) ? trim($value) : '';
    if ($value === '' || filter_var($value, FILTER_VALIDATE_URL) === false) {
        return '';
    }
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $value : '';
}

function portfolioProfileUrl($value, string $baseUrl): string
{
    $safeUrl = portfolioSafeUrl($value);
    if ($safeUrl !== '') {
        return $safeUrl;
    }
    $handle = ltrim(is_string($value) ? trim($value) : '', '@');
    return preg_match('/^[A-Za-z0-9][A-Za-z0-9-]*$/', $handle) ? $baseUrl . rawurlencode($handle) : '';
}

function portfolioImage($value): string
{
    $value = is_string($value) ? $value : '';
    return strpos($value, 'public/storage/images/') === 0 && strpos($value, '..') === false ? $value : '';
}

$portfolioHome = array_replace([
    'topline' => '',
    'headline' => '',
    'role' => '',
    'intro' => '',
], $portfolioCms['home'] ?? []);
$portfolioAbout = array_replace([
    'biography' => '',
    'profile_image' => '',
], $portfolioCms['about'] ?? []);
$portfolioExperience = $portfolioCms['experience'] ?? [];
$portfolioSkills = $portfolioCms['skills'] ?? [];
$portfolioProjects = $portfolioCms['projects'] ?? [];
$portfolioEducation = $portfolioCms['education'] ?? [];
$portfolioContact = array_replace([
    'message' => '',
    'email' => '',
    'github' => '',
    'linkedin' => '',
], $portfolioCms['contact'] ?? []);
$portfolioEmail = filter_var($portfolioContact['email'], FILTER_VALIDATE_EMAIL) ? $portfolioContact['email'] : '';
$portfolioGithub = portfolioProfileUrl($portfolioContact['github'], 'https://github.com/');
$portfolioLinkedin = portfolioProfileUrl($portfolioContact['linkedin'], 'https://linkedin.com/in/');
$portfolioContactDetails = array_values(array_filter([
    $portfolioEmail,
    $portfolioGithub !== '' ? parse_url($portfolioGithub, PHP_URL_HOST) . parse_url($portfolioGithub, PHP_URL_PATH) : '',
    $portfolioLinkedin !== '' ? parse_url($portfolioLinkedin, PHP_URL_HOST) . parse_url($portfolioLinkedin, PHP_URL_PATH) : '',
]));
$portfolioFeaturedProject = $portfolioProjects[0] ?? [];
$portfolioFeaturedImage = portfolioImage($portfolioFeaturedProject['image'] ?? '');
$portfolioFeaturedTitle = trim((string) ($portfolioFeaturedProject['title'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= portfolioEscape($portfolioHome['headline']) ?> | <?= portfolioEscape($portfolioHome['role']) ?></title>
    <meta name="description" content="Portfolio of a Computer Science student building toward full-stack development.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/css/styles.css?v=<?= filemtime(__DIR__ . '/public/css/styles.css') ?>">
</head>

<body>

    <!-- ============ NAVIGATION ============ -->
    <header class="navbar">
        <div class="container nav-inner">
            <a href="#home" class="logo">GM</a>
            <button class="nav-toggle" id="navToggle" aria-label="Toggle menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            <nav class="nav-links" id="navLinks">
                <a href="#home">Home</a>
                <a href="#about">About</a>
                <a href="#experience">Experience</a>
                <a href="#skills">Skills</a>
                <a href="#projects">Projects</a>
                <a href="#education">Education</a>
                <a href="#contact">Contact</a>
            </nav>
        </div>
    </header>

    <main>

        <!-- ============ HERO ============ -->
        <section id="home" class="hero">
            <!-- Hero background decoration (purely visual) -->
            <div class="hero-bg" aria-hidden="true">
                <span class="bg-shape bg-ring"></span>
                <span class="bg-shape bg-square"></span>
                <span class="bg-sym bg-sym-1">{ }</span>
                <span class="bg-sym bg-sym-2">&lt;/&gt;</span>
                <span class="bg-sym bg-sym-3">SELECT *</span>
                <span class="bg-sym bg-sym-4">=&gt;</span>
            </div>
            <div class="container hero-grid">
                <div class="hero-text">
                    <p class="topline">
                        <?= !empty($portfolioHome['topline']) ? ' ' . portfolioEscape($portfolioHome['topline']) : '' ?>
                    </p>
                    <h1><?= portfolioEscape($portfolioHome['headline']) ?></h1>
                    <p class="hero-role"><?= portfolioEscape($portfolioHome['role']) ?></p>
                    <p class="lead"><?= nl2br(portfolioEscape($portfolioHome['intro'])) ?></p>
                    <div class="btn-row">
                        <a href="#contact" class="btn btn-primary" download>Let's Work Together</a>
                        <a href="assets/resume.pdf" class="btn btn-outline" download>Download Resume</a>
                    </div>
                </div>

                <?php if ($portfolioFeaturedTitle !== '' || $portfolioFeaturedImage !== ''): ?>
                    <div class="hero-visual">
                        <div class="hero-showcase">
                            <a href="#projects" class="showcase-feature">
                                <?php if ($portfolioFeaturedImage !== ''): ?><img
                                        src="<?= portfolioEscape($portfolioFeaturedImage) ?>"
                                        alt="Preview of <?= portfolioEscape($portfolioFeaturedTitle) ?>"><?php endif; ?>
                                <span class="showcase-tint" aria-hidden="true"></span>
                                <span class="showcase-caption">
                                    <?php if (!empty($portfolioFeaturedProject['highlight'])): ?><span
                                            class="showcase-type"><?= portfolioEscape($portfolioFeaturedProject['highlight']) ?></span><?php endif; ?>
                                    <?php if ($portfolioFeaturedTitle !== ''): ?><strong><?= portfolioEscape($portfolioFeaturedTitle) ?></strong><?php endif; ?>
                                </span>
                            </a>
                            <div class="showcase-footer">
                                <div class="showcase-thumbnails" aria-hidden="true">
                                    <?php foreach (array_slice($portfolioProjects, 1, 2) as $portfolioProject):
                                        $portfolioThumbnail = portfolioImage($portfolioProject['image'] ?? '');
                                        if ($portfolioThumbnail === '') {
                                            continue;
                                        } ?>
                                        <img src="<?= portfolioEscape($portfolioThumbnail) ?>" alt="">
                                    <?php endforeach; ?>
                                </div>
                                <a href="#projects" class="btn btn-outline btn-sm">View My Projects <span
                                        aria-hidden="true">&rarr;</span></a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- ============ ABOUT ============ -->
        <section id="about" class="section reveal">
            <div class="container about-grid">
                <div class="photo-frame">
                    <!-- Replace with your own photo: public/storage/images/profile-image.jpg -->
                    <?php $portfolioProfileImage = portfolioImage($portfolioAbout['profile_image'] ?? ''); ?>
                    <?php if ($portfolioProfileImage !== ''): ?><img
                            src="<?= portfolioEscape($portfolioProfileImage) ?>"
                            alt="Photo of <?= portfolioEscape($portfolioHome['topline'] ?: $portfolioHome['headline']) ?>"
                            onerror="this.style.display='none'"> <?php endif; ?>
                </div>
                <div>
                    <div class="section-accent-header section-accent-header--compact">
                        <span class="section-accent-bar" aria-hidden="true"></span>
                        <h2 class="section-heading">About <span class="heading-gradient">Me</span></h2>
                    </div>
                    <?php foreach (preg_split('/\R\s*\R/', trim((string) $portfolioAbout['biography'])) as $portfolioParagraph): ?>
                        <?php if ($portfolioParagraph !== ''): ?>
                            <p><?= nl2br(portfolioEscape($portfolioParagraph)) ?></p><?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ============ EXPERIENCE ============ -->
        <section id="experience" class="section chapter-band-elevated">
            <div class="container">
                <div class="section-accent-header">
                    <span class="section-accent-bar" aria-hidden="true"></span>
                    <h2 class="section-heading">Experience &amp; <span class="heading-gradient">Journey</span></h2>
                    <p class="section-accent-subtitle">Hands-on internship &amp; full-stack academic practice</p>
                </div>

                <div class="experience-ledger-list">
                    <?php
                    $knownTechKeywords = ['Laravel', 'PHP', 'MySQL', 'SQL', 'JavaScript', 'TypeScript', 'React', 'Tailwind CSS', 'HTML', 'CSS', 'REST API', 'CRUD', 'Auth', 'Git', 'GitHub', 'Bootstrap'];
                    foreach ($portfolioExperience as $expIndex => $portfolioJob):
                        if (!is_array($portfolioJob)) {
                            continue;
                        }
                        $jobTitle = (string) ($portfolioJob['title'] ?? '');
                        $jobBadge = !empty($portfolioJob['type'])
                            ? (string) $portfolioJob['type']
                            : (stripos($jobTitle, 'intern') !== false ? 'Internship' : 'Academic');
                        $isInternship = stripos($jobBadge, 'intern') !== false;
                        $rawTasks = (string) ($portfolioJob['tasks'] ?? '');
                        $taskLines = array_values(array_filter(array_map('trim', preg_split('/\R/', $rawTasks))));

                        $rawTech = (string) ($portfolioJob['technologies'] ?? ($portfolioJob['tech'] ?? ($portfolioJob['skills'] ?? '')));
                        $jobTechPills = array_values(array_filter(array_map('trim', explode(',', $rawTech))));
                        if (empty($jobTechPills)) {
                            $haystack = $jobTitle . ' ' . $rawTasks;
                            foreach ($knownTechKeywords as $kw) {
                                if (stripos($haystack, $kw) !== false) {
                                    $jobTechPills[] = $kw;
                                }
                            }
                            if (empty($jobTechPills)) {
                                $jobTechPills = $isInternship
                                    ? ['PHP', 'Laravel', 'MySQL', 'CRUD', 'Auth']
                                    : ['HTML', 'CSS', 'JavaScript', 'PHP', 'MySQL'];
                            }
                        }
                        ?>
                        <article class="experience-ledger-row">
                            <div class="exp-ledger-side">
                                <div class="exp-ledger-top">
                                    <span class="exp-year year-hollow-pink"><?= portfolioEscape($portfolioJob['year'] ?? '') ?></span>
                                    <span class="exp-role-pill <?= $isInternship ? 'exp-role-pill--pink' : 'exp-role-pill--indigo' ?>"><?= portfolioEscape($jobBadge) ?></span>
                                </div>
                                <h3><?= portfolioEscape($jobTitle) ?></h3>
                                <p class="exp-ledger-org"><?= portfolioEscape($portfolioJob['organization'] ?? '') ?></p>
                            </div>
                            <div class="exp-ledger-body">
                                <ul class="exp-ledger-tasks">
                                    <?php foreach ($taskLines as $portfolioTask): ?>
                                        <li class="exp-ledger-task">
                                            <span class="exp-ledger-check" aria-hidden="true">&#10003;</span>
                                            <span><?= portfolioEscape($portfolioTask) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if (!empty($jobTechPills)): ?>
                                    <ul class="exp-ledger-tech">
                                        <?php foreach ($jobTechPills as $techPill): ?>
                                            <li><?= portfolioEscape($techPill) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ============ SKILLS ============ -->
        <section id="skills" class="section chapter-band-deep">
            <div class="container">

                <?php
                $portfolioSkillGroups = [];
                foreach ($portfolioSkills as $portfolioSkillItem) {
                    if (!is_array($portfolioSkillItem)) {
                        continue;
                    }
                    if (isset($portfolioSkillItem['skills']) && is_array($portfolioSkillItem['skills'])) {
                        $catName = trim((string) ($portfolioSkillItem['category'] ?? 'Other')) ?: 'Other';
                        $catDesc = trim((string) ($portfolioSkillItem['description'] ?? ''));
                        $skills = [];
                        foreach ($portfolioSkillItem['skills'] as $s) {
                            if (!is_array($s))
                                continue;
                            $sTitle = trim((string) ($s['title'] ?? ''));
                            if ($sTitle === '')
                                continue;
                            $skills[] = [
                                'title' => $sTitle,
                                'description' => trim((string) ($s['description'] ?? '')),
                                'image' => trim((string) ($s['image'] ?? '')),
                            ];
                        }
                        if (!empty($skills) || $catName !== '') {
                            $portfolioSkillGroups[] = [
                                'name' => $catName,
                                'description' => $catDesc,
                                'skills' => $skills,
                            ];
                        }
                    } else {
                        $catName = trim((string) ($portfolioSkillItem['category'] ?? 'Other')) ?: 'Other';
                        $catDesc = trim((string) ($portfolioSkillItem['description'] ?? ''));
                        $rawTitle = trim((string) ($portfolioSkillItem['title'] ?? ''));
                        $individualTitles = array_filter(array_map('trim', explode(',', $rawTitle)));
                        if (empty($individualTitles) && $rawTitle !== '') {
                            $individualTitles = [$rawTitle];
                        }
                        $skills = [];
                        foreach ($individualTitles as $title) {
                            $skills[] = [
                                'title' => $title,
                                'description' => '',
                                'image' => trim((string) ($portfolioSkillItem['image'] ?? '')),
                            ];
                        }
                        if (!empty($skills) || $catName !== '') {
                            $portfolioSkillGroups[] = [
                                'name' => $catName,
                                'description' => $catDesc,
                                'skills' => $skills,
                            ];
                        }
                    }
                }

                $portfolioCategoryInfo = [
                    'Frontend' => ['icon' => '</>', 'description' => 'UI, styling & interactivity'],
                    'Backend' => ['icon' => '{ }', 'description' => 'Logic, APIs & authentication'],
                    'Database' => ['icon' => 'DB', 'description' => 'Storing & querying data'],
                    'Tools' => ['icon' => '⚙', 'description' => 'How I build, test & ship'],
                ];
                ?>

                <div class="skills-header-row">
                    <div class="section-accent-header">
                        <span class="section-accent-bar" aria-hidden="true"></span>
                        <h2 class="section-heading">Skills &amp; <span class="heading-gradient">Technologies</span></h2>
                        <p class="section-accent-subtitle">Core languages, frameworks, and tools I use to build and ship</p>
                    </div>
                    <div class="skill-filter-bar" role="tablist" aria-label="Filter skills by category">
                        <button type="button" class="skill-filter-btn active" data-filter="all" role="tab"
                            aria-selected="true">All Stacks</button>
                        <?php foreach ($portfolioSkillGroups as $portfolioGroup):
                            $catKey = strtolower($portfolioGroup['name']);
                            ?>
                            <button type="button" class="skill-filter-btn" data-filter="<?= portfolioEscape($catKey) ?>"
                                role="tab" aria-selected="false"><?= portfolioEscape($portfolioGroup['name']) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="skills-editorial-list" id="skillsList">
                    <?php foreach ($portfolioSkillGroups as $index => $portfolioGroup):
                        $categoryName = $portfolioGroup['name'];
                        $catKey = strtolower($categoryName);
                        $defaultDesc = $portfolioCategoryInfo[$categoryName]['description'] ?? 'Skills and tools';
                        $categoryDescription = $portfolioGroup['description'] !== '' ? $portfolioGroup['description'] : $defaultDesc;
                        $categoryIcon = $portfolioCategoryInfo[$categoryName]['icon'] ?? strtoupper(substr($categoryName, 0, 2));
                        $toolCount = count($portfolioGroup['skills']);
                        $isAltAccent = ($index % 2 === 1);
                        ?>
                        <div class="skill-editorial-row<?= $index === 0 ? ' is-first-visible' : '' ?>"
                            data-skill-category="<?= portfolioEscape($catKey) ?>">
                            <div class="skill-row-meta">
                                <span class="skill-row-icon <?= $isAltAccent ? 'skill-row-icon--indigo' : 'skill-row-icon--pink' ?>"
                                    aria-hidden="true"><?= portfolioEscape($categoryIcon) ?></span>
                                <div class="skill-row-headings">
                                    <div class="skill-row-title-line">
                                        <h3><?= portfolioEscape($categoryName) ?></h3>
                                        <span class="skill-row-count"><?= $toolCount ?>
                                            <?= $toolCount === 1 ? 'tool' : 'tools' ?></span>
                                    </div>
                                    <?php if ($categoryDescription !== ''): ?>
                                        <p class="skill-row-desc"><?= portfolioEscape($categoryDescription) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="skill-row-pills">
                                <ul class="skill-pills-wrap">
                                    <?php foreach ($portfolioGroup['skills'] as $portfolioSkill):
                                        $portfolioSkillTitle = (string) ($portfolioSkill['title'] ?? '');
                                        $portfolioSkillDesc = (string) ($portfolioSkill['description'] ?? '');
                                        ?>
                                        <li class="skill-pill"<?= $portfolioSkillDesc !== '' ? ' title="' . portfolioEscape($portfolioSkillDesc) . '"' : '' ?>>
                                            <span class="skill-pill-dot <?= $isAltAccent ? 'skill-pill-dot--indigo' : 'skill-pill-dot--pink' ?>"
                                                aria-hidden="true"></span>
                                            <span><?= portfolioEscape($portfolioSkillTitle) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ============ PROJECTS ============ -->
        <section id="projects" class="section chapter-band-elevated">
            <div class="container">
                <div class="section-accent-header">
                    <span class="section-accent-bar" aria-hidden="true"></span>
                    <h2 class="section-heading">My <span class="heading-gradient">Projects</span></h2>
                    <p class="section-accent-subtitle">Full-stack systems &amp; database-driven applications</p>
                </div>

                <?php
                $featuredProj = $portfolioProjects[0] ?? [];
                $featuredTitle = trim((string) ($featuredProj['title'] ?? '')) ?: 'LMS Management System';
                $featuredDesc = trim((string) ($featuredProj['description'] ?? '')) ?: 'A full-stack learning management platform with role-based access, course modules, assessments, and progress tracking.';
                $featuredHighlight = trim((string) ($featuredProj['highlight'] ?? '')) ?: 'Featured Full-Stack System';
                $featuredTags = array_filter(array_map('trim', explode(',', (string) ($featuredProj['technologies'] ?? 'Laravel, PHP, MySQL, JavaScript, Tailwind CSS'))));
                $featuredDemoUrl = portfolioSafeUrl($featuredProj['demo_url'] ?? '');
                $featuredGithubUrl = portfolioSafeUrl($featuredProj['github_url'] ?? '');
                $secondaryProjects = array_slice($portfolioProjects, 1);
                ?>

                <article class="featured-project-card">
                    <div class="featured-project-grid">
                        <div class="featured-mockup-pane">
                            <div class="browser-mockup">
                                <div class="browser-topbar">
                                    <div class="browser-dots" aria-hidden="true">
                                        <span class="dot-red"></span>
                                        <span class="dot-amber"></span>
                                        <span class="dot-green"></span>
                                    </div>
                                    <span class="browser-url">lms-portal.local/dashboard</span>
                                    <span class="browser-badge">Laravel + MySQL</span>
                                </div>
                                <div class="browser-body">
                                    <div class="mockup-metrics">
                                        <div class="mockup-metric">
                                            <strong>1,240</strong>
                                            <span>Active Users</span>
                                        </div>
                                        <div class="mockup-metric">
                                            <strong>86</strong>
                                            <span>Assessments</span>
                                        </div>
                                        <div class="mockup-metric">
                                            <strong>312</strong>
                                            <span>Materials</span>
                                        </div>
                                    </div>
                                    <div class="mockup-bars">
                                        <div class="mockup-bar-row">
                                            <div class="mockup-bar-label">
                                                <span>Web Engineering &amp; APIs</span>
                                                <span>88%</span>
                                            </div>
                                            <div class="mockup-bar-track">
                                                <div class="mockup-bar-fill" style="width: 88%"></div>
                                            </div>
                                        </div>
                                        <div class="mockup-bar-row">
                                            <div class="mockup-bar-label">
                                                <span>Relational Database Systems</span>
                                                <span>74%</span>
                                            </div>
                                            <div class="mockup-bar-track">
                                                <div class="mockup-bar-fill" style="width: 74%"></div>
                                            </div>
                                        </div>
                                        <div class="mockup-bar-row">
                                            <div class="mockup-bar-label">
                                                <span>Authentication &amp; Role Guards</span>
                                                <span>95%</span>
                                            </div>
                                            <div class="mockup-bar-track">
                                                <div class="mockup-bar-fill" style="width: 95%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="featured-info-pane">
                            <span class="featured-badge"><?= portfolioEscape($featuredHighlight) ?></span>
                            <h3><?= portfolioEscape($featuredTitle) ?></h3>
                            <p><?= nl2br(portfolioEscape($featuredDesc)) ?></p>
                            <?php if ($featuredTags !== []): ?>
                                <ul class="mono-tags">
                                    <?php foreach ($featuredTags as $tag): ?>
                                        <li><?= portfolioEscape($tag) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <div class="btn-row">
                                <?php if ($featuredDemoUrl !== ''): ?>
                                    <a href="<?= portfolioEscape($featuredDemoUrl) ?>" class="btn btn-primary btn-sm"
                                        target="_blank" rel="noopener noreferrer">View Live Demo</a>
                                <?php else: ?>
                                    <a href="#projects" class="btn btn-primary btn-sm">View Live Demo</a>
                                <?php endif; ?>
                                <?php if ($featuredGithubUrl !== ''): ?>
                                    <a href="<?= portfolioEscape($featuredGithubUrl) ?>"
                                        class="btn btn-outline btn-sm pink-outline-btn" target="_blank"
                                        rel="noopener noreferrer">Source Code</a>
                                <?php else: ?>
                                    <a href="<?= portfolioEscape($portfolioGithub ?: '#projects') ?>"
                                        class="btn btn-outline btn-sm pink-outline-btn" <?= $portfolioGithub !== '' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>Source Code</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </article>

                <?php if (!empty($secondaryProjects)): ?>
                    <div class="secondary-projects-grid">
                        <?php foreach ($secondaryProjects as $secIdx => $portfolioProject):
                            if (!is_array($portfolioProject)) {
                                continue;
                            }
                            $numPrefix = str_pad((string) ($secIdx + 2), 2, '0', STR_PAD_LEFT);
                            $defaultSubLabel = $secIdx === 0 ? 'Web System' : 'Productivity App';
                            $highlightLabel = trim((string) ($portfolioProject['highlight'] ?? '')) ?: $defaultSubLabel;
                            $portfolioGithubUrl = portfolioSafeUrl($portfolioProject['github_url'] ?? '');
                            $portfolioDemoUrl = portfolioSafeUrl($portfolioProject['demo_url'] ?? '');
                            $portfolioTags = array_filter(array_map('trim', explode(',', (string) ($portfolioProject['technologies'] ?? ''))));
                            ?>
                            <article class="portfolio-card secondary-project-card">
                                <span class="project-num-tag"><?= $numPrefix ?> //
                                    <?= portfolioEscape($highlightLabel) ?></span>
                                <h3><?= portfolioEscape($portfolioProject['title'] ?? '') ?></h3>
                                <p><?= nl2br(portfolioEscape($portfolioProject['description'] ?? '')) ?></p>
                                <?php if ($portfolioTags !== []): ?>
                                    <ul class="mono-tags">
                                        <?php foreach ($portfolioTags as $portfolioTag): ?>
                                            <li><?= portfolioEscape($portfolioTag) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <div class="secondary-project-links">
                                    <?php if ($portfolioDemoUrl !== ''): ?>
                                        <a href="<?= portfolioEscape($portfolioDemoUrl) ?>" class="proj-link-primary"
                                            target="_blank" rel="noopener noreferrer">Inspect Architecture &rarr;</a>
                                    <?php else: ?>
                                        <a href="#contact" class="proj-link-primary">Inspect Architecture &rarr;</a>
                                    <?php endif; ?>
                                    <?php if ($portfolioGithubUrl !== ''): ?>
                                        <a href="<?= portfolioEscape($portfolioGithubUrl) ?>" class="proj-link-muted"
                                            target="_blank" rel="noopener noreferrer">GitHub &#8599;</a>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- ============ EDUCATION ============ -->
        <section id="education" class="section chapter-band-deep">
            <div class="container">
                <div class="edu-header-row">
                    <div class="section-accent-header">
                        <span class="section-accent-bar" aria-hidden="true"></span>
                        <h2 class="section-heading">Academic <span class="heading-gradient">Education</span></h2>
                        <p class="section-accent-subtitle">Formal computer science training &amp; foundational coursework</p>
                    </div>
                    <div class="edu-stepper-controls" aria-label="Education timeline navigation">
                        <button type="button" class="edu-stepper-btn" id="eduPrevBtn" aria-label="Scroll education left">&#8592;</button>
                        <button type="button" class="edu-stepper-btn" id="eduNextBtn" aria-label="Scroll education right">&#8594;</button>
                    </div>
                </div>

                <?php $eduCount = is_array($portfolioEducation) ? count($portfolioEducation) : 0; ?>
                <div class="edu-track-wrapper">
                    <span class="edu-track-line" aria-hidden="true"></span>
                    <div class="edu-track <?= $eduCount > 4 ? 'edu-track--scroll' : 'edu-track--grid' ?>" id="education-track">
                        <?php foreach ($portfolioEducation as $eduIdx => $portfolioStudy):
                            if (!is_array($portfolioStudy)) {
                                continue;
                            }
                            $degreeText = (string) ($portfolioStudy['degree'] ?? '');
                            if (stripos($degreeText, 'bachelor') !== false || stripos($degreeText, 'bs') !== false || $eduIdx === 0) {
                                $trackBadge = 'Undergraduate Degree';
                            } elseif (stripos($degreeText, 'junior') !== false) {
                                $trackBadge = 'Junior High School';
                            } elseif (stripos($degreeText, 'senior') !== false || stripos($degreeText, 'high school') !== false) {
                                $trackBadge = 'Senior High School';
                            } else {
                                $trackBadge = 'Academic Milestone';
                            }
                            $portfolioFocus = array_filter(array_map('trim', explode(',', (string) ($portfolioStudy['focus'] ?? ''))));
                            ?>
                            <article class="education-milestone">
                                <div class="edu-milestone-head">
                                    <span class="edu-milestone-node <?= $eduIdx === 0 ? 'edu-milestone-node--active' : '' ?>" aria-hidden="true"></span>
                                    <span class="edu-milestone-date <?= $eduIdx === 0 ? 'edu-milestone-date--pink' : 'edu-milestone-date--indigo' ?>"><?= portfolioEscape($portfolioStudy['years'] ?? '') ?></span>
                                </div>
                                <div class="edu-milestone-card">
                                    <div>
                                        <span class="edu-track-pill"><?= portfolioEscape($trackBadge) ?></span>
                                        <h3><?= portfolioEscape($degreeText) ?></h3>
                                        <p class="edu-institution"><?= portfolioEscape($portfolioStudy['institution'] ?? '') ?></p>
                                        <?php if (!empty($portfolioStudy['description'])): ?>
                                            <p class="edu-desc"><?= nl2br(portfolioEscape($portfolioStudy['description'])) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($portfolioFocus !== []): ?>
                                        <div class="edu-coursework">
                                            <ul class="mono-tags">
                                                <?php foreach ($portfolioFocus as $portfolioTopic): ?>
                                                    <li><?= portfolioEscape($portfolioTopic) ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ CONTACT ============ -->
        <section id="contact" class="section chapter-band-elevated">
            <div class="container">
                <div class="contact-cta-card">
                    <span class="corner-bracket corner-bracket--tl" aria-hidden="true"></span>
                    <span class="corner-bracket corner-bracket--tr" aria-hidden="true"></span>
                    <span class="corner-bracket corner-bracket--bl" aria-hidden="true"></span>
                    <span class="corner-bracket corner-bracket--br" aria-hidden="true"></span>

                    <div class="contact-header-block">
                        <h2 class="section-heading contact-cta-title">Let's Build  <span class="heading-gradient">Something.</span></h2>
                        <p class="contact-subtitle"><?= !empty($portfolioContact['message']) ? nl2br(portfolioEscape($portfolioContact['message'])) : 'Have a project, internship, or collaboration in mind? Send a direct message or connect via my socials.' ?></p>
                    </div>

                    <div class="contact-asymmetric-grid">
                        <div class="contact-form-col">
                            <form class="contact-form" id="contactForm" action="https://api.web3forms.com/submit" method="POST">
                                <input type="hidden" name="access_key" value="YOUR_WEB3FORMS_ACCESS_KEY">
                                <input type="checkbox" name="botcheck" class="hidden" style="display: none;">

                                <div class="contact-form-row">
                                    <input type="text" name="name" class="contact-input" placeholder="Your Name" required aria-label="Your Name">
                                    <input type="email" name="email" class="contact-input" placeholder="Your Email" required aria-label="Your Email">
                                </div>
                                <textarea name="message" rows="4" class="contact-input contact-textarea" placeholder="Your Message" required aria-label="Your Message"></textarea>

                                <div class="contact-submit-row">
                                    <button type="submit" class="btn btn-primary brand-gradient-bg contact-submit-btn" id="contactSubmitBtn">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <line x1="22" y1="2" x2="11" y2="13"></line>
                                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                                        </svg>
                                        <span>Send Message</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div class="contact-socials-col">
                            <span class="contact-socials-label">Connect &amp; Socials</span>
                            <div class="contact-socials-stack">
                                <?php $displayEmail = $portfolioEmail !== '' ? $portfolioEmail : 'graziellamssaavedra06@gmail.com'; ?>
                                <button type="button" class="social-link-card" id="copy-email-btn"
                                    data-email="<?= portfolioEscape($displayEmail) ?>"
                                    aria-label="Copy email address">
                                    <div class="social-card-left">
                                        <span class="social-icon-badge" aria-hidden="true">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                                            </svg>
                                        </span>
                                        <div class="social-card-text">
                                            <span class="social-card-title">Email</span>
                                            <span class="social-card-handle"><?= portfolioEscape($displayEmail) ?></span>
                                        </div>
                                    </div>
                                    <span class="social-copy-badge">Copy</span>
                                </button>

                                <?php
                                $githubHref = $portfolioGithub !== '' ? $portfolioGithub : 'https://github.com/GraziellaMS21';
                                $githubHandle = $portfolioGithub !== ''
                                    ? parse_url($portfolioGithub, PHP_URL_HOST) . parse_url($portfolioGithub, PHP_URL_PATH)
                                    : 'github.com/GraziellaMS21';
                                ?>
                                <a href="<?= portfolioEscape($githubHref) ?>" class="social-link-card" target="_blank" rel="noopener noreferrer">
                                    <div class="social-card-left">
                                        <span class="social-icon-badge" aria-hidden="true">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0 1 12 6.844a9.59 9.59 0 0 1 2.504.337c1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.02 10.02 0 0 0 22 12.017C22 6.484 17.522 2 12 2Z"/>
                                            </svg>
                                        </span>
                                        <div class="social-card-text">
                                            <span class="social-card-title">GitHub</span>
                                            <span class="social-card-handle"><?= portfolioEscape($githubHandle) ?></span>
                                        </div>
                                    </div>
                                    <span class="social-ext-arrow" aria-hidden="true">&#8599;</span>
                                </a>

                                <?php if ($portfolioLinkedin !== ''): ?>
                                    <a href="<?= portfolioEscape($portfolioLinkedin) ?>" class="social-link-card" target="_blank" rel="noopener noreferrer">
                                        <div class="social-card-left">
                                            <span class="social-icon-badge" aria-hidden="true">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                                                    <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77Z"/>
                                                </svg>
                                            </span>
                                            <div class="social-card-text">
                                                <span class="social-card-title">LinkedIn</span>
                                                <span class="social-card-handle"><?= portfolioEscape($portfolioHome['topline'] ?: 'Graziella Marife Saavedra') ?></span>
                                            </div>
                                        </div>
                                        <span class="social-ext-arrow" aria-hidden="true">&#8599;</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- ============ FOOTER ============ -->
    <footer class="footer">
        <div class="container footer-inner">
            <p>© <?= date('Y') ?> <?= portfolioEscape($portfolioHome['topline'] ?: $portfolioHome['headline']) ?>. Built
                with HTML, CSS &amp; JavaScript.</p>
            <p class="footer-links">
                <?php if ($portfolioGithub !== ''): ?><a href="<?= portfolioEscape($portfolioGithub) ?>" target="_blank"
                        rel="noopener noreferrer">GitHub</a><?php endif; ?>
                <?php if ($portfolioLinkedin !== ''): ?><a href="<?= portfolioEscape($portfolioLinkedin) ?>"
                        target="_blank" rel="noopener noreferrer">LinkedIn</a><?php endif; ?>
                <?php if ($portfolioEmail !== ''): ?><a
                        href="mailto:<?= portfolioEscape($portfolioEmail) ?>">Email</a><?php endif; ?>
            </p>
        </div>
    </footer>

    <div class="copy-toast" id="toast-banner" role="status" aria-live="polite" hidden>
        <span class="copy-toast-dot" aria-hidden="true"></span>
        <span id="toast-message">Email copied to clipboard!</span>
    </div>

    <script>
        (() => {
            const sectionOrder = <?= json_encode($portfolioSectionOrder, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            const main = document.querySelector('main');
            const navigation = document.getElementById('navLinks');
            sectionOrder.forEach((sectionId) => {
                const section = document.getElementById(sectionId);
                const link = navigation && navigation.querySelector(`a[href="#${sectionId}"]`);
                if (section && section.parentElement === main) main.appendChild(section);
                if (link) navigation.appendChild(link);
            });
        })();
    </script>
    <script src="public/js/script.js?v=<?= filemtime(__DIR__ . '/public/js/script.js') ?>"></script>
</body>

</html>