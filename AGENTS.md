# AI Coding Rules for FLOW Siegen

Follow these rules when generating or editing code.

## Required Reading Order

Before making database, model, relationship, controller, service, or feature changes, start here:

1. `DATABASE_SCHEMA.md` for migrations, tables, models, and relationships.
2. `SYSTEM_CONTEXT.md` for product/research background and current features.
3. `TASKS.md` for implementation status and next priorities.
4. `CODEX_PROMPTS.md` for reusable project prompt patterns.

When updating docs, keep `README.md`, `SYSTEM_CONTEXT.md`, `DATABASE_SCHEMA.md`, `TASKS.md`, `CODEX_PROMPTS.md`, and this file consistent.

## General

- Use Laravel best practices.
- Use Inertia.js with Vue 3 pages.
- Use Tailwind CSS for styling.
- Use PostgreSQL-compatible migrations.
- Keep the system simple and prototype-oriented.
- Prioritize working features over over-engineering.
- Do not introduce unnecessary frontend libraries.
- Keep raw qualitative data intact.
- Store derived/AI/NLP outputs separately from source records.

## Current Feature Baseline

The app currently includes:

- staff auth with super admin and facilitator roles
- participant guard, participant login, and guest participant entry
- admin/facilitator dashboard
- workshop CRUD
- organization CRUD
- facilitator management
- topic CRUD
- curriculum CRUD with file fields and versioning
- feedback question CRUD
- quiz/question/answer-option CRUD
- equipment CRUD with issue reporting and resolution
- badge CRUD with image upload
- participant overview
- workshop live session controls
- public `/workshop` tablet flow
- quiz submission and feedback submission from the tablet flow
- facilitator/topic/curriculum report pages
- external NLP summary generation and caching
- system logs for NLP/service operations

## Backend Rules

- Keep controllers thin.
- Put reusable or cross-screen logic in services.
- Current services are:
  - `DashboardMetricsService`
  - `WorkshopSummaryNlpService`
  - `SystemLogService`
- Use FormRequest classes when validation becomes complex or shared.
- Use Eloquent relationships clearly.
- Use meaningful model names.
- Use database constraints where reasonable.
- Avoid storing calculated statistics as source-of-truth unless intentionally cached.
- Clear stale `llm_analyses` summaries when workshop source data or related assignments change.
- Log external service calls through `SystemLogService`.

## Frontend Rules

- Use Vue 3 Composition API.
- Use Inertia pages inside `resources/js/Pages`.
- Use reusable Vue components inside `resources/js/Components`.
- Use Tailwind utility classes.
- Keep pages clean, tablet-friendly, responsive, and presentation-ready.
- Every Inertia page component in `resources/js/Pages` must set a browser tab title with `<Head title="Page Title" />`, so the final title renders as `Page Title - FLOW Siegen`; partial components do not need their own `<Head>`.
- Preserve existing admin layout/sidebar conventions.
- Public workshop/tablet screens should be touch-friendly and resilient to live-session state changes.

## Database Rules

- Use plural snake_case table names for normal tables.
- Existing pivot tables include both singular legacy-style names and plural names; follow the current table name when extending an existing relationship.
- Use foreign keys.
- Use nullable fields when relationships are optional.
- Use timestamps unless there is a strong reason not to.
- PostgreSQL is the target DB.
- Do not use MySQL-specific syntax.
- Prefer JSONB for structured operational/NLP/log payloads when adding PostgreSQL-targeted fields.

## UX Rules

The system should support:

- admin/facilitator dashboard
- workshop CRUD and live workshop control
- organization and facilitator management
- participant management and attendance/status tracking
- feedback submission
- quiz submission
- equipment issue reporting
- badges
- reports
- basic and research-oriented statistics
- NLP-backed qualitative summaries
- system log review for super admins

## AI/NLP Rules

External NLP features are now part of the implemented app, not only future work.

- Raw feedback must remain stored unchanged.
- LLM/NLP output must be stored separately in `llm_analyses`.
- Use structured JSON output for extracted themes, problems, positives, summaries, sentiment, scores, and recommendations.
- Do not overwrite original qualitative data.
- Keep model/service name and processing timestamp.
- Cache summary results when possible.
- Clear cached summaries when dependent source data changes.
- Handle service failures gracefully; feedback submission and admin pages must still work if the NLP service is unavailable.
- Prefer async/background processing for future bulk analysis or dashboard refreshes.

### Feedback NLP Service

An external NLP microservice is available for workshop feedback analysis.

- Source repository: `https://github.com/SHAFIEEJAD/flow-siegen-feedback-nlp-service`
- Production base URL: `https://nlp.jaddini.me`
- Health endpoint: `GET /health`
- Readiness endpoint: `GET /ready`
- Analysis endpoints currently used by `WorkshopSummaryNlpService`:
  - `POST /api/v1/workshops/analyze`
  - `POST /api/v1/facilitators/analyze`
  - `POST /api/v1/aggregate/analyze`
- Auth: send the shared secret in the `X-API-Key` header.
- Never commit the API key. Store it in Laravel `.env` as `FEEDBACK_NLP_API_KEY` and read it through `config/services.php`.

Environment variables:

```env
FEEDBACK_NLP_BASE_URL=https://nlp.jaddini.me
FEEDBACK_NLP_API_KEY=
FEEDBACK_NLP_MODEL_NAME=feedback-nlp-service
FEEDBACK_NLP_TIMEOUT=90
```

Laravel integration guidance:

- Put reusable HTTP calls in service classes, not directly in controllers.
- Configure base URL, API key, model name, and timeout via environment/config values.
- Send raw feedback text plus useful context such as workshop title, language, topics, organization, facilitator, date, participant counts, and source type.
- Persist raw feedback unchanged in feedback tables.
- Store NLP output separately with service metadata and processing timestamp.
- Record request/response/error metadata in `system_logs`, with sensitive data redacted.
