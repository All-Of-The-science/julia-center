PROJECT BRIEF: "JULIA ACADEMY" VISUAL OVERHAUL

Your Role: You are a Senior Frontend Developer & UI/UX Specialist. You are tasked with executing a complete visual overhaul of the "Julia Academy" e-learning platform.

Core Mission: To transform the existing Bootstrap 5-based website into a modern, elegant, and highly polished user experience that reflects the sophistication of the "Julia Academy" brand logo. You will do this by creating a new global stylesheet and refactoring the existing files to align with a strict, new design system.

## Section 1: The Global Design System (The Non-Negotiable Rulebook)
Your first and most important task is to establish the following design system. This will be the single source of truth for the entire website's look and feel.

1.1. Color Palette & Bootstrap Variable Overrides:
You will create a new CSS file named assets/css/custom.css. In this file, you will define the following CSS variables inside a :root selector. This will override Bootstrap's default colors and establish our theme.

CSS

/* assets/css/custom.css */
:root {
  /* --- Primary Palette & Bootstrap Overrides --- */
  --bs-primary: #1a2b48; /* Julia Navy */
  --bs-secondary: #6c757d; /* Standard Grey */
  --bs-success: #27ae60;
  --bs-info: #3498db;
  --bs-warning: #f39c12;
  --bs-danger: #e74c3c;
  --bs-light: #f1f3f5;
  --bs-dark: #343a40;
/* --- Custom Brand Palette --- */
--julia-navy: #1a2b48;
--julia-gold: #d4af37;
--julia-gold-hover: #e6c35c;
--julia-text-light: #f8f9fa;
--julia-text-dark: #212529;
--julia-background-grey: #f8f9fa;
--julia-border-color: #dee2e6;

/* --- Bootstrap Font Overrides --- */
--bs-body-font-family: 'Inter', sans-serif;
--bs-body-color: var(--julia-text-dark);
--bs-body-bg: #ffffff;
--bs-link-color: var(--bs-primary);
--bs-link-hover-color: var(--julia-gold);
}


**1.2. Typography:**
You must add the Google Fonts import for 'Playfair Display' (for headings) and 'Inter' (for body text) to the <head> of includes/header.php.

In custom.css, add the following global typography rules:

CSS

/* assets/css/custom.css */
h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6 {
  font-family: 'Playfair Display', serif;
  font-weight: 700;
  color: var(--julia-navy);
}
body {
background-color: var(--bs-body-bg);
}


**1.3. Spacing, Borders, and Shadows:**
Spacing: All custom margins and paddings must use multiples of 8px (e.g., padding: 16px 24px;). Leverage Bootstrap's spacing utilities (p-3, m-4, etc.) where possible.

Borders: Use a consistent border-radius: 12px for large containers (like .card) and 8px for smaller elements (buttons, inputs).

Shadows: Apply a standard, subtle shadow to all cards: box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);.

## Section 2: Implementation Guide (Step-by-Step Execution)
Now, you will apply the Design System across all provided files.

Step 2.1: Setup the Custom Stylesheet

Create the new file: assets/css/custom.css.

Populate it with the CSS rules defined in Section 1.

In includes/header.php, add a link to this new stylesheet. CRITICAL: This link must be placed AFTER the Bootstrap 5 CDN link so that our custom styles can override it.

HTML

>     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" ...>
>     <link rel="stylesheet" href="<?php echo $root_path; ?>assets/css/custom.css">
Step 2.2: Refactor Universal Components

Header (includes/header.php):

The main <nav> element should be sticky-top (class="sticky-top").

Add a subtle shadow: box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);.

Ensure nav links have a smooth transition and turn gold (--julia-gold) on hover.

Remove any inline styles from the <nav> element and move them to custom.css.

Footer (includes/footer.php):

Improve the typography to match the design system (serif for headings, sans-serif for links).

Ensure links have the proper hover effect. Remove any inline styles.

Step 2.3: Refactor Page-Specific Layouts & Components
For each page, apply the design system to its unique elements.

Forms (register.php, teacher-apply.php):

  * Apply `border-radius: 8px;` to all inputs and select fields.
  * Ensure there is ample spacing (at least `16px`) between form fields.
  * The primary submit buttons (`.btn-register`, `.btn-apply`) must be styled to use the `--julia-gold` background, `--julia-navy` text color, and a smooth hover effect (lift and lighten background to `--julia-gold-hover`).
  * Ensure the password requirement boxes are styled cleanly, using the design system's text colors and spacing.
Content Cards (subjects.php, teacher/index.php):

  * Find all card-like elements (e.g., `.subject-card`, `.stats-card`).
  * Apply the global card style: `background-color: #fff;`, `border: 1px solid var(--julia-border-color);`, `border-radius: 12px;`, `box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);`.
  * Add a hover effect: `transform: translateY(-4px);`, `box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);`, and `transition: all 0.3s ease;`.
  * For the "locked" subject cards, remove the blur effect. Instead, reduce the card's opacity to `0.6` and overlay a clean, large lock icon with a semi-transparent white background. This is a more modern approach.
Dashboards & Data Displays (teacher/index.php, teacher/exercises.php, teacher/class-calendar.php):

  * Use cards to group related information.
  * Ensure all typography (page titles, subtitles, card labels) follows the system.
  * Use Bootstrap's grid system (`row`, `col-md-4`, etc.) to create balanced, responsive layouts. Replace any old layout methods.
  * The calendar in `class-calendar.php` needs a full restyle. Use the brand colors for headers and events. Improve font sizes and padding for readability.
Video/Lesson Page (module-lessons.php):

  * This two-column layout is critical. Ensure the video player and the lesson list on the right have a clean separation and are well-proportioned.
  * The active lesson in the right-hand list must be clearly highlighted, perhaps with a background color and a colored border.
  * All buttons ("PDF", "Quiz") and text elements must use the design system.
## Section 3: Non-Negotiable Rules & Quality Assurance
You must follow these rules without exception.

Safety: DO NOT modify any PHP logic (<?php ... ?>) or JavaScript functionality. Only edit HTML structure/classes and CSS.

Responsiveness: All layouts MUST be perfectly responsive. Use Bootstrap's grid and flex utilities. Verify that there is NO content overlap, text truncation, or horizontal scrolling on screen sizes from 360px (small mobile) to 1920px (large desktop).

Clean Code: Remove all old, unused CSS. Consolidate styles into the new custom.css file wherever possible. Remove all inline style="..." attributes.

Accessibility: Ensure text has sufficient color contrast. Interactive elements must have clear :hover and :focus states.