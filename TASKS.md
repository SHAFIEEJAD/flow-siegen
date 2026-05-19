# FLOW Siegen Tasks

Use this file as the lightweight implementation tracker for the prototype. Keep it synced with `README.md`, `SYSTEM_CONTEXT.md`, `DATABASE_SCHEMA.md`, and `AGENTS.md`.

## Completed

- [x] Create PostgreSQL-compatible migrations for core Laravel tables
- [x] Add staff profile fields and role typing
- [x] Create workshop, organization, participant, and facilitator assignment schema
- [x] Create curriculum, topic, and relationship schema
- [x] Create badge schema and badge image support
- [x] Create feedback, dynamic feedback question, and dynamic answer schema
- [x] Create quiz, question, answer option, attempt, and participant answer schema
- [x] Create equipment and workshop equipment issue schema
- [x] Add workshop topics, workshop quizzes, and live session schema
- [x] Add workshop coordinates and status fields
- [x] Add `llm_analyses.result_json`
- [x] Add `system_logs` for external service and operational logging
- [x] Create models and Eloquent relationships for the workshop domain
- [x] Install Laravel Breeze with Inertia/Vue authentication
- [x] Staff authentication for super admins and facilitators
- [x] Seed default super admin and facilitator accounts
- [x] Participant authentication guard
- [x] Guest participant entry flow
- [x] Responsive admin sidebar navigation
- [x] Admin/facilitator dashboard with metrics service
- [x] Super-admin-only facilitator management
- [x] Staff roles for super admins and facilitators
- [x] Facilitator profile fields and topic assignment
- [x] Topic seeder with starter workshop topics
- [x] Topic CRUD pages and routes
- [x] Organization CRUD
- [x] Workshop CRUD with related entities and live-session data
- [x] Curriculum CRUD with topic assignments and file upload fields
- [x] Feedback question CRUD
- [x] Quiz CRUD
- [x] Question and answer option management
- [x] Equipment CRUD
- [x] Equipment issue reporting and resolution
- [x] Badge CRUD
- [x] Participant overview
- [x] Public `/workshop` tablet interface
- [x] Workshop live controls for opening/closing workshop, quizzes, and feedback
- [x] Quiz answer saving and quiz completion
- [x] Static and dynamic feedback submission
- [x] Reports for facilitators, topics, and curricula
- [x] External feedback NLP service integration
- [x] Cached workshop/facilitator/topic/curriculum summaries
- [x] System log listing for super admins
- [x] Demo seeders for topics, curricula, organizations, equipment, badges, feedback questions, quizzes, workshops, and participant submissions
- [x] Documentation refresh for the current app scope

## In Progress

- [ ] Prototype hardening and UI polish across admin/tablet/participant screens

## Next

- [ ] Add focused feature tests for workshop live session state transitions
- [ ] Add focused feature tests for tablet quiz and feedback submission
- [ ] Improve attendance workflow beyond basic `workshop_participants.attendance_status`
- [ ] Expand participant self-service pages beyond placeholders
- [ ] Add background job support for bulk NLP summary generation
- [ ] Add clearer admin error states when the NLP service is unavailable

## Backlog

- [ ] Add export/download support for reports
- [ ] Add richer filtering to dashboard and reports
- [ ] Add semantic search/embedding experiments after the prototype stabilizes
- [ ] Add finer-grained authorization policies
- [ ] Add audit events for more admin CRUD actions
- [ ] Add production deployment checklist
