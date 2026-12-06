// =========================================================
// 1. MOBILE MENU: open/close the hamburger menu
// =========================================================
const navToggle = document.getElementById("navToggle");
const navLinks = document.getElementById("navLinks");

if (navToggle && navLinks) {
  navToggle.addEventListener("click", () => {
    const isOpen = navLinks.classList.toggle("open");
    navToggle.classList.toggle("open", isOpen);
    navToggle.setAttribute("aria-expanded", isOpen);
  });
}

// =========================================================
// 2. SMOOTH SCROLL: scroll from the current spot to the clicked section
// =========================================================
document.querySelectorAll('.nav-links a, .btn[href^="#"]').forEach((link) => {
  link.addEventListener("click", (event) => {
    const href = link.getAttribute("href");
    if (!href || href === "#") return;
    const target = document.querySelector(href);
    if (!target) return;
    event.preventDefault();
    target.scrollIntoView({ behavior: "smooth" });
    if (navLinks && navToggle) {
      navLinks.classList.remove("open");
      navToggle.classList.remove("open");
      navToggle.setAttribute("aria-expanded", "false");
    }
  });
});

// =========================================================
// 3. FROSTED HEADER & ACTIVE NAV LINK SCROLL-SPY
// =========================================================
const navbar = document.querySelector(".navbar");
const sections = Array.from(document.querySelectorAll("section[id]"));
const menuLinks = Array.from(document.querySelectorAll(".nav-links a"));

const setActiveNavLink = (activeId) => {
  menuLinks.forEach((link) => {
    link.classList.toggle("active", link.getAttribute("href") === `#${activeId}`);
  });
};

const updateNavbarAndActiveSection = () => {
  const scrollY = window.scrollY;

  if (navbar) {
    navbar.classList.toggle("scrolled", scrollY > 20);
  }

  if (sections.length === 0) return;

  if (scrollY <= 20) {
    setActiveNavLink(sections[0].id);
    return;
  }

  const atBottom =
    window.innerHeight + scrollY >= document.documentElement.scrollHeight - 4;
  if (atBottom) {
    setActiveNavLink(sections[sections.length - 1].id);
    return;
  }

  const navHeight = navbar ? navbar.offsetHeight : 68;
  const probeY = scrollY + navHeight + window.innerHeight * 0.3;

  let currentId = sections[0].id;
  for (const section of sections) {
    if (section.offsetTop <= probeY) {
      currentId = section.id;
    }
  }
  setActiveNavLink(currentId);
};

let scrollTicking = false;
window.addEventListener(
  "scroll",
  () => {
    if (scrollTicking) return;
    scrollTicking = true;
    requestAnimationFrame(() => {
      updateNavbarAndActiveSection();
      scrollTicking = false;
    });
  },
  { passive: true }
);
updateNavbarAndActiveSection();

// =========================================================
// 4. HERO MOUSE-FOLLOWING DOT-MATRIX SPOTLIGHT
// =========================================================
const prefersReducedMotion = window.matchMedia(
  "(prefers-reduced-motion: reduce)"
).matches;

const heroSection = document.querySelector(".hero");
const heroBg = document.querySelector(".hero-bg");

if (heroSection && heroBg && !prefersReducedMotion) {
  let latestX = 0;
  let latestY = 0;
  let spotlightRaf = null;

  const applySpotlight = () => {
    heroBg.style.setProperty("--mouse-x", `${latestX}px`);
    heroBg.style.setProperty("--mouse-y", `${latestY}px`);
    spotlightRaf = null;
  };

  heroSection.addEventListener("mousemove", (event) => {
    const rect = heroBg.getBoundingClientRect();
    latestX = event.clientX - rect.left;
    latestY = event.clientY - rect.top;
    heroSection.classList.add("spotlight-active");

    if (!spotlightRaf) {
      spotlightRaf = requestAnimationFrame(applySpotlight);
    }
  });

  heroSection.addEventListener("mouseleave", () => {
    heroSection.classList.remove("spotlight-active");
  });
}

