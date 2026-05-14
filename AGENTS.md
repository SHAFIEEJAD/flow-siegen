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

### Feedback NLP Service

An external NLP microservice is available for workshop feedback analysis.

- Source repository: `https://github.com/SHAFIEEJAD/flow-siegen-feedback-nlp-service`
- Production base URL: `https://nlp.jaddini.me`
- Health endpoint: `GET /health`
- Readiness endpoint: `GET /ready`
- Analysis endpoint: `POST /analyze-feedback`
- Auth: send the shared secret in the `X-API-Key` header.
- Never commit the API key. Store it in Laravel `.env`, for example `FEEDBACK_NLP_API_KEY`, and read it through config.

Example request:

```bash
curl -X POST https://nlp.jaddini.me/analyze-feedback \
  -H "Content-Type: application/json" \
  -H "X-API-Key: replace-with-some-random-token" \
  -d '{
    "language": "en",
    "feedback": [
      "The wrkshp were terrible.",
      "The trainer was very rude and not helpful at all."
    ],
    "context": {
      "workshop": "FLOW Siegen"
    }
  }'
```

Laravel integration guidance:

- Put reusable HTTP calls in a service class, not directly in controllers.
- Configure the base URL and API key via environment/config values.
- Send raw feedback text plus useful context such as workshop title, language, topics, organization, and date.
- Persist the raw feedback unchanged in existing feedback tables.
- Store NLP output separately with model/service metadata and processing timestamp.
- Handle service failures gracefully; feedback submission and admin pages must still work if the NLP service is unavailable.
- Prefer async/background processing for bulk analysis or dashboard refreshes.
