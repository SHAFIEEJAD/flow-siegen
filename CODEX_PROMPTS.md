# FLOW Siegen Codex Prompt Patterns

Use these prompt patterns when asking an AI coding agent to work in this repository. They assume the current Laravel/Inertia implementation described in `README.md`, `SYSTEM_CONTEXT.md`, `DATABASE_SCHEMA.md`, and `AGENTS.md`.

## Documentation Refresh

```text
Read README.md, AGENTS.md, SYSTEM_CONTEXT.md, DATABASE_SCHEMA.md, TASKS.md, routes/web.php, database/migrations, app/Models, app/Http/Controllers, and app/Services.
Update the docs so they match the current implementation.
Start by summarizing migrations, models, controllers, and services, then update features, requirements, and next tasks.
Do not invent features that are not visible in code.
```

## Database or Relationship Change

```text
Read DATABASE_SCHEMA.md, the existing migrations, and the related models first.
Add a PostgreSQL-compatible migration and update the Eloquent relationships.
Keep optional relationships nullable, use foreign keys, and update DATABASE_SCHEMA.md and TASKS.md after the change.
```

## Admin Inertia Feature

```text
Build this as a Laravel controller plus Inertia/Vue 3 page.
Use Tailwind CSS and existing admin page conventions.
Keep the controller thin, add a service only if the logic is reusable or non-trivial, and make sure the page sets <Head title="..." />.
Update routes/web.php and any relevant docs.
```

## Workshop Live Flow

```text
Review WorkshopLiveSession, WorkshopTabletController, WorkshopLiveSessionController, routes/web.php, and resources/js/Pages/Workshop/Index.vue.
Preserve the live-session state model: workshop status, active quiz, quiz timing, feedback-open state, and participant session data.
Make the public tablet UI touch-friendly and resilient to state changes.
Add or update tests where practical.
```

## NLP Summary Work

```text
Review WorkshopSummaryNlpService, SystemLogService, LlmAnalysis, SystemLog, config/services.php, and the report/workshop controllers.
Keep raw feedback unchanged.
Store derived output in llm_analyses.
Log external service attempts in system_logs with sensitive data redacted.
Use FEEDBACK_NLP_* environment variables and never hard-code or commit API keys.
Handle service failures gracefully.
```

## Dashboard or Report Work

```text
Review DashboardMetricsService, ReportController, the related Inertia pages, and the source models.
Prefer derived metrics over persisted calculated statistics unless intentionally caching.
Keep report rows explainable from workshops, feedback, quiz attempts, curricula, topics, facilitators, and equipment issue records.
```

## UI Consistency Check

```text
Check every touched Inertia page in resources/js/Pages for <Head title="..." />.
Use Vue 3 Composition API and existing Tailwind/admin layout conventions.
Keep screens responsive and tablet-friendly.
Avoid adding frontend libraries unless explicitly requested.
```
