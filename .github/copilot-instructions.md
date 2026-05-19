# FLOW Siegen Coding Instructions

This is a Laravel 13 + Inertia 2 + Vue 3 + Tailwind + PostgreSQL research prototype for Mobile FabLab Bus workshops.

Before database, model, relationship, controller, service, or feature changes, read:

1. `DATABASE_SCHEMA.md`
2. `SYSTEM_CONTEXT.md`
3. `TASKS.md`
4. `AGENTS.md`

Always:

- follow Laravel conventions
- keep controllers thin
- move reusable/non-trivial logic into services
- use Eloquent relationships clearly
- use PostgreSQL-compatible migrations
- avoid MySQL-specific code
- use Vue 3 Composition API
- use Tailwind CSS
- keep Inertia pages in `resources/js/Pages`
- keep reusable Vue components in `resources/js/Components`
- set `<Head title="Page Title" />` in every Inertia page component
- keep code simple and thesis-prototype friendly
- avoid unnecessary packages
- preserve raw participant feedback unchanged
- store AI/NLP output separately in `llm_analyses`
- log external service activity through `system_logs` when relevant

Current implemented areas include staff auth, participant/guest entry, dashboard metrics, workshop CRUD, organization CRUD, facilitator management, topic/curriculum CRUD, feedback questions, quizzes, equipment issue reporting, badges, public `/workshop` tablet flow, live workshop controls, participant quiz/feedback submission, reports, external NLP summaries, and system logs.

External feedback NLP configuration lives in `config/services.php` and `.env` under `FEEDBACK_NLP_*`. Never commit API keys.
