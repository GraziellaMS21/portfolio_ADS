<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GM | Aspiring Full-Stack Developer</title>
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
                    <p class="hello">Hello, I'm</p>
                    <h1>GRAZIELLA MARIFE SAAVEDRA</h1>
                    <p class="hero-role">Aspiring Full-Stack Developer</p>
                    <p class="lead">I create web applications by combining thoughtful frontend experiences with
                        functional backend systems and databases.</p>
                    <div class="btn-row">
                        <a href="#contact" class="btn btn-primary" download>Let's Work Together</a>
                        <a href="assets/resume.pdf" class="btn btn-outline" download>Download Resume</a>
                    </div>
                </div>

                <div class="hero-visual">
                    <div class="hero-showcase">
                        <a href="#projects" class="showcase-feature">
                            <img src="public/storage/images/projects/project-1.jpg"
                                alt="Preview of the LMS Management System project">
                            <span class="showcase-tint" aria-hidden="true"></span>
                            <span class="showcase-caption">
                                <span class="showcase-type">Learning management system</span>
                                <strong>LMS Management System</strong>
                            </span>
                        </a>
                        <div class="showcase-footer">
                            <div class="showcase-thumbnails" aria-hidden="true">
                                <img src="public/storage/images/projects/project-2.jpg" alt="">
                                <img src="public/storage/images/projects/project-3.jpg" alt="">
                            </div>
                            <a href="#projects" class="btn btn-outline btn-sm">View My Projects <span
                                    aria-hidden="true">&rarr;</span></a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ ABOUT ============ -->
        <section id="about" class="section reveal">
            <div class="container about-grid">
                <div class="photo-frame">
                    <!-- Replace with your own photo: public/storage/images/profile-image.jpg -->
                    <img src="public/storage/images/profile-image.jpg" alt="Photo of [YOUR NAME]"
                        onerror="this.style.display='none'">
                    <span class="photo-placeholder">Add your
                        photo<br><small>public/storage/images/profile-image.jpg</small></span>
                </div>
                <div>
                    <h2 class="section-title">About Me</h2>
                    <p>I'm a Computer Science student who enjoys turning ideas into working web applications. I started
                        with frontend development and I'm now learning how the backend and databases fit behind every
                        screen.</p>
                    <p>I'm interested in both sides of the stack, and I like building practical software that solves
                        real problems. Right now I'm focused on growing into a full-stack developer, one project at a
                        time.</p>
                </div>
            </div>
        </section>

        <!-- ============ EXPERIENCE ============ -->
        <!-- To add another job, copy one <article class="exp-item"> block -->
        <section id="experience" class="section reveal">
            <div class="container">
                <h2 class="section-title">Experience</h2>
                <article class="exp-item">
                    <div class="exp-side">
                        <span class="exp-year">2026</span>
                        <h3>ICT / Web Development Intern</h3>
                        <p class="muted">[ORGANIZATION]</p>
                    </div>
                    <ul class="exp-tasks">
                        <li>Developed web-based systems</li>
                        <li>Worked with PHP, Laravel, and MySQL</li>
                        <li>Implemented CRUD functionality</li>
                        <li>Worked with authentication</li>
                        <li>Tested and debugged application features</li>
                    </ul>
                </article>
            </div>
        </section>

        <!-- ============ SKILLS ============ -->
        <!-- Logos live in public/storage/images/tech/. To add a skill, copy one <li class="tech"> line -->
        <section id="skills" class="section reveal">
            <div class="container">
                <h2 class="section-title">Skills</h2>
                <div class="skills-grid">
                    <div class="card skill featured">
                        <div class="skill-head">
                            <span class="icon">&lt;/&gt;</span>
                            <div>
                                <h3>Frontend</h3>
                                <p>Interfaces people see and use</p>
                            </div>
                        </div>
                        <ul class="tech-grid">
                            <li class="tech"><span class="tech-logo"><img src="public/storage/images/tech/html5.svg"
                                        alt="" loading="lazy"></span>HTML</li>
                            <li class="tech"><span class="tech-logo"><img src="public/storage/images/tech/css3.svg"
                                        alt="" loading="lazy"></span>CSS</li>
                            <li class="tech"><span class="tech-logo"><img
                                        src="public/storage/images/tech/javascript.svg" alt=""
                                        loading="lazy"></span>JavaScript</li>
                            <li class="tech"><span class="tech-logo"><img
                                        src="public/storage/images/tech/typescript.svg" alt=""
                                        loading="lazy"></span>TypeScript</li>
                            <li class="tech"><span class="tech-logo"><img src="public/storage/images/tech/react.svg"
                                        alt="" loading="lazy"></span>React</li>
                            <li class="tech"><span class="tech-logo"><img
                                        src="public/storage/images/tech/tailwindcss.svg" alt=""
                                        loading="lazy"></span>Tailwind CSS</li>
                        </ul>
                    </div>

                    <div class="card skill">
                        <div class="skill-head">
                            <span class="icon">{ }</span>
                            <div>
                                <h3>Backend</h3>
                                <p>Logic, APIs and authentication</p>
                            </div>
                        </div>
                        <ul class="tech-grid">
                            <li class="tech"><span class="tech-logo"><img src="public/storage/images/tech/php.svg"
                                        alt="" loading="lazy"></span>PHP</li>
                            <li class="tech"><span class="tech-logo"><img src="public/storage/images/tech/laravel.svg"
                                        alt="" loading="lazy"></span>Laravel</li>
                            <li class="tech"><span class="tech-logo text">API</span>REST API</li>
                            <li class="tech"><span class="tech-logo text">Auth</span>Authentication</li>
                            <li class="tech"><span class="tech-logo text">CRUD</span>CRUD</li>
                        </ul>
                    </div>

                    <div class="card skill">
                        <div class="skill-head">
                            <span class="icon">DB</span>
                            <div>
                                <h3>Database</h3>
                                <p>Storing and querying data</p>
                            </div>
                        </div>
                        <ul class="tech-grid">
                            <li class="tech"><span class="tech-logo"><img src="public/storage/images/tech/mysql.svg"
                                        alt="" loading="lazy"></span>MySQL</li>
                            <li class="tech"><span class="tech-logo text">SQL</span>SQL</li>
                            <li class="tech"><span class="tech-logo text">ERD</span>Database Design</li>
                        </ul>
                    </div>

                    <div class="card skill">
                        <div class="skill-head">
                            <span class="icon">&#9881;</span>
                            <div>
                                <h3>Tools</h3>
                                <p>How I build, test and ship</p>
                            </div>
                        </div>
                        <ul class="tech-grid">
                            <li class="tech"><span class="tech-logo"><img src="public/storage/images/tech/git.svg"
                                        alt="" loading="lazy"></span>Git</li>
                            <li class="tech"><span class="tech-logo"><img src="public/storage/images/tech/github.svg"
                                        alt="" loading="lazy"></span>GitHub</li>
                            <li class="tech"><span class="tech-logo"><img src="public/storage/images/tech/vscode.svg"
                                        alt="" loading="lazy"></span>VS Code</li>
                            <li class="tech"><span class="tech-logo"><img src="public/storage/images/tech/postman.svg"
                                        alt="" loading="lazy"></span>Postman</li>
                            <li class="tech"><span class="tech-logo text">XA</span>XAMPP</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ PROJECTS ============ -->
        <!-- To add a project, copy one <article class="project"> block -->
        <section id="projects" class="section reveal">
            <div class="container">
                <h2 class="section-title">My Projects</h2>
                <div class="projects-grid">

                    <article class="project card">
                        <div class="project-img">
                            <img src="public/storage/images/projects/project-1.jpg"
                                alt="LMS Management System screenshot" onerror="this.style.display='none'">
                            <div class="project-overlay">Users · Assessments · Learning materials</div>
                        </div>
                        <div class="project-body">
                            <h3>LMS Management System</h3>
                            <p>A web-based learning management system designed to manage users, assessments, learning
                                materials, and student activities.</p>
                            <ul class="tags">
                                <li>Laravel</li>
                                <li>PHP</li>
                                <li>MySQL</li>
                                <li>Tailwind</li>
                            </ul>
                            <div class="btn-row">
                                <a href="[YOUR GITHUB]" class="btn btn-outline btn-sm">GitHub</a>
                                <a href="#" class="btn btn-primary btn-sm">Live Demo</a>
                            </div>
                        </div>
                    </article>

                    <article class="project card">
                        <div class="project-img">
                            <img src="public/storage/images/projects/project-2.jpg" alt="Project 2 screenshot"
                                onerror="this.style.display='none'">
                            <div class="project-overlay">[PROJECT HIGHLIGHT]</div>
                        </div>
                        <div class="project-body">
                            <h3>[PROJECT NAME]</h3>
                            <p>[PROJECT DESCRIPTION]</p>
                            <ul class="tags">
                                <li>PHP</li>
                                <li>MySQL</li>
                                <li>JavaScript</li>
                            </ul>
                            <div class="btn-row">
                                <a href="[YOUR GITHUB]" class="btn btn-outline btn-sm">GitHub</a>
                                <a href="#" class="btn btn-primary btn-sm">Live Demo</a>
                            </div>
                        </div>
                    </article>

                    <article class="project card">
                        <div class="project-img">
                            <img src="public/storage/images/projects/project-3.jpg" alt="Project 3 screenshot"
                                onerror="this.style.display='none'">
                            <div class="project-overlay">[PROJECT HIGHLIGHT]</div>
                        </div>
                        <div class="project-body">
                            <h3>[PROJECT NAME]</h3>
                            <p>[PROJECT DESCRIPTION]</p>
                            <ul class="tags">
                                <li>HTML</li>
                                <li>CSS</li>
                                <li>JavaScript</li>
                            </ul>
                            <div class="btn-row">
                                <a href="[YOUR GITHUB]" class="btn btn-outline btn-sm">GitHub</a>
                            </div>
                        </div>
                    </article>

                </div>
            </div>
        </section>

        <!-- ============ EDUCATION ============ -->
        <!-- To add another entry, copy one <article class="edu-item"> block (entries sit side by side) -->
        <section id="education" class="section reveal">
            <div class="container">
                <h2 class="section-title">Education</h2>
                <div class="edu-track">
                    <article class="edu-item">
                        <div class="edu-marker">
                            <span class="edu-dot"></span>
                            <span class="date">[START YEAR] – [EXPECTED GRADUATION YEAR]</span>
                        </div>
                        <div class="card edu-card">
                            <div class="edu-main">
                                <h3>Bachelor of Science in Computer Science</h3>
                                <p class="muted">[UNIVERSITY NAME]</p>
                            </div>
                            <div class="edu-detail">
                                <p>Currently pursuing a Bachelor of Science in Computer Science, with an interest in web
                                    development, software engineering, databases, and full-stack application
                                    development.</p>
                                <ul class="tags">
                                    <li>Web Development</li>
                                    <li>Software Development</li>
                                    <li>Database Systems</li>
                                    <li>Programming</li>
                                    <li>Systems Analysis and Design</li>
                                </ul>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- ============ CONTACT ============ -->
        <section id="contact" class="section reveal">
            <div class="container">
                <div class="cta card">
                    <h2 class="section-title">Let's Build Something.</h2>
                    <p class="lead">I'm open to internships, freelance opportunities, collaborations, and web
                        development projects.</p>
                    <p class="muted">[YOUR EMAIL] · github.com/[YOUR GITHUB] · linkedin.com/in/[YOUR LINKEDIN]</p>
                    <div class="btn-row center">
                        <a href="mailto:[YOUR EMAIL]" class="btn btn-primary">Email Me</a>
                        <a href="https://github.com/[YOUR GITHUB]" class="btn btn-outline">GitHub</a>
                        <a href="https://linkedin.com/in/[YOUR LINKEDIN]" class="btn btn-outline">LinkedIn</a>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- ============ FOOTER ============ -->
    <footer class="footer">
        <div class="container footer-inner">
            <p>© 2026 [YOUR NAME]. Built with HTML, CSS &amp; JavaScript.</p>
            <p class="footer-links">
                <a href="https://github.com/[YOUR GITHUB]">GitHub</a>
                <a href="https://linkedin.com/in/[YOUR LINKEDIN]">LinkedIn</a>
                <a href="mailto:[YOUR EMAIL]">Email</a>
            </p>
        </div>
    </footer>

    <script src="public/js/script.js"></script>
</body>

</html>