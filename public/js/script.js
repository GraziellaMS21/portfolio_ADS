    // =========================================================
// 1. MOBILE MENU: open/close the hamburger menu
// =========================================================
const navToggle = document.getElementById("navToggle");
const navLinks = document.getElementById("navLinks");

navToggle.addEventListener("click", () => {
  const isOpen = navLinks.classList.toggle("open");
  navToggle.classList.toggle("open", isOpen);
  navToggle.setAttribute("aria-expanded", isOpen);
});

// =========================================================
// 2. SMOOTH SCROLL: scroll from the current spot to the clicked section.
//    (CSS "scroll-behavior: smooth" already does most of the work;
//     this also closes the mobile menu after a click.)
// =========================================================
document.querySelectorAll('.nav-links a, .btn[href^="#"]').forEach((link) => {
  link.addEventListener("click", (event) => {
    const href = link.getAttribute("href");
    if (!href || href === "#") return;
    const target = document.querySelector(href);
    if (!target) return;
    event.preventDefault();
    target.scrollIntoView({ behavior: "smooth" });
    navLinks.classList.remove("open");
    navToggle.classList.remove("open");
  });
});

// =========================================================
// 3. ACTIVE NAV LINK: highlight the section currently on screen
// =========================================================
const sections = document.querySelectorAll("section[id]");
const menuLinks = document.querySelectorAll(".nav-links a");

const navObserver = new IntersectionObserver(
  (entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        menuLinks.forEach((link) => {
          link.classList.toggle("active", link.getAttribute("href") === "#" + entry.target.id);
        });
      }
    });
  },
  { rootMargin: "-40% 0px -55% 0px" } // triggers when a section is near the middle of the screen
);
sections.forEach((section) => navObserver.observe(section));

// =========================================================
// 4. SCROLL REVEAL: fade sections in when they enter the viewport
// =========================================================
const revealObserver = new IntersectionObserver(
  (entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("visible");
        revealObserver.unobserve(entry.target); // only animate once
      }
    });
  },
  { threshold: 0.1 }
);
document.querySelectorAll(".reveal").forEach((el) => revealObserver.observe(el));