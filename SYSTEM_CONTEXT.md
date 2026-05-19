# FLOW Siegen System Context

FLOW Siegen is a Laravel-based research prototype for managing and evaluating Mobile FabLab Bus workshops in the Siegen region. It is a digital-shadow / digital-twin-oriented system: it captures operational, learning, feedback, and logistics signals from workshops so the team can evaluate workshop quality and improve future curricula.

## Main Goal

The system should transform scattered workshop activity into structured indicators for:

- short-term workshop evaluation
- long-term curriculum improvement
- facilitator and topic comparisons
- bottleneck and barrier detection
- equipment/logistics issue tracking
- qualitative feedback summarization
- future semantic analysis and richer AI-assisted reporting

## Current Application Shape

The application is a Laravel monolith with Inertia/Vue pages. It does not expose a separate REST API except for JSON endpoints used by the public tablet workshop flow and summary actions.

Implemented areas:

- staff authentication with super admin and facilitator roles
- participant authentication guard and guest participant entry
- admin/facilitator dashboard
- workshop CRUD with organizations, topics, curricula, facilitators, quizzes, feedback questions, equipment, badges, status, geodata, logistics, and related-workshop links
- organization CRUD
- facilitator management for super admins
- topic CRUD
- curriculum CRUD with file upload fields and version metadata
- feedback question CRUD for boolean/range/text dynamic questions
- quiz CRUD with questions and answer options
- equipment CRUD with issue reporting and resolution
- badge CRUD with image upload
- participant overview
- live workshop session controls
- public `/workshop` tablet interface for registration, active quiz, and feedback
- facilitator/topic/curriculum reports
- external NLP-backed workshop, facilitator, topic, and curriculum summaries
- system log browsing for super admins
- seeders with demo users, content, workshops, and participant submissions

## Tech Stack

Backend:

- Laravel 13
- PHP 8.3+
- Eloquent ORM
- PostgreSQL-compatible migrations
- Laravel Breeze authentication

Frontend:

- Inertia.js 2
- Vue 3 Composition API
- Tailwind CSS
- Ziggy route helpers
- Vite

Development:

- Docker/local environment support
- VS Code / Codex extension
- Composer scripts for setup, dev, and test

AI/NLP:

- External FLOW feedback NLP service at `https://nlp.jaddini.me`
- API key stored in `.env` as `FEEDBACK_NLP_API_KEY`
- NLP output stored separately from raw feedback in `llm_analyses`
- Service operations logged in `system_logs`

## User Roles

Super admin:

- manages facilitators and staff-only screens
- can browse system logs
- can access all admin features

Facilitator:

- accesses dashboard and workshop/admin workflows
- can be assigned to workshops and topics
- can maintain facilitator reflections where permitted
- can use live workshop controls

Participant:

- can authenticate or enter as a guest
- can register for an open workshop session
- can submit quiz answers and feedback through the tablet flow
- has placeholder pages for dashboard, feedback, quizzes, equipment issues, and badges

## Architecture Rules

- Do not build a separate REST API unless explicitly needed.
- Controllers should return Inertia pages for normal screens.
- JSON endpoints are acceptable for interactive tablet/live-workshop flows and NLP summary actions.
- Vue pages live in `resources/js/Pages`.
- Reusable Vue components live in `resources/js/Components`.
- Business logic should move to service classes when it becomes non-trivial.
- Validation can live in controllers for simple prototype forms; use FormRequest classes when forms become complex or shared.
- PostgreSQL is the target database.

## Data Principles

- Raw participant feedback must remain unchanged.
- NLP output belongs in `llm_analyses`, not in feedback source tables.
- External service request/response/error metadata belongs in `system_logs`, with sensitive data redacted.
- Calculated dashboard statistics should be derived at read time unless intentionally cached.
- Optional relationships should stay nullable where the real-world workshop process allows incomplete data.

## Current MVP Status

The MVP has moved beyond the first CRUD layer. The core prototype now supports workshop planning, live workshop execution, participant submissions, reporting, equipment issue tracking, and external NLP summaries.

Remaining prototype gaps are mostly refinement work:

- deeper attendance workflow beyond the current participant/workshop status data
- richer participant self-service pages
- broader automated tests
- async/background NLP processing for bulk refreshes
- production hardening around authorization, validation, and failure states
