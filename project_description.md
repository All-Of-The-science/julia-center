# Project Overview

E-learning platform for Tunisian students following the national school curriculum.

- Target Users: Students, Teachers, Manager/Admin
- Goal: Provide structured learning (lessons, exercises, live sessions) with premium and free access options.

# website size

- 2 sessions every day
- each session lasts for 2 hours
- each session has 8 students max


---

# Core Features

## Home Page

- Information about the center
- Offers and pricing
- Testimonials
- General information

## Student Dashboard

- Opens after login
- Navigation bar with access to:
  - Live Sessions
  - Subjects
- Disabled pages for non-premium students (unless free material is provided)
- Note that the student can only access the subjects in his class (grade). That's important

## Subjects Page

- Each subject contains modules (topics)
- Each module contains:
  - **Subtopics (Lessons)**
    - Video lessons
    - Attached PDF(s)
    - Teacher name
    - Optional quiz
    - Navigation between lessons
  - **Exercises Section**
    - Exercise instructions
    - Student uploads work (chat-like interface)
    - Teacher responds by:
      - Text
      - Instant meeting
      - Scheduled meeting
      - _(Optional: Voice message if not too complex)_
  - **Saved past Live sessions**
    - Past live sessions
    - Attached PDF(s)
    - Teacher name
    - Navigation between past live sessions

## Live Sessions Page

- Calendar view of scheduled live sessions across all subjects

## Settings

- Profile management
- Notifications (especially for exercises chat)
- Language options: Arabic, French, English
- Contact Us

---

# Payment and Premium Access

- Payment is **manual** (not automatic)
- Students fill a form with their D17 phone number
- Manager verifies payment and sets account to premium manually

---

# Teacher Interface

- Teachers have access to their assigned classes and subjects
- They can:
  - Create the modules in thei subject in the chosen class
  - Upload learning materials (videos, PDFs) in a specefic subject. The videos are not uploaded directly but they are hosted in another tool, and the teacher would put the link of the video when uploading which would be shown as the video for the students.
  - Create a basic quiz (Tue/false, MCQ) and they define the correct answer with explanation
  - Create live sessions and assign the necessary pdf files to that sessions (even after it ends)
  - Check student availability via calendar
  - Get the work of exercises done by his students in the chat-like interface and he can answer by text or schedule a meeting
  - The live sessions should be recorded and

### Teacher Application Process

- Fill teacher application form
- Manager approves and assigns classes/subjects

---

# Manager (Admin) Interface

- Full dashboard with control over:
  - Students and their premium status
  - Teacher approvals and assignments
  - Website content (free vs premium material)
  - Live sessions and calendar management
  - website content (grades, subjects, modules,lessons)
  - profile settings of everyone in the website

---

# Technical Notes

- Multi-language support (Arabic, French, English)
- French is the default language
- Manual premium access system (controlled by manager)
- Chat-like interface for exercises
- Calendar for scheduling (students + teachers)

# User Experience

## Student Dashboard

- Accessible after login
- Includes navigation bar with links to:
  - Lessons
  - Exercises
  - Live sessions
  - Profile & settings

# design requirements
-The website is fully responsive
-Style: Elegant, professional,modern, premium (reflecting excellence).
-Colors: Deep navy (primary), gold (accents), white/ivory (text/backgrounds).
-Typography: Serif for headings (classic, academic), sans-serif for body (clean, readable).
-Elements: Gold-accent buttons, floral/book motifs, high-quality academic images.
-UX: Responsive, accessible (good contrast), fast, easy navigation with clear CTAs.

# Technical Architecture

## Tech Stack

- **Backend**: PHP 8.4
- **Database**: MySQL
- **Frontend**: Bootstrap 5 (CDN) + Vanilla JavaScript

# Rule to keep in mind when building the website

-you should never over complexify the code when there is a simple alternative that gets the same result as effectively.
-Always double check your code especially in the complex tasks and the most important tasks
-Always tell me briefly how to test your code and how to know if it works perfectly
-When building any phase commit to what is included there and do not to tasks from upcoming phases.

- When something needs me to do it, you should give me a full guide step-by-step on how to do it.
  -Make sure you put each file in its perfect place in our strucutre