// =========================================================
// 5. STAGGERED ONE-BY-ONE SCROLL BLOCK REVEALS
// =========================================================
const registerRevealItem = (el, staggerIndex) => {
  if (!el) return null;
  el.classList.add("reveal-item");
  el.style.setProperty("--stagger", String(staggerIndex));
  return el;
};

const revealGroups = [];

// About Me: portrait, heading, and each paragraph
const aboutSection = document.getElementById("about");
if (aboutSection) {
  const aboutGrid = aboutSection.querySelector(".about-grid");
  const aboutItems = [
    registerRevealItem(aboutSection.querySelector(".photo-frame"), 0),
    registerRevealItem(aboutSection.querySelector(".section-accent-header"), 1),
    ...Array.from(
      aboutSection.querySelectorAll(".about-grid > div:last-child p")
    ).map((p, idx) => registerRevealItem(p, idx + 2)),
  ].filter(Boolean);
  if (aboutGrid && aboutItems.length) {
    revealGroups.push({ trigger: aboutGrid, items: aboutItems });
  }
}

// Experience: header, then each expanded ledger row + its checklist & tech pills
const expSection = document.getElementById("experience");
if (expSection) {
  const expHeader = registerRevealItem(
    expSection.querySelector(".section-accent-header"),
    0
  );
  if (expHeader) {
    revealGroups.push({ trigger: expHeader, items: [expHeader] });
  }
  expSection.querySelectorAll(".experience-ledger-row").forEach((row) => {
    const tasks = Array.from(row.querySelectorAll(".exp-ledger-task"));
    const techList = row.querySelector(".exp-ledger-tech");
    const items = [
      registerRevealItem(row.querySelector(".exp-ledger-side"), 0),
      ...tasks.map((task, idx) => registerRevealItem(task, idx + 1)),
      registerRevealItem(techList, tasks.length + 1),
    ].filter(Boolean);
    if (items.length) {
      revealGroups.push({ trigger: row, items });
    }
  });
}

// Skills: header/filter bar, each editorial row, and cascading inline skill pills
const skillsSection = document.getElementById("skills");
if (skillsSection) {
  const skillsHeader = registerRevealItem(
    skillsSection.querySelector(".skills-header-row"),
    0
  );
  if (skillsHeader) {
    revealGroups.push({ trigger: skillsHeader, items: [skillsHeader] });
  }
  skillsSection.querySelectorAll(".skill-editorial-row").forEach((row) => {
    const items = [
      registerRevealItem(row, 0),
      ...Array.from(row.querySelectorAll(".skill-pill")).map(
        (pill, pillIdx) => registerRevealItem(pill, pillIdx + 1)
      ),
    ].filter(Boolean);
    if (items.length) {
      revealGroups.push({ trigger: row, items });
    }
  });
}

// Projects: header, featured spotlight, and secondary project cards
const projectsSection = document.getElementById("projects");
if (projectsSection) {
  const projHeader = registerRevealItem(
    projectsSection.querySelector(".section-accent-header"),
    0
  );
  if (projHeader) {
    revealGroups.push({ trigger: projHeader, items: [projHeader] });
  }
  const featuredCard = registerRevealItem(
    projectsSection.querySelector(".featured-project-card"),
    1
  );
  if (featuredCard) {
    revealGroups.push({ trigger: featuredCard, items: [featuredCard] });
  }
  projectsSection
    .querySelectorAll(".secondary-project-card")
    .forEach((card, idx) => {
      registerRevealItem(card, idx + 1);
      revealGroups.push({ trigger: card, items: [card] });
    });
}

// Education: header and horizontal milestone cards
const educationSection = document.getElementById("education");
if (educationSection) {
  const eduHeader = registerRevealItem(
    educationSection.querySelector(".section-accent-header"),
    0
  );
  if (eduHeader) {
    revealGroups.push({ trigger: eduHeader, items: [eduHeader] });
  }
  educationSection
    .querySelectorAll(".education-milestone")
    .forEach((milestone, idx) => {
      registerRevealItem(milestone, idx % 4);
      revealGroups.push({ trigger: milestone, items: [milestone] });
    });
}

