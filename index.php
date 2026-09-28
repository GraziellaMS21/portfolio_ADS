<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>[YOUR NAME] | Aspiring Full-Stack Developer</title>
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
            <a href="#home" class="logo">[YOUR NAME]</a>
            <button class="nav-toggle" id="navToggle" aria-label="Toggle menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            <nav class="nav-links" id="navLinks">
                <a href="#home">Home</a>
                <a href="#about">About</a>
                <a href="#education">Education</a>
                <a href="#skills">Skills</a>
                <a href="#projects">Projects</a>
                <a href="#experience">Experience</a>
                <a href="#contact">Contact</a>
            </nav>
        </div>
    </header>

    <main>

        <!-- ============ HERO ============ -->
        <section id="home" class="hero">
            <div class="container hero-grid">
                <div class="hero-text">
                    <p class="hello">Hello, I'm [YOUR NAME].</p>
                    <h1>I build for the web.</h1>
                    <p class="gradient-text hero-role">Aspiring Full-Stack Developer</p>
                    <p class="lead">I create web applications by combining thoughtful frontend experiences with
                        functional backend systems and databases.</p>
                    <div class="btn-row">
                        <a href="#projects" class="btn btn-primary">View My Projects</a>
                        <a href="#contact" class="btn btn-outline">Contact Me</a>
                    </div>
                </div>

                <!-- Artistic hero visual: glowing orb + code card + floating stack badges -->
                <div class="hero-visual" aria-hidden="true">
                    <div class="orb"></div>
                    <div class="ring ring-1"></div>
                    <div class="ring ring-2"></div>
                    <div class="code-card">
                        <div class="dots"><i></i><i></i><i></i></div>
                        <div class="code-icon">&lt;/&gt;</div>
                        <p><span class="c-purple">const</span> stack = [</p>
                        <p>&nbsp;&nbsp;<span class="c-pink">"Frontend"</span>,</p>
                        <p>&nbsp;&nbsp;<span class="c-pink">"Backend"</span>,</p>
                        <p>&nbsp;&nbsp;<span class="c-pink">"Database"</span></p>
                        <p>];</p>
                    </div>
                    <span class="chip chip-1">Frontend</span>
                    <span class="chip chip-2">Backend</span>
                    <span class="chip chip-3">Database</span>
                </div>
            </div>
        </section>

        <!-- ============ ABOUT ============ -->
        <section id="about" class="section reveal">
            <div class="container about-grid">
                <div class="photo-frame">
                    <!-- Replace with your own photo: public/storage/images/profile-image.jpg -->
                    <img src="public/storage/images/profile-image.jpg" alt="Photo of [YOUR NAME]" onerror="this.style.display='none'">
                    <span class="photo-placeholder">Add your photo<br><small>public/storage/images/profile-image.jpg</small></span>
                </div>
                <div>
                    <h2 class="section-title">About Me</h2>
                    <p>I'm a Computer Science student who enjoys turning ideas into working web applications. I started
                        with frontend development and I'm now learning how the backend and databases fit behind every
                        screen.</p>
                    <p>I'm interested in both sides of the stack, and I like building practical software that solves
                        real problems. Right now I'm focused on growing into a full-stack developer, one project at a
                        time.</p>
                    <a href="assets/resume.pdf" class="btn btn-primary" download>Download Resume</a>
                </div>
            </div>
        </section>

        <!-- ============ EDUCATION ============ -->
        <!-- To add another entry, copy one <article class="card timeline-item"> block -->
        <section id="education" class="section reveal">
            <div class="container narrow">
                <h2 class="section-title">Education</h2>
                <div class="timeline">
                    <article class="card timeline-item">
                        <span class="date">[START YEAR] – [EXPECTED GRADUATION YEAR]</span>
                        <h3>Bachelor of Science in Computer Science</h3>
                        <p class="muted">[UNIVERSITY NAME]</p>
                        <p>Currently pursuing a Bachelor of Science in Computer Science, with an interest in web
                            development, software engineering, databases, and full-stack application development.</p>
                        <ul class="tags">
                            <li>Web Development</li>
                            <li>Software Development</li>
                            <li>Database Systems</li>
                            <li>Programming</li>
                            <li>Systems Analysis and Design</li>
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        <!-- ============ SKILLS ============ -->
        <section id="skills" class="section reveal">
            <div class="container">
                <h2 class="section-title">Skills</h2>
                <div class="skills-grid">
                    <div class="card">
                        <h3>Frontend</h3>
                        <ul class="tags">
                            <li>HTML</li>
                            <li>CSS</li>
                            <li>JavaScript</li>
                            <li>TypeScript</li>
                            <li>React</li>
                            <li>Tailwind CSS</li>
                        </ul>
                    </div>
                    <div class="card">
                        <h3>Backend</h3>
                        <ul class="tags">
                            <li>PHP</li>
                            <li>Laravel</li>
                            <li>REST API</li>
                            <li>Authentication</li>
                            <li>CRUD</li>
                        </ul>
                    </div>
                    <div class="card">
                        <h3>Database</h3>
                        <ul class="tags">
                            <li>MySQL</li>
                            <li>SQL</li>
                            <li>Database Design</li>
                        </ul>
                    </div>
                    <div class="card">
                        <h3>Tools</h3>
                        <ul class="tags">
                            <li>Git</li>
                            <li>GitHub</li>
                            <li>VS Code</li>
                            <li>Postman</li>
                            <li>XAMPP</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============ PROJECTS ============ -->
        <!-- To add a project, copy one <article class="project"> block -->
        <section id="projects" class="section reveal">
            <div class="container">
                <h2 class="section-title">Featured Projects</h2>
                <div class="projects-grid">

                    <article class="project card">
                        <div class="project-img">
                            <img src="public/storage/images/projects/project-1.jpg" alt="LMS Management System screenshot"
                                onerror="this.style.display='none'">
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

        <!-- ============ EXPERIENCE ============ -->
        <section id="experience" class="section reveal">
            <div class="container narrow">
                <h2 class="section-title">Experience</h2>
                <div class="timeline">
                    <article class="card timeline-item">
                        <span class="date">2026</span>
                        <h3>ICT / Web Development Intern</h3>
                        <p class="muted">[ORGANIZATION]</p>
                        <ul class="bullets">
                            <li>Developed web-based systems</li>
                            <li>Worked with PHP, Laravel, and MySQL</li>
                            <li>Implemented CRUD functionality</li>
                            <li>Worked with authentication</li>
                            <li>Tested and debugged application features</li>
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        <!-- ============ DEVELOPMENT JOURNEY ============ -->
        <section class="section reveal">
            <div class="container narrow">
                <h2 class="section-title">My Development Journey</h2>
                <ol class="journey">
                    <li><strong>Frontend</strong><span>UI &amp; Interaction</span></li>
                    <li><strong>Backend</strong><span>APIs &amp; Application Logic</span></li>
                    <li><strong>Database</strong><span>Data &amp; Storage</span></li>
                    <li class="goal"><strong>Full-Stack Development</strong><span>Where it all connects</span></li>
                </ol>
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