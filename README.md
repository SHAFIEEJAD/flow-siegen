# FLOW Siegen

FLOW Siegen is a workshop management and evaluation prototype for the Mobile FabLab Bus. It helps the team plan workshops, run live sessions, collect participant feedback and quiz results, track equipment issues, and turn qualitative feedback into useful summaries for future improvement.

The system is built for a thesis/research prototype, so the focus is practical: collect the right workshop data, make it easy to use during real sessions, and provide clear signals for evaluating impact.

## Features

### Admin and Facilitator Dashboard

The dashboard gives staff a quick view of workshop activity, participant counts, feedback ratings, quiz signals, curriculum use, equipment issues, and workshop impact locations.

<!-- Add dashboard screenshot here later. -->

### Workshop Management

Staff can create and manage workshops with the details needed before, during, and after a FabLab Bus visit:

- organization and location
- workshop date, start time, and end time
- workshop status
- participant expectations and actual counts
- indoor/outdoor setup details
- power, toilet, Wi-Fi, weather, and parking notes
- related topics, curricula, quizzes, feedback questions, equipment, facilitators, and badges
- map coordinates for impact/location views

<!-- Add workshop management screenshot here later. -->

### Live Workshop Mode

Facilitators can control a live workshop session from the admin area:

- open or close the workshop
- start and end the active quiz
- open and close participant feedback
- manage the tablet-facing workshop state

Participants use the public `/workshop` screen during a live session to register, answer quiz questions, and submit feedback.

<!-- Add live workshop/tablet screenshot here later. -->

### Participant Flow

Participants can enter through a normal login or guest flow. During a workshop they can:

- register for the active workshop
- submit quiz answers
- complete quizzes
- submit standard ratings
- answer custom dynamic feedback questions
- provide written feedback

### Feedback and NLP Summaries

The system keeps raw participant feedback unchanged, then stores generated summaries separately. Admin reports can generate NLP-backed summaries for:

- individual workshops
- facilitators
- topics
- curricula

These summaries help identify themes, positive points, problems, sentiment, and recommended follow-up actions.

<!-- Add report/NLP summary screenshot here later. -->

### Reports

The reports area compares workshop outcomes across facilitators, topics, and curricula. It combines workshop participation, feedback, quiz performance, and generated qualitative summaries.

### Curriculum, Topics, and Quizzes

Staff can manage learning content through:

- topics such as AI, robotics, 3D printing, IoT, and laser cutting
- versioned curricula
- curriculum files and material links
- quizzes connected to curricula
- quiz questions and answer options

### Organizations and Facilitators

The app supports partner and staff management:

- organizations, schools, companies, NGOs, and event partners
- facilitator profiles
- facilitator topic assignments and experience levels
- super-admin-only facilitator management

### Equipment and Issue Tracking

Staff can manage FabLab Bus equipment and document workshop-specific issues. Reported issues are kept as history, while equipment status can be resolved back to available.

### Badges

Badges can be created with optional images and assigned to workshops. Participant badge acquisition is intentionally lightweight for the prototype.

### System Logs

Super admins can review system logs for external service activity, cached NLP responses, failures, and diagnostic metadata. Sensitive values such as API keys are redacted.

## Local Setup

Install backend and frontend dependencies:

```bash
composer install
npm install
```

Create the environment file and application key:

```bash
cp .env.example .env
php artisan key:generate
```

Configure PostgreSQL in `.env`, then run migrations and seeders:

```bash
php artisan migrate --seed
```

Start the local development stack:

```bash
composer run dev
```

Or run the pieces separately:

```bash
php artisan serve
npm run dev
php artisan queue:listen --tries=1 --timeout=0
```

Build production assets:

```bash
npm run build
```

Run tests:

```bash
composer test
```

## Seeded Accounts

The database seeder creates demo accounts for local testing.

- Super admin: `superadmin@flow-siegen.de` / `FlowSuper-123`
- Facilitator: `user@flow-siegen.de` / `FlowUser-123`

Additional facilitator demo accounts use `FlowUser-123`.

## Main Screens

- `/login`: staff login
- `/admin/dashboard`: admin/facilitator dashboard
- `/admin/workshops`: workshop management
- `/admin/reports`: facilitator/topic/curriculum reports and NLP summaries
- `/admin/system-logs`: super-admin system logs
- `/workshop`: public tablet workshop experience
- `/participant/login`: participant login
- `/participant/guest`: guest participant entry

## NLP Service Configuration

FLOW Siegen integrates with an external feedback NLP microservice for qualitative analysis.

Environment variables:

```env
FEEDBACK_NLP_BASE_URL=https://nlp.jaddini.me
FEEDBACK_NLP_API_KEY=
FEEDBACK_NLP_MODEL_NAME=feedback-nlp-service
FEEDBACK_NLP_TIMEOUT=90
```

Never commit the API key.

Service details:

- Production base URL: `https://nlp.jaddini.me`
- Health endpoint: `GET /health`
- Readiness endpoint: `GET /ready`
- Analysis endpoints used by the app:
  - `POST /api/v1/workshops/analyze`
  - `POST /api/v1/facilitators/analyze`
  - `POST /api/v1/aggregate/analyze`
- Authentication: `X-API-Key`

## Technical Overview

### Tech Stack

- PHP `^8.3`
- Laravel `^13.0`
- Laravel Breeze authentication
- Inertia.js `^2.0`
- Vue 3 Composition API
- Tailwind CSS
- Ziggy route helpers
- PostgreSQL target database
- Vite frontend build

### Main Data Areas

The database is built from Laravel migrations under `database/migrations` and targets PostgreSQL-compatible SQL.

- Staff users, roles, facilitator profiles, and topic assignments
- Organizations and workshops
- Participants and workshop attendance/status
- Curricula, topics, quizzes, questions, and answers
- Feedback questions, participant feedback, and dynamic answers
- Equipment and workshop equipment issues
- Badges and participant workshop badges
- Live workshop sessions
- NLP analyses
- System logs

For the full table and relationship reference, see `DATABASE_SCHEMA.md`.

### Main Services

- `DashboardMetricsService`: builds dashboard KPIs, activity charts, educational impact, feedback intelligence, map points, and equipment signals.
- `WorkshopSummaryNlpService`: sends feedback and report context to the NLP service, stores/caches summaries, and clears related cached summaries when source data changes.
- `SystemLogService`: records started/success/failed/cached operations with sensitive values redacted.

## Development Notes

- Keep controllers thin and move reusable logic into services.
- Use Inertia/Vue pages under `resources/js/Pages`.
- Use reusable Vue components under `resources/js/Components`.
- Every Inertia page in `resources/js/Pages` must set a browser title with `<Head title="Page Title" />`.
- Keep migrations PostgreSQL-compatible.
- Keep raw qualitative feedback unchanged and store NLP output separately in `llm_analyses`.
- Use `system_logs` for external NLP operations and sensitive operational diagnostics.
