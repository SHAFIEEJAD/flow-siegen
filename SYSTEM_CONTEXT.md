# FLOW Siegen System Context

FLOW Siegen is a Laravel-based research prototype for managing and evaluating Mobile FabLab Bus workshops.

The system supports:
- workshop planning and documentation
- organization and partner management
- participant registration and attendance tracking
- facilitator assignment and reflection
- curriculum, topic, and version tracking
- quiz-based learning assessment
- participant feedback
- dynamic/custom feedback questions
- equipment usage and issue reporting
- optional loose badge tracking
- future LLM-based qualitative feedback analysis

## Main Goal

The system is a digital-shadow / digital-twin-oriented prototype for Mobile FabLab workshops.

It should transform scattered workshop data into structured indicators for:
- short-term workshop evaluation
- long-term curriculum improvement
- bottleneck and barrier detection
- equipment/logistics issue tracking
- qualitative feedback summarization
- future semantic analysis using embeddings

## Tech Stack

Backend:
- Laravel
- PostgreSQL

Frontend:
- Laravel Breeze
- Inertia.js
- Vue 3
- Tailwind CSS

Development:
- VS Code
- Codex extension
- Docker local environment

Future AI/NLP:
- Local LLM through Ollama or similar
- PostgreSQL pgvector for embeddings
- structured JSON extraction from qualitative feedback
- long-term summarization and theme detection

## User Roles

Primary system users:
- Admin: manages workshops, organizations, curricula, users, equipment, questions, quizzes, and reports.
- Facilitator: participates in workshops, submits reflections, reports equipment issues, and views relevant workshop data.
- Participant: attends workshops, submits feedback, takes quizzes, and may optionally receive badges.

## Architecture

The system uses Laravel as a monolith with Inertia/Vue pages.

Rules:
- Do not build a separate REST API unless explicitly needed.
- Controllers return Inertia pages.
- Vue pages live in `resources/js/Pages`.
- Reusable Vue components live in `resources/js/Components`.
- Business logic should be moved to service classes when it becomes non-trivial.
- Validation should use FormRequest classes for larger forms.
- PostgreSQL is the only target database.

## MVP Scope

The first working version should include:
- authentication
- workshop CRUD
- organization CRUD
- participant CRUD
- attendance tracking
- curriculum/topic management
- facilitator assignment
- feedback collection
- equipment tracking
- basic dashboard statistics

Later features:
- quiz system
- dynamic feedback questions
- badge tracking
- LLM feedback analysis
- pgvector semantic search