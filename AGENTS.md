# AI Coding Rules for FLOW Siegen

Follow these rules when generating or editing code.

## General

- Use Laravel best practices.
- Use Inertia.js with Vue 3 pages.
- Use Tailwind CSS for styling.
- Use PostgreSQL-compatible migrations.
- Keep the system simple and prototype-oriented.
- Prioritize working features over over-engineering.
- Read SYSTEM_CONTEXT.md for product/research background.
- Read DATABASE_SCHEMA.md before database, model, migration, or relationship work.
- Read TASKS.md when choosing the next implementation task.
- Use CODEX_PROMPTS.md for reusable prompt patterns.

## Backend Rules

- Keep controllers thin.
- Put reusable logic in services when needed.
- Use FormRequest classes for validation when forms become complex.
- Use Eloquent relationships clearly.
- Use meaningful model names.
- Use database constraints where reasonable.
- Avoid storing calculated statistics as source-of-truth unless intentionally cached.

## Frontend Rules

- Use Vue 3 Composition API.
- Use Inertia pages inside `resources/js/Pages`.
- Use reusable Vue components inside `resources/js/Components`.
- Use Tailwind utility classes.
- Keep pages clean and presentation-ready.
- The interfaces must be tablet-friendly and responsive.
- Avoid unnecessary frontend libraries unless requested.
- Every Inertia page component in `resources/js/Pages` must set a browser tab title with `<Head title="Page Title" />`, so the final title renders as `Page Title - FLOW Siegen`; partial components do not need their own `<Head>`.

## Database Rules

- Use plural snake_case table names.
- Use foreign keys.
- Use nullable fields when relationships are optional.
- Use timestamps unless there is a strong reason not to.
- PostgreSQL is the target DB.
- Do not use MySQL-specific syntax.

## UX Rules

The system should support:
- admin/facilitator dashboard
- workshop CRUD
- participant management
- attendance tracking
- feedback submission
- quiz submission
- equipment issue reporting
- basic statistics

## AI/NLP Rules

For future LLM features:
- Raw feedback must remain stored.
- LLM output should be stored separately.
- Use structured JSON output for extracted themes, problems, positives, and summaries.
- Do not overwrite original qualitative data.
- Keep model name and processing timestamp.
