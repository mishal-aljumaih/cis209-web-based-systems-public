<a id="readme-top"></a>

<!-- PROJECT SHIELDS -->
<div align="center">

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![Database](https://img.shields.io/badge/MySQL-8.0%20%7C%20MariaDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Database Architecture](https://img.shields.io/badge/Schema-22%20Tables%20(3NF)-0A4D68?style=for-the-badge&logo=databricks&logoColor=white)](#-database-architecture--erd)
[![Live Production](https://img.shields.io/badge/Live-rakeeza.me-0D9488?style=for-the-badge&logo=cloudflare&logoColor=white)](https://www.rakeeza.me/public/)
[![Motion Design](https://img.shields.io/badge/Motion-GSAP%203%20%7C%20Lenis%20%7C%20Swiper-88CE02?style=for-the-badge&logo=greensock&logoColor=white)](#-motion-design--animation-suite)
[![Security Hardened](https://img.shields.io/badge/Security-A%2B%20Hardened-05BFDB?style=for-the-badge&logo=shield&logoColor=white)](#-security-hardening)
[![Project Status](https://img.shields.io/badge/Status-100%25%20Completed-success?style=for-the-badge)](#-project-roadmap)

</div>

<!-- PROJECT LOGO & HEADER -->
<br />
<div align="center">
  <h1 align="center">🏥 Rakeeza Physio & Rehab Web System</h1>
  <h3 align="center">مركز ركـيزة للتأهيل الطبي والعلاج الطبيعي</h3>

  <p align="center">
    An enterprise-grade, bilingual physical therapy platform featuring multi-branch appointment booking, an e-commerce rehabilitation supplies store, a home exercise video hub, and a complete administrative CMS.
    <br />
    <br />
    <a href="https://www.rakeeza.me/public/"><strong>🌐 Visit Live Website (rakeeza.me) »</strong></a>
    <br />
    <br />
    <a href="#-core-features--bento-tour">Explore Features</a>
    &nbsp;·&nbsp;
    <a href="#-database-architecture--erd">Database Architecture</a>
    &nbsp;·&nbsp;
    <a href="#-live-deployment--documentation">Live Deployment & Docs</a>
    &nbsp;·&nbsp;
    <a href="#-team--academic-attribution">Authors</a>
  </p>
</div>

<br />

<!-- TABLE OF CONTENTS -->
<details>
  <summary><b>📑 Table of Contents (Click to expand)</b></summary>
  <ol>
    <li><a href="#-about-the-project">About The Project</a>
      <ul>
        <li><a href="#built-with">Built With</a></li>
        <li><a href="#clinical-network">Clinical Network</a></li>
      </ul>
    </li>
    <li><a href="#-core-features--bento-tour">Core Features & Bento Tour</a>
      <ul>
        <li><a href="#1-clinical-appointment-booking">Clinical Booking</a></li>
        <li><a href="#2-e-commerce-rehabilitation-store">E-Commerce Store</a></li>
        <li><a href="#3-home-rehabilitation-hub">Home Rehab Hub</a></li>
        <li><a href="#4-administrative-cms-suite">Administrative CMS</a></li>
      </ul>
    </li>
    <li><a href="#-database-architecture--erd">Database Architecture & ERD</a>
      <ul>
        <li><a href="#entity-relationship-diagram-erd">Entity-Relationship Diagram</a></li>
        <li><a href="#relational-integrity--relationships-matrix">Relationships Matrix</a></li>
        <li><a href="#16-table-schema-specification">Schema Specification</a></li>
      </ul>
    </li>
    <li><a href="#-motion-design--animation-suite">Motion Design & Animation Suite</a></li>
    <li><a href="#-security-hardening">Security Hardening</a></li>
    <li><a href="#-live-deployment--documentation">Live Deployment & Documentation</a>
      <ul>
        <li><a href="#live-production-portal">Live Production Portal</a></li>
        <li><a href="#presentation-report--documentation">Presentation, Report & Documentation</a></li>
        <li><a href="#repository-structure">Repository Structure</a></li>
        <li><a href="#code-dependency-graph">Code Dependency Graph</a></li>
      </ul>
    </li>
    <li><a href="#-team--academic-attribution">Team & Academic Attribution</a></li>
  </ol>
</details>

---

## 🌟 About The Project

**Rakeeza Physio & Rehab** is a custom-engineered web platform developed for modern physical therapy and sports recovery centers operating multi-branch clinical networks across the Eastern Province of Saudi Arabia.

Unlike typical template-based solutions, this system is built entirely from the ground up without heavy third-party web frameworks, meeting high academic standards for clean architecture, normalization, accessibility, and server hardening.

### Built With

The project utilizes a pure native stack without node_modules or bloated runtime dependencies:

* [![PHP][PHP-badge]][PHP-url]
* [![MySQL][MySQL-badge]][MySQL-url]
* [![JavaScript][JS-badge]][JS-url]
* [![HTML5][HTML5-badge]][HTML5-url]
* [![CSS3][CSS3-badge]][CSS3-url]
* [![GSAP][GSAP-badge]][GSAP-url]
* [![Lenis][Lenis-badge]][Lenis-url]
* [![Swiper][Swiper-badge]][Swiper-url]

### Clinical Network

| Branch | City | Role | Coordinates |
| :--- | :--- | :--- | :--- |
| **Dhahran Main Center** | Dhahran | 🌟 Main Hospital, Inpatient Rehabilitation & Diagnostics | `26.2863, 50.1345` |
| **Dammam Branch** | Dammam | 📍 Specialized Postural Correction & Spinal Decompression | `26.4207, 50.0888` |
| **Al-Khobar Branch** | Al-Khobar | 📍 Sports Biomechanics, Aquatic Recovery & Performance | `26.2818, 50.2083` |

<p align="right">(<a href="#readme-top">back to top ↑</a>)</p>

---

## 🍱 Core Features & Bento Tour

<div align="center">

| 🩺 **1. Clinical Appointment Booking** | 🛒 **2. E-Commerce Rehabilitation Store** |
| :--- | :--- |
| ✦ **5-Step Booking Wizard:** Branch &rarr; Specialist &rarr; Slot &rarr; Auth &rarr; Pay.<br>✦ **Digital Check-In Pass:** Live QR Code slip with booking ID (`RKZ-2026-XXXX`).<br>✦ **Conflict Avoidance:** Time slot availability verified dynamically against therapists.<br>✦ **Payment Options:** Mada Online, Apple Pay, Insurance, and Cash on Arrival. | ✦ **Product Catalog:** Real-time stock counts, category filters, and zoom gallery.<br>✦ **Slide-In Cart Drawer:** Accessible anywhere, live item adjustment & 15% VAT tally.<br>✦ **Flexible Delivery:** Clinic branch pickup (free) vs. home delivery (+25 SAR).<br>✦ **Smart Suggestions:** Recommendations cookie (`past_purchases`) on homepage. |
| 🏃 **3. Home Rehabilitation Hub** | 📊 **4. Administrative CMS Suite** |
| ✦ **Targeted Video Directory:** Categorized by anatomical region (Neck, Spine, Knee).<br>✦ **Clinical Guidance:** Sets, repetitions, rest intervals, hold times & safety tips.<br>✦ **Gear Cross-Selling:** Recommends relevant tools (bands, foam rollers) per exercise.<br>✦ **Multi-Level Difficulty:** Beginner, Intermediate, and Advanced programs. | ✦ **Appointments Desk:** Live triage, status updates (`confirmed`, `checked_in`) & QR scan.<br>✦ **Inventory & Orders Hub:** Full catalog CRUD, stock management & order tracking.<br>✦ **Staff & CMS Control:** Doctor scheduling, patient inquiries inbox & daily tips editor.<br>✦ **Bilingual Dashboard:** Full Arabic RTL and English LTR administrative control. |

</div>

<p align="right">(<a href="#readme-top">back to top ↑</a>)</p>

---

## 🗄️ Database Architecture & ERD

The system is powered by a **16-table normalized relational schema** designed strictly to **Third Normal Form (3NF)** standards, eliminating update anomalies, data redundancy, and orphaned records.

### Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o| PATIENT_PROFILES : "1:1 profile extension"
    USERS ||--o{ APPOINTMENTS : "books (1:N)"
    USERS ||--o{ ORDERS : "places (1:N)"
    
    BRANCHES ||--o{ THERAPISTS : "employs (1:N)"
    BRANCHES ||--o{ APPOINTMENTS : "hosts (1:N)"
    BRANCHES ||--o{ ORDERS : "pickup location (1:N)"
    BRANCHES ||--o{ CONTACT_INQUIRIES : "assigned branch (1:N)"
    
    THERAPISTS ||--o{ APPOINTMENTS : "conducts (1:N)"
    SERVICES ||--o{ APPOINTMENTS : "booked service (1:N)"
    
    PRODUCT_CATEGORIES ||--|{ PRODUCTS : "groups (1:N)"
    PRODUCTS ||--o{ PRODUCT_IMAGES : "gallery photos (1:N)"
    PRODUCTS ||--o{ ORDER_ITEMS : "ordered item (1:N)"
    ORDERS ||--|{ ORDER_ITEMS : "includes line items (1:N)"
    
    EXERCISE_CATEGORIES ||--|{ EXERCISES : "classifies (1:N)"
    EXERCISES ||--o{ EXERCISE_EQUIPMENT : "recommends gear (M:N)"
    PRODUCTS ||--o{ EXERCISE_EQUIPMENT : "used in exercise (M:N)"
    
    SITE_CMS {
        int id PK
        string content_type
        string title_ar
        string title_en
        text content_ar
        text content_en
        string image_url
        boolean is_active
    }
```

### Relational Integrity & Relationships Matrix

| Relationship | Parent &rarr; Child Entity | Foreign Key Column | Action Rule | Business Invariant |
| :--- | :--- | :--- | :--- | :--- |
| **1 : 1** | `users` &rarr; `patient_profiles` | `user_id` | `ON DELETE CASCADE` | Medical history is bound to a single registered patient identity. |
| **1 : N** | `branches` &rarr; `therapists` | `branch_id` | `ON DELETE RESTRICT` | A physical branch employs certified medical staff. |
| **1 : N** | `branches` &rarr; `appointments` | `branch_id` | `ON DELETE RESTRICT` | Appointments occur at an active clinical facility. |
| **1 : N** | `therapists` &rarr; `appointments` | `therapist_id` | `ON DELETE RESTRICT` | Sessions are reserved under a designated specialist. |
| **1 : N** | `services` &rarr; `appointments` | `service_id` | `ON DELETE RESTRICT` | Treatment duration (30-60 min) and price are inherited from service definitions. |
| **1 : N** | `orders` &rarr; `order_items` | `order_id` | `ON DELETE CASCADE` | Cart items persist as frozen line-item prices at the time of transaction. |
| **1 : N** | `products` &rarr; `product_images` | `product_id` | `ON DELETE CASCADE` | Medical supplies support multi-angle photography and zoom views. |
| **M : N** | `exercises` &harr; `products` | `exercise_id`, `product_id` | `CASCADE (Junction)` | Links exercise video tutorials with recommended home rehabilitation equipment. |

### 16-Table Schema Specification

<details>
<summary><b>Click to expand full 16-Table Schema Details</b></summary>

| # | Table Name | Engine | Primary Key | Description |
| :-: | :--- | :---: | :---: | :--- |
| **1** | `users` | InnoDB | `id` | Patient and administrative credentials, bcrypt hashes, and role permissions. |
| **2** | `patient_profiles` | InnoDB | `id` | Patient demographics, National ID, blood type, and emergency contacts. |
| **3** | `branches` | InnoDB | `id` | Clinic branches, bilingual names, coordinates (`lat`, `long`), and opening hours. |
| **4** | `therapists` | InnoDB | `id` | Doctor roster, clinical specializations, credentials, and schedule states. |
| **5** | `services` | InnoDB | `id` | Physical therapy services, session durations (min), and pricing in SAR. |
| **6** | `appointments` | InnoDB | `id` | Patient bookings, reference codes, QR tokens, and check-in statuses. |
| **7** | `product_categories` | InnoDB | `id` | E-commerce categories (Braces, Bands, Thermal Packs, Rollers). |
| **8** | `products` | InnoDB | `id` | Medical store inventory with SKU, live stock counts, and pricing in SAR. |
| **9** | `product_images` | InnoDB | `id` | Product gallery photography with display order and primary markers. |
| **10** | `orders` | InnoDB | `id` | E-commerce orders, delivery type, branch pickup assignment, and totals. |
| **11** | `order_items` | InnoDB | `id` | Line items capturing historical unit prices and quantities sold. |
| **12** | `exercise_categories` | InnoDB | `id` | Body regions (Cervical Spine, Shoulder, Lumbar, Knee, Ankle). |
| **13** | `exercises` | InnoDB | `id` | Video tutorials with prescribed sets, repetitions, and precautions. |
| **14** | `exercise_equipment` | InnoDB | `id` | Associative junction linking exercises to required rehabilitation supplies. |
| **15** | `site_cms` | InnoDB | `id` | Dynamic homepage banners, daily rehabilitation tips, and clinic alerts. |
| **16** | `contact_inquiries` | InnoDB | `id` | Inbound support inquiries with triage workflow and administrative notes. |

</details>

<p align="right">(<a href="#readme-top">back to top ↑</a>)</p>

---

## 🎬 Motion Design & Animation Suite

The user interface uses four animation and micro-interaction libraries:

<div align="center">

| ⚡ **GSAP 3 Core & ScrollTrigger** | 🌊 **Lenis Smooth Scroll** |
| :--- | :--- |
| ✦ **Entrance Timelines:** Sequenced badge, title, and button reveals (`gsap.timeline()`).<br>✦ **Staggered Scroll Cards:** Cards glide smoothly into view as the user scrolls past.<br>✦ **Dynamic Stats Counters:** KPI numbers count up smoothly from zero on reveal.<br>✦ **Scrub Parallax:** Background accents mirror scrollbar momentum. | ✦ **Inertia Scrolling:** Fluid momentum across the entire landing page and catalogs.<br>✦ **Ticker Synchronization:** Tied directly to GSAP's internal animation loop.<br>✦ **Browser Native:** Fully preserves `position: sticky` and keyboard access.<br>✦ **Zero Dependencies:** Pure vanilla JavaScript execution. |
| 📱 **Swiper v12 Touch Sliders** | ✨ **Lottie Web Vector Animations** |
| ✦ **Native RTL Support:** Seamless right-to-left swipe ergonomics for Arabic.<br>✦ **Responsive Breakpoints:** 1 card on phone, 2 on tablet, 3 on desktop displays.<br>✦ **Applied Touch Surfaces:** Doctors carousel, featured gear, and video tutorials.<br>✦ **Hardware Accelerated:** Hardware-accelerated CSS3 3D transitions. | ✦ **Vector Scalability:** Adobe After Effects exports rendered cleanly as JSON.<br>✦ **Interactive Triggers:** Micro-animations for check-in success and booking alerts.<br>✦ **Dynamic Empty States:** Engaging graphics for empty carts or search results.<br>✦ **Ultra-Lightweight:** Replaces heavy video clips and pixelated GIFs. |

</div>

<p align="right">(<a href="#readme-top">back to top ↑</a>)</p>

---

## 🛡️ Security Hardening

The application is hardened against OWASP Top 10 vulnerabilities across presentation, application, and database tiers:

```mermaid
flowchart TD
    Req["Incoming HTTP Request"] --> Shield[".htaccess Directory & File Shield"]
    Shield --> Headers["security_headers.php (CSP, X-Frame-Options: DENY)"]
    Headers --> ErrHand["error_handler.php (display_errors: 0)"]
    ErrHand --> Sess["session.php (HttpOnly, Secure, SameSite=Strict)"]
    Sess --> CSRF["CSRF Verification (hash_equals)"]
    CSRF --> Sanitize["Input Validation & XSS Escaping e()"]
    Sanitize --> Prepared["PDO Prepared Statements"]
    Prepared --> DB[(rehab_clinic_db)]
```

| Threat Vector | Mitigation Strategy | Implementation Details |
| :--- | :--- | :--- |
| **SQL Injection (SQLi)** | Parameterized PDO Queries | **100% of SQL queries** use prepared statements with positional or named parameters. |
| **Cross-Site Scripting (XSS)** | Context-Aware Output Escaping | Universal helper `e()` invokes `htmlspecialchars($val, ENT_QUOTES, 'UTF-8')`. Re-populated form inputs via `old()` are escaped. |
| **Cross-Site Request Forgery (CSRF)** | Synchronizer Token Pattern | Cryptographic random tokens (`random_bytes(32)`) validated using timing-attack safe `hash_equals()` across all state-changing forms. |
| **Authentication & Passwords** | Native Bcrypt Hashing | Passwords hashed using `password_hash($pass, PASSWORD_DEFAULT)`; verified via `password_verify()`. No plain text or legacy MD5 hashes. |
| **Session Hijacking** | Cookie Hardening | `session_set_cookie_params` enforces `httponly=true`, `secure=(HTTPS)`, `samesite=Strict`, and `session.use_strict_mode=1`. |
| **Session Fixation** | ID Regeneration | `session_regenerate_id(true)` called immediately upon authentication and state transitions. |
| **Idle Session Timeout** | Inactivity Invalidation | Sessions expire after 30 minutes of idle time (`1800 seconds`). |
| **Insecure Direct Object References (IDOR)** | Ownership Verification | Patient dashboard, profile updates, and booking confirmations strictly bind queries to `$_SESSION['user_id']`. |
| **Clickjacking** | HTTP Response Header | `X-Frame-Options: DENY` sent globally, preventing framing in external sites. |
| **MIME-Type Sniffing** | HTTP Response Header | `X-Content-Type-Options: nosniff` sent globally. |
| **Information Disclosure** | Centralized Error Suppression | `display_errors = 0` active; errors logged to `logs/error.log`; user-friendly branded 403, 404, and 500 pages served. |
| **Directory Traversal & Leaks** | Web Server Rule Enforcement | `.htaccess` blocks access to dotfiles, `.sql`, `.env`, and backend directories (`config/`, `includes/`, `logs/`). |
| **Malicious File Execution** | Uploads Execution Lock | `public/uploads/.htaccess` disables PHP script execution (`php_flag engine off`). |

<p align="right">(<a href="#readme-top">back to top ↑</a>)</p>

---

## 🌐 Live Deployment & Documentation

### Live Production Portal

> [!NOTE]
> The full production web application is **live and publicly accessible** at:
> 👉 **[https://www.rakeeza.me/public/](https://www.rakeeza.me/public/)**
>
> *The full production source code is deployed directly to the live server.*

* **Live Public Portal:** [https://www.rakeeza.me/public/](https://www.rakeeza.me/public/)
* **Technology Stack:** PHP 8.2+, MySQL 8.0 / MariaDB, Vanilla ES6 JavaScript, HTML5/CSS3, GSAP 3, Lenis, Swiper 12, Lottie

### Presentation, Report & Documentation

* **ERD Diagram (PDF):** [ERD Diagram](docs/ERD%20Diagram%20.pdf)
* **Milestone 2 Documentation:** [`Milestone_2_Documentation/Milestone_2_Full_Explanation.md`](Milestone_2_Documentation/Milestone_2_Full_Explanation.md)
* **Milestone 2 Screenshots & Evidence:** [`Milestone_2_Documentation/4_Screenshots_and_Evidence.md`](Milestone_2_Documentation/4_Screenshots_and_Evidence.md)

### Repository Structure

```text
cis209-web-based-systems-public/
├── README.md                      # Project overview, architecture, ERD, and security docs
├── docs/                          # ERD and rubric
├── Milestone_2_Documentation/     # Milestone 2 technical specs and logical flows
└── web-project/                   # PHP application, assets, and schema
    └── graphify-out/2026-12-05/    # Code graph, report, and screenshot
```

For a local setup, import [the database schema](web-project/database/schema.sql) and configure the database using the `RAKEEZA_DB_HOST`, `RAKEEZA_DB_PORT`, `RAKEEZA_DB_NAME`, `RAKEEZA_DB_USER`, and `RAKEEZA_DB_PASS` environment variables. The Gemini integration uses `RAKEEZA_GEMINI_API_KEY`.

### Code Dependency Graph

Graphify indexed the published application code on December 5, 2026 and identified 328 nodes and 353 edges. The Graphify installation used for this build lacked the SQL parser, so the graph covers the application code.

![Graphify screenshot of the Rakeeza code dependency graph](web-project/graphify-out/2026-12-05/graph.png)

[Graph report](web-project/graphify-out/2026-12-05/GRAPH_REPORT.md) · [Graph JSON](web-project/graphify-out/2026-12-05/graph.json) · [Interactive HTML export](web-project/graphify-out/2026-12-05/graph.html)

<p align="right">(<a href="#readme-top">back to top ↑</a>)</p>

---

## 👥 Team & Academic Attribution

This software system was designed, architected, and developed exclusively for academic evaluation under **CIS 209: Web-Based Systems** at **Imam Abdulrahman Bin Faisal University (IAU)**.

* **Course:** CIS 209: Web-Based Systems (Term 1, 2026-2027)
* **College:** College of Computer Science and Information Technology (CCSIT)
* **Authors:**
  * **Mishal Al-jumaih**
  * **Alwaleed Alzahrani**
  * **Abdullah Saad**

<br />

<div align="center">
  <sub>All rights reserved &copy; 2026–2027 Rakeeza Physio & Rehab. Code provided for academic review and demonstration.</sub>
</div>

<!-- MARKDOWN BADGES & LINKS -->
[PHP-badge]: https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white
[PHP-url]: https://www.php.net/
[MySQL-badge]: https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white
[MySQL-url]: https://www.mysql.com/
[JS-badge]: https://img.shields.io/badge/Vanilla_ES6-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black
[JS-url]: https://developer.mozilla.org/en-US/docs/Web/JavaScript
[HTML5-badge]: https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white
[HTML5-url]: https://developer.mozilla.org/en-US/docs/Glossary/HTML5
[CSS3-badge]: https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white
[CSS3-url]: https://developer.mozilla.org/en-US/docs/Web/CSS
[GSAP-badge]: https://img.shields.io/badge/GSAP_3-88CE02?style=for-the-badge&logo=greensock&logoColor=white
[GSAP-url]: https://greensock.com/gsap/
[Lenis-badge]: https://img.shields.io/badge/Lenis_Scroll-000000?style=for-the-badge&logo=safari&logoColor=white
[Lenis-url]: https://github.com/darkroomengineering/lenis
[Swiper-badge]: https://img.shields.io/badge/Swiper_12-6332F6?style=for-the-badge&logo=swiper&logoColor=white
[Swiper-url]: https://swiperjs.com/
