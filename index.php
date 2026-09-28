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
    <link rel="stylesheet" href="public/css/styles.css">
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
                    <h2 class="section-title">About Me</h2>
                    <?php foreach (preg_split('/\R\s*\R/', trim((string) $portfolioAbout['biography'])) as $portfolioParagraph): ?>
                        <?php if ($portfolioParagraph !== ''): ?>
                            <p><?= nl2br(portfolioEscape($portfolioParagraph)) ?></p><?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ============ EXPERIENCE ============ -->
        <!-- To add another job, copy one <article class="exp-item"> block -->
        <section id="experience" class="section reveal">
            <div class="container">
                <h2 class="section-title">Experience</h2>
                <?php foreach ($portfolioExperience as $portfolioJob):
                    if (!is_array($portfolioJob)) {
                        continue;
                    } ?>
                    <article class="exp-item">
                        <div class="exp-side">
                            <span class="exp-year"><?= portfolioEscape($portfolioJob['year'] ?? '') ?></span>
                            <h3><?= portfolioEscape($portfolioJob['title'] ?? '') ?></h3>
                            <p class="muted"><?= portfolioEscape($portfolioJob['organization'] ?? '') ?></p>
                        </div>
                        <ul class="exp-tasks">
                            <?php foreach (preg_split('/\R/', (string) ($portfolioJob['tasks'] ?? '')) as $portfolioTask):
                                if (trim($portfolioTask) === '') {
                                    continue;
                                } ?>
                                <li><?= portfolioEscape($portfolioTask) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ============ SKILLS ============ -->
        <!-- Logos live in public/storage/images/tech/. To add a skill, copy one <li class="tech"> line -->
        <section id="skills" class="section reveal">
            <div class="container">
                <h2 class="section-title">Skills</h2>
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
                            if (!is_array($s)) continue;
                            $sTitle = trim((string) ($s['title'] ?? ''));
                            if ($sTitle === '') continue;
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

                $portfolioSkillLogos = [
                    'HTML' => 'html5.svg',
                    'CSS' => 'css3.svg',
                    'JavaScript' => 'javascript.svg',
                    'TypeScript' => 'typescript.svg',
                    'React' => 'react.svg',
                    'Tailwind CSS' => 'tailwindcss.svg',
                    'PHP' => 'php.svg',
                    'Laravel' => 'laravel.svg',
                    'MySQL' => 'mysql.svg',
                    'Git' => 'git.svg',
                    'GitHub' => 'github.svg',
                    'VS Code' => 'vscode.svg',
                    'Postman' => 'postman.svg',
                ];
                $portfolioCategoryInfo = [
                    'Frontend' => ['icon' => '</>', 'description' => 'Interfaces people see and use'],
                    'Backend' => ['icon' => '{ }', 'description' => 'Logic, APIs and authentication'],
                    'Database' => ['icon' => 'DB', 'description' => 'Storing and querying data'],
                    'Tools' => ['icon' => '⚙', 'description' => 'How I build, test and ship'],
                ];
                ?>
                <div class="skills-grid">
                    <?php foreach ($portfolioSkillGroups as $index => $portfolioGroup):
                        $categoryName = $portfolioGroup['name'];
                        $defaultDesc = $portfolioCategoryInfo[$categoryName]['description'] ?? 'Skills and tools';
                        $categoryDescription = $portfolioGroup['description'] !== '' ? $portfolioGroup['description'] : $defaultDesc;
                        $categoryIcon = $portfolioCategoryInfo[$categoryName]['icon'] ?? strtoupper(substr($categoryName, 0, 2));
                        ?>
                        <div class="card skill<?= $index === 0 ? ' featured' : '' ?>">
                            <div class="skill-head">
                                <span class="icon"><?= portfolioEscape($categoryIcon) ?></span>
                                <div>
                                    <h3><?= portfolioEscape($categoryName) ?></h3>
                                    <?php if ($categoryDescription !== ''): ?>
                                        <p><?= portfolioEscape($categoryDescription) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <ul class="tech-grid">
                                <?php foreach ($portfolioGroup['skills'] as $portfolioSkill):
                                    $portfolioSkillTitle = (string) ($portfolioSkill['title'] ?? '');
                                    $portfolioSkillDesc = (string) ($portfolioSkill['description'] ?? '');
                                    $portfolioSkillImage = portfolioImage($portfolioSkill['image'] ?? '');
                                    $portfolioLogo = $portfolioSkillLogos[$portfolioSkillTitle] ?? '';
                                    $portfolioBadge = strtoupper(substr($portfolioSkillTitle, 0, 3));
                                    $stockLogoPath = ($portfolioLogo !== '' && file_exists(__DIR__ . '/public/storage/images/tech/' . $portfolioLogo))
                                        ? 'public/storage/images/tech/' . $portfolioLogo
                                        : '';
                                    $resolvedImage = $portfolioSkillImage !== '' ? $portfolioSkillImage : $stockLogoPath;
                                    ?>
                                    <li class="tech"<?= $portfolioSkillDesc !== '' ? ' title="' . portfolioEscape($portfolioSkillDesc) . '"' : '' ?>>
                                        <?php if ($resolvedImage !== ''): ?>
                                            <span class="tech-logo">
                                                <img src="<?= portfolioEscape($resolvedImage) ?>" alt="<?= portfolioEscape($portfolioSkillTitle) ?>" loading="lazy">
                                            </span>
                                        <?php else: ?>
                                            <span class="tech-logo text"><?= portfolioEscape($portfolioBadge) ?></span>
                                        <?php endif; ?>
                                        <span class="tech-name"><?= portfolioEscape($portfolioSkillTitle) ?></span>
                                        <?php if ($portfolioSkillDesc !== ''): ?>
                                            <span class="tech-desc"><?= portfolioEscape($portfolioSkillDesc) ?></span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ============ PROJECTS ============ -->
        <!-- To add a project, copy one <article class="project"> block -->
        <section id="projects" class="section reveal">
            <div class="container">
                <h2 class="section-title">My Projects</h2>
                <div class="projects-grid">
                    <?php foreach ($portfolioProjects as $portfolioProjectIndex => $portfolioProject):
                        if (!is_array($portfolioProject)) {
                            continue;
                        }
                        $portfolioProjectImage = portfolioImage($portfolioProject['image'] ?? '');
                        $portfolioGithubUrl = portfolioSafeUrl($portfolioProject['github_url'] ?? '');
                        $portfolioDemoUrl = portfolioSafeUrl($portfolioProject['demo_url'] ?? '');
                        $portfolioTags = array_filter(array_map('trim', explode(',', (string) ($portfolioProject['technologies'] ?? ''))));
                        ?>
                        <article class="project card">
                            <div class="project-img">
                                <?php if ($portfolioProjectImage !== ''): ?><img
                                        src="<?= portfolioEscape($portfolioProjectImage) ?>"
                                        alt="<?= portfolioEscape($portfolioProject['title'] ?? 'Project') ?> screenshot"
                                        onerror="this.style.display='none'"> <?php endif; ?>
                                <div class="project-overlay"><?= portfolioEscape($portfolioProject['highlight'] ?? '') ?>
                                </div>
                            </div>
                            <div class="project-body">
                                <h3><?= portfolioEscape($portfolioProject['title'] ?? '') ?></h3>
                                <p><?= nl2br(portfolioEscape($portfolioProject['description'] ?? '')) ?></p>
                                <?php if ($portfolioTags !== []): ?>
                                    <ul class="tags"><?php foreach ($portfolioTags as $portfolioTag): ?>
                                            <li><?= portfolioEscape($portfolioTag) ?></li><?php endforeach; ?>
                                    </ul><?php endif; ?>
                                <?php if ($portfolioGithubUrl !== '' || $portfolioDemoUrl !== ''): ?>
                                    <div class="btn-row">
                                        <?php if ($portfolioGithubUrl !== ''): ?><a
                                                href="<?= portfolioEscape($portfolioGithubUrl) ?>" class="btn btn-outline btn-sm"
                                                target="_blank" rel="noopener noreferrer">GitHub</a><?php endif; ?>
                                        <?php if ($portfolioDemoUrl !== ''): ?><a
                                                href="<?= portfolioEscape($portfolioDemoUrl) ?>" class="btn btn-primary btn-sm"
                                                target="_blank" rel="noopener noreferrer">Live Demo</a><?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ============ EDUCATION ============ -->
        <!-- To add another entry, copy one <article class="edu-item"> block (entries sit side by side) -->
        <section id="education" class="section reveal">
            <div class="container">
                <h2 class="section-title">Education</h2>
                <div class="edu-track">
                    <?php foreach ($portfolioEducation as $portfolioStudy):
                        if (!is_array($portfolioStudy)) {
                            continue;
                        }
                        $portfolioFocus = array_filter(array_map('trim', explode(',', (string) ($portfolioStudy['focus'] ?? ''))));
                        ?>
                        <article class="edu-item">
                            <div class="edu-marker"><span class="edu-dot"></span><span
                                    class="date"><?= portfolioEscape($portfolioStudy['years'] ?? '') ?></span></div>
                            <div class="card edu-card">
                                <div class="edu-main">
                                    <h3><?= portfolioEscape($portfolioStudy['degree'] ?? '') ?></h3>
                                    <p class="muted"><?= portfolioEscape($portfolioStudy['institution'] ?? '') ?></p>
                                </div>
                                <div class="edu-detail">
                                    <p><?= nl2br(portfolioEscape($portfolioStudy['description'] ?? '')) ?></p>
                                    <?php if ($portfolioFocus !== []): ?>
                                        <ul class="tags"><?php foreach ($portfolioFocus as $portfolioTopic): ?>
                                                <li><?= portfolioEscape($portfolioTopic) ?></li><?php endforeach; ?>
                                        </ul><?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ============ CONTACT ============ -->
        <section id="contact" class="section reveal">
            <div class="container">
                <div class="cta card">
                    <h2 class="section-title">Let's Build Something.</h2>
                    <p class="lead"><?= nl2br(portfolioEscape($portfolioContact['message'])) ?></p>
                    <?php if ($portfolioContactDetails !== []): ?>
                        <p class="muted"><?= portfolioEscape(implode(' · ', $portfolioContactDetails)) ?></p><?php endif; ?>
                    <div class="btn-row center">
                        <?php if ($portfolioEmail !== ''): ?><a href="mailto:<?= portfolioEscape($portfolioEmail) ?>"
                                class="btn btn-primary">Email Me</a><?php endif; ?>
                        <?php if ($portfolioGithub !== ''): ?><a href="<?= portfolioEscape($portfolioGithub) ?>"
                                class="btn btn-outline" target="_blank" rel="noopener noreferrer">GitHub</a><?php endif; ?>
                        <?php if ($portfolioLinkedin !== ''): ?><a href="<?= portfolioEscape($portfolioLinkedin) ?>"
                                class="btn btn-outline" target="_blank"
                                rel="noopener noreferrer">LinkedIn</a><?php endif; ?>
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
    <script src="public/js/script.js"></script>
</body>

</html>