// Contact: CTA container, header block, form column, and socials column
const contactSection = document.getElementById("contact");
if (contactSection) {
  const cta = contactSection.querySelector(".contact-cta-card");
  if (cta) {
    let contactStagger = 1;
    const items = [
      registerRevealItem(cta, 0),
      ...Array.from(
        cta.querySelectorAll(
          ".contact-header-block, .contact-form-col, .contact-socials-col"
        )
      ).map((child) => registerRevealItem(child, contactStagger++)),
    ].filter(Boolean);
    revealGroups.push({ trigger: cta, items });
  }
}

const revealItems = document.querySelectorAll(".reveal-item");

const settleTimers = new WeakMap();

const clearSettleTimer = (el) => {
  const timer = settleTimers.get(el);
  if (timer) {
    clearTimeout(timer);
    settleTimers.delete(el);
  }
};

const settleElement = (el) => {
  clearSettleTimer(el);
  const stagger = Number(el.style.getPropertyValue("--stagger") || 0);
  const settleDelay = 650 + stagger * 90 + 50;
  const timer = setTimeout(() => {
    el.classList.add("settled");
    settleTimers.delete(el);
  }, settleDelay);
  settleTimers.set(el, timer);
};

if (prefersReducedMotion) {
  revealItems.forEach((el) => {
    el.classList.add("visible", "settled");
  });
} else {
  // Ensure initial hidden state is committed before observing
  void document.body.offsetHeight;

  requestAnimationFrame(() => {
    const triggerMap = new Map();
    revealGroups.forEach(({ trigger, items }) => {
      triggerMap.set(trigger, items);
    });

    const revealObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          const items = triggerMap.get(entry.target) || [];
          if (entry.isIntersecting) {
            items.forEach((el) => {
              el.classList.remove("settled");
              el.classList.add("visible");
              settleElement(el);
            });
          } else {
            items.forEach((el) => {
              clearSettleTimer(el);
              el.classList.remove("visible", "settled");
            });
          }
        });
      },
      { threshold: 0.12, rootMargin: "0px 0px -40px 0px" }
    );

    revealGroups.forEach(({ trigger }) => revealObserver.observe(trigger));
  });
}

// =========================================================
// 6. SKILLS CATEGORY FILTERING & EDITORIAL ROW HOVER GLOW
// =========================================================
const skillFilterBtns = Array.from(
  document.querySelectorAll(".skill-filter-btn")
);
const skillRows = Array.from(document.querySelectorAll(".skill-editorial-row"));

if (skillFilterBtns.length && skillRows.length) {
  skillFilterBtns.forEach((btn) => {
    btn.addEventListener("click", () => {
      const filter = btn.dataset.filter || "all";

      skillFilterBtns.forEach((b) => {
        const isActive = b === btn;
        b.classList.toggle("active", isActive);
        b.setAttribute("aria-selected", String(isActive));
      });

      let foundFirstVisible = false;
      skillRows.forEach((row) => {
        const match = filter === "all" || row.dataset.skillCategory === filter;
        row.classList.toggle("is-hidden", !match);
        row.classList.remove("is-first-visible");

        if (match) {
          if (!foundFirstVisible) {
            row.classList.add("is-first-visible");
            foundFirstVisible = true;
          }
          row.classList.add("visible", "settled");
          row.querySelectorAll(".skill-pill").forEach((pill) => {
            pill.classList.add("visible", "settled");
          });
        }
      });
    });
  });
}

const hoverGlowRows = Array.from(
  document.querySelectorAll(".skill-editorial-row, .experience-ledger-row")
);

if (hoverGlowRows.length && !prefersReducedMotion) {
  hoverGlowRows.forEach((row) => {
    let rowRaf = null;
    let rowX = 0;
    let rowY = 0;

    row.addEventListener("mousemove", (event) => {
      const rect = row.getBoundingClientRect();
      rowX = event.clientX - rect.left;
      rowY = event.clientY - rect.top;

      if (!rowRaf) {
        rowRaf = requestAnimationFrame(() => {
          row.style.setProperty("--row-x", `${rowX}px`);
          row.style.setProperty("--row-y", `${rowY}px`);
          rowRaf = null;
        });
      }
    });
  });
}

