# DjangoSpark SL — Web-Based Community & Organisation Management System
### Final Project Portfolio | Faculty of Information and Communication Technology
**Limkokwing University of Creative Technology – Sierra Leone**  
**Academic Semester:** Semester 05 (Sept 2026 – Feb 2027)  
**Student Name:** Osman Kawusu Momoh  
**Student ID:** 905004351  
**Programme:** BSEM (Year 3)

---

## 📑 Table of Contents
1. [Section 1 — Organisation Profile](#section-1--organisation-profile)
2. [Section 3 — UI/UX Design Specification](#section-3--uiux-design-specification)
3. [Section 4 — Interface Design & Core Modules](#section-4--interface-design--core-modules)
4. [Section 5 — System Architecture & Database (ERD)](#section-5--system-architecture--database-erd)
5. [Section 6 — Final Product & Quick Start Guide](#section-6--final-product--quick-start-guide)

---

## Section 1 — Organisation Profile

### 1.1 Organisation Name & Digital Platform
* **Community Organisation:** Django Girls Sierra Leone
* **Official Platform Name:** **DjangoSpark SL**
* **Brand Tagline:** *Igniting Women’s Potential in Web Engineering & Technology.*

### 1.2 Logo & Visual Identity
The platform incorporates the official Django Girls brand palette merged with the national identity of Sierra Leone (🇸🇱):
* **Main Chapter Logo:** `assets/django_girls_logo.jpg`
* **Alternative Iconography:** `assets/Djangogirls-logo.png`

### 1.3 Background
Django Girls is a worldwide non-profit community initiative that empowers women by organizing free, beginner-friendly coding workshops. The Sierra Leone Chapter was founded to provide accessible, high-quality programming education to women and young girls who face systemic digital divides and limited access to structured tech mentorship.

### 1.4 Mission & Vision
* **Mission:** To inspire, educate, and empower women across Sierra Leone to become confident creators of technology through practical Python and Django web development workshops, peer collaboration, and structured mentorship.
* **Vision:** A vibrant Sierra Leonean tech ecosystem where women stand as equal software engineers, digital architects, founders, and leaders.

### 1.5 Target Audience
* Female university and polytechnic students seeking real-world software engineering experience.
* High school graduates and women transitioning into technology careers with zero prior coding experience.
* Volunteer industry mentors, lead developers, and technical educators across Sierra Leone.

---

## Section 3 — UI/UX Design Specification

### 3.1 Mood Board & Aesthetic Direction
* **Theme:** *Cosmic Cyber Elegance* — a dark-mode glassmorphic interface illuminated by vibrant gradients of deep purple, vivid magenta-pink, and ambient floating orbs.
* **Key Feelings:** Inspiring, empowering, professional, modern, accessible, and friendly.

### 3.2 Colour Palette
| Role | Color Name | Hex Code | Purpose |
| :--- | :--- | :--- | :--- |
| **Primary Brand** | Hot Pink / Magenta | `#e91e8c` | Buttons, brand badges, active links, primary CTA |
| **Secondary Accent** | Vivid Lilac / Violet | `#8b5cf6` | Gradient blends, mentor badges, progress bars |
| **Accent Glow** | Soft Pink | `#f472b6` | Heading highlights, stat values, hover borders |
| **Dark Background** | Deep Midnight | `#0f0720` | Platform base background canvas |
| **Card Surface** | Translucent Glass | `rgba(255,255,255,0.06)` | Backdrop blur glassmorphic cards and containers |
| **Text Primary** | Pure Ice White | `#f8f8ff` | Main headings and body titles |
| **Text Secondary** | Muted Lavender | `#c4b5d8` | Supporting text, sub-labels, timestamps |
| **Success Alert** | Emerald Green | `#22d3a5` | Completed status, successful RSVP, confirmation |
| **Error Alert** | Rose Coral | `#ff5c8a` | Validation warnings, capacity alerts, delete actions |

### 3.3 Typography
* **Primary Display Font:** `Outfit` (Google Fonts) — modern geometric sans-serif for clear headings, statistics, and brand navigation.
* **Fallback & System Font:** `Tahoma`, sans-serif — universally accessible across all operating systems.
* **Hierarchy:**
  * Hero Headings (`H1`): `clamp(38px, 6vw, 68px)`, 800 weight, gradient fill.
  * Section Titles (`H2`): `24px - 32px`, 700 weight.
  * Card Titles (`H3`): `18px - 20px`, 600 weight.
  * Body Text: `14px - 15px`, line-height `1.6 - 1.7`.

### 3.4 Design System & Reusable Components
* **Glass Cards (`.card`):** Multi-layered background blur (`backdrop-filter: blur(20px)`), delicate translucent border (`1px solid rgba(255,255,255,0.12)`), smooth entry animation (`fadeSlideUp`).
* **Pill Buttons (`.btn`):** Rounded pill buttons with glowing drop shadows (`border-radius: 50px`).
* **Interactive Badges (`.badge`):** Color-coded labels for user roles (Admin: Amber, Mentor: Violet, Member: Pink) and workshop categories.
* **Data Visualizers:** Real-time progress bars for course completion and capacity gauges for workshops.

---

## Section 4 — Interface Design & Core Modules

The system provides 9 complete interface views satisfying all assignment requirements:

### 1. Homepage (`index.php`)
* Hero banner with branding, mission statement, and quick calls-to-action.
* Core organizational pillars (Mission, Vision, Target Audience).
* Real-time impact counters (350+ Women Trained, 15+ Workshops, 40+ Mentors, 100% Free).
* Live preview of the next 3 scheduled workshops with 1-click registration.

### 2. Registration Page (`signup.php`)
* User-friendly onboarding with real-time validation.
* Fields: Full Name, Unique Username, Valid Email, Role Selection (Member or Mentor), Technical Interests, Password, and Password Confirmation.
* Safe password encryption using PHP's native `password_hash()` with Bcrypt.

### 3. Login Page (`login.php`)
* Dual-identifier login: sign in with either **Username** or **Email Address**.
* Password verification using `password_verify()`.
* Session fixation protection (`session_regenerate_id(true)`).
* **Evaluator Quick Demo Switcher:** 1-click login buttons for **Admin**, **Mentor**, and **Member** roles for rapid evaluation.

### 4. Interactive Member Dashboard (`dashboard.php`)
* Personalized greeting with member avatar and role badge.
* Real-time metric cards (Events Enrolled, Modules Completed, Active Mentorships, Member Days counter).
* Dynamic training curriculum progress bar displaying % completion.
* Personalized widgets: "My Enrolled Events", "Mentorship Guidance Status", and "Active Forum Discussions".

### 5. Profile & Team Directory (`profile.php` & `members.php`)
* **`profile.php`:** Personal profile editor allowing members to update bio, phone, skills, and change passwords.
* **Avatar Upload:** Direct photo upload supporting JPG, PNG, WEBP, and GIF up to 2MB (stored in `uploads/avatars/`).
* **`members.php`:** Community directory displaying all students, mentors, and administrators with role filters and direct mentorship request links.

### 6. Events & Workshops Module (`events.php`)
* Full schedule of upcoming workshops, training sessions, bootcamps, and webinars.
* Category filtering (Workshop, Training, Bootcamp).
* Real-time RSVP registration: 1-click event booking, live capacity tracking, and RSVP cancellation.
* "My Registered Events" tab dedicated to tracking personal participation.

### 7. Learning Resources Library & Training Tracker (`resources.php`)
* Curated library of tutorials, video guides, cheatsheets, and project blueprints.
* Categorized under Python Basics, Django Framework, Frontend & UI, and DevOps/Git.
* **Interactive Training Tracker:** Members can click "Mark as Done" or "Completed" to track their progress in real-time, feeding directly into the dashboard progress bar.

### 8. Community Forum & Discussion Board (`community.php`, `topic.php`, `mentorship.php`)
* **`community.php`:** Collaborative discussion forum with category filters (General, Python & Django, Careers, Showcase).
* **`topic.php`:** Thread detail view displaying author badges, reply counts, view counters, and instant response forms.
* **`mentorship.php`:** 1-on-1 mentorship hub where students can submit requests to experienced developers, and mentors can accept or decline requests.

### 9. Administrative Control Panel (`admin.php`)
* Restricted exclusively to administrators (`requireAdmin()` guard).
* Comprehensive analytics: Total users, RSVPs, tutorial completions, and discussion metrics.
* **User Management:** Live user table with role promotion/demotion and deletion controls.
* **Event Operations:** Form to publish new workshops and delete existing events.
* **Resource Management:** Form to add learning resources and manage the curriculum.
* **Official Engagement Report:** Printable summary report formatted for academic submission and stakeholder reporting.

---

## Section 5 — System Architecture & Database (ERD)

### 5.1 Architecture Overview
The platform uses a modular, lightweight native PHP architecture adhering to MVC principles:
* **Presentation Layer:** Semantic HTML5, modern CSS3 (`assets/style.css`), modular layout partials (`partials/header.php`, `partials/footer.php`).
* **Controller / Application Logic:** Pure PHP scripts implementing authorization guards (`config/session.php`), input sanitization, and session state.
* **Data Access Layer:** PHP Data Objects (`PDO`) connecting to SQLite (`config/database.php`) with automated schema migration and self-seeding.

### 5.2 Entity-Relationship Diagram (ERD)

```text
+---------------------+           +------------------------+
|        users        |           |         events         |
+---------------------+           +------------------------+
| id (PK)             |1         *| id (PK)                |
| username (UNIQUE)   |-----------| title                  |
| email (UNIQUE)      |           | description            |
| password (Bcrypt)   |           | category               |
| full_name           |           | event_date             |
| role (member/mentor)|           | location               |
| avatar              |           | speaker                |
| bio                 |           | capacity               |
| interests           |           | created_by (FK -> users)
| phone               |           | created_at             |
| created_at          |           +------------------------+
+---------------------+                       | 1
       | 1                                    |
       |                   *                  | *
       |----------+---------------------------+
       |          |
       |          v
       |   +-----------------------+
       |   |  event_registrations  |
       |   +-----------------------+
       |   | id (PK)               |
       |   | event_id (FK->events) |
       |   | user_id (FK->users)   |
       |   | status                |
       |   | registered_at         |
       |   +-----------------------+
       |
       | 1
       |-------------------+
       |                   |
       v                   v
+------------------+  +------------------------+
|   forum_topics   |  |  mentorship_requests   |
+------------------+  +------------------------+
| id (PK)          |  | id (PK)                |
| user_id (FK)     |  | member_id (FK->users)  |
| title            |  | mentor_id (FK->users)  |
| category         |  | topic                  |
| content          |  | message                |
| views            |  | status                 |
| created_at       |  | created_at             |
+------------------+  +------------------------+
       | 1
       |
       v *
+------------------+          +-------------------------+
|  forum_replies   |          |        resources        |
+------------------+          +-------------------------+
| id (PK)          |          | id (PK)                 |
| topic_id (FK)    |          | title                   |
| user_id (FK)     |          | description             |
| content          |          | category                |
| created_at       |          | resource_type           |
+------------------+          | link_url                |
                              | difficulty              |
                              | created_at              |
                              +-------------------------+
                                           | 1
                                           |
                                           v *
                              +-------------------------+
                              |      user_progress      |
                              +-------------------------+
                              | id (PK)                 |
                              | user_id (FK -> users)   |
                              | resource_id (FK->res.)  |
                              | completed_at            |
                              +-------------------------+
```

### 5.3 Database Schema Tables Summary
1. **`users`**: Stores user authentication credentials, roles, profile pictures, and bios.
2. **`events`**: Stores workshops, training dates, locations, speakers, and seat limits.
3. **`event_registrations`**: Tracks member RSVPs and event attendance.
4. **`resources`**: Stores curated tutorials, guides, and learning links.
5. **`user_progress`**: Tracks which members have completed which learning modules.
6. **`forum_topics`**: Stores discussion board threads and view counts.
7. **`forum_replies`**: Stores community responses and answers.
8. **`mentorship_requests`**: Facilitates 1-on-1 mentor pairings and request approvals.

---

## Section 6 — Final Product & Quick Start Guide

### 6.1 System Requirements
* **PHP:** Version 7.4 or 8.x
* **Required Extensions:** `pdo`, `pdo_sqlite`, `mbstring` (enabled by default in PHP, XAMPP, WAMP, and Laragon).
* **Web Server:** Built-in PHP server, Apache, or Nginx.

### 6.2 Running the Application

#### Option A: PHP Built-in Server (Fastest — Zero Setup)
1. Open PowerShell or Command Prompt in the project folder:
   ```bash
   cd "C:\Users\Osman Kaimapo Momoh\Downloads\PHP dashboard"
   ```
2. Start the local server:
   ```bash
   php -S localhost:8000
   ```
3. Open your browser and navigate to:
   ```text
   http://localhost:8000
   ```

#### Option B: Running with XAMPP / WAMP / Laragon
1. Copy or move the `PHP dashboard` directory into your server's root folder:
   * **XAMPP:** `C:\xampp\htdocs\djangospark-sl`
   * **WAMP:** `C:\wamp64\www\djangospark-sl`
   * **Laragon:** `C:\laragon\www\djangospark-sl`
2. Start Apache from the control panel.
3. Visit `http://localhost/djangospark-sl` in your browser.

> [!NOTE]
> **Zero Database Configuration Required:** The SQLite database file (`data/users.db`) and all seed data are automatically generated on first launch!

---

### 6.3 Pre-Configured Test Accounts (Evaluation Credentials)

All pre-seeded demo accounts share the password: **`password123`**

| Role | Username | Email | Permissions / Features |
| :--- | :--- | :--- | :--- |
| **🛡️ Administrator** | `admin` | `admin@djangogirls-sl.org` | Full access to Admin Panel, Analytics, User management, Event publishing, and Reporting. |
| **👩‍🏫 Technical Mentor** | `aminata_sesay` | `aminata@techwomen.sl` | Access to incoming mentorship requests, profile showcase, forum answering, event RSVP. |
| **👩‍💻 Student / Member** | `mariama_conteh` | `mariama@gmail.com` | Access to dashboard, learning progress tracker, workshop RSVPs, mentorship requests. |

*(You can also use the 1-click demo login buttons directly on the [Login Page](http://localhost:8000/login.php) to test all perspectives instantly).*

---

## 🎓 Academic Declaration
* **Student Name:** Osman Kawusu Momoh
* **Student ID:** 905004351
* **Programme:** Bachelor of Science in Enterprise Management (BSEM)
* **Semester:** Semester 05 (Year 3)
* **Faculty:** Faculty of Information and Communication Technology
* **University:** Limkokwing University of Creative Technology – Sierra Leone
* **Academic Year:** Sept 2026 – Feb 2027

*I hereby declare that this web-based community management system and accompanying project portfolio are the result of my original work as a continuation of Assignment 1, designed in accordance with the university project brief.*