// =========================================================
// 7. EDUCATION HORIZONTAL TRACK STEPPER CONTROLS
// =========================================================
const eduTrack = document.getElementById("education-track");
const eduPrevBtn = document.getElementById("eduPrevBtn");
const eduNextBtn = document.getElementById("eduNextBtn");

if (eduTrack && eduPrevBtn && eduNextBtn) {
  const scrollEducationTrack = (direction) => {
    const firstCard = eduTrack.querySelector(".education-milestone");
    const step = firstCard ? firstCard.offsetWidth + 20 : 300;
    eduTrack.scrollBy({ left: direction * step, behavior: "smooth" });
  };

  eduPrevBtn.addEventListener("click", () => scrollEducationTrack(-1));
  eduNextBtn.addEventListener("click", () => scrollEducationTrack(1));
}

// =========================================================
// 8. TOAST BANNER, COPY EMAIL & WEB3FORMS AJAX SUBMISSION
// =========================================================
const toastBanner = document.getElementById("toast-banner");
const toastMessage = document.getElementById("toast-message");
let toastHideTimer = null;

const showToast = (message, isError = false) => {
  if (!toastBanner) return;
  if (toastHideTimer) {
    clearTimeout(toastHideTimer);
  }
  if (toastMessage) {
    toastMessage.textContent = message;
  }
  toastBanner.classList.toggle("copy-toast--error", isError);
  toastBanner.hidden = false;
  requestAnimationFrame(() => {
    toastBanner.classList.add("is-visible");
  });
  toastHideTimer = setTimeout(() => {
    toastBanner.classList.remove("is-visible");
    setTimeout(() => {
      toastBanner.hidden = true;
    }, 260);
  }, 3500);
};

const copyEmailBtn = document.getElementById("copy-email-btn");
if (copyEmailBtn) {
  copyEmailBtn.addEventListener("click", async () => {
    const email = copyEmailBtn.dataset.email || "";
    if (!email) return;

    try {
      await navigator.clipboard.writeText(email);
    } catch {
      const helper = document.createElement("textarea");
      helper.value = email;
      helper.setAttribute("readonly", "");
      helper.style.position = "fixed";
      helper.style.opacity = "0";
      document.body.appendChild(helper);
      helper.select();
      document.execCommand("copy");
      document.body.removeChild(helper);
    }

    showToast("Email copied to clipboard!");
  });
}

const contactForm = document.getElementById("contactForm");
const contactSubmitBtn = document.getElementById("contactSubmitBtn");

if (contactForm && contactSubmitBtn) {
  const submitLabelSpan = contactSubmitBtn.querySelector("span");

  contactForm.addEventListener("submit", async (e) => {
    e.preventDefault();

    const originalLabel = submitLabelSpan
      ? submitLabelSpan.textContent
      : contactSubmitBtn.textContent;
    contactSubmitBtn.disabled = true;
    if (submitLabelSpan) {
      submitLabelSpan.textContent = "Sending...";
    } else {
      contactSubmitBtn.textContent = "Sending...";
    }

    try {
      const response = await fetch("https://api.web3forms.com/submit", {
        method: "POST",
        body: new FormData(contactForm),
      });

      if (!response.ok) {
        throw new Error("Request failed");
      }

      const data = await response.json().catch(() => ({}));
      if (data && data.success === false) {
        throw new Error(data.message || "Submission failed");
      }

      contactForm.reset();
      showToast("Message sent! Thank you for reaching out.");
    } catch {
      showToast(
        "Failed to send message. Please try again or copy my email.",
        true
      );
    } finally {
      contactSubmitBtn.disabled = false;
      if (submitLabelSpan) {
        submitLabelSpan.textContent = originalLabel;
      } else {
        contactSubmitBtn.textContent = originalLabel;
      }
    }
  });
}
