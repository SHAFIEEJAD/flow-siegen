# FLOW Siegen Database Schema

This file documents the current Laravel migrations and Eloquent model surface. PostgreSQL is the target database.

## Migration Map

- `0001_01_01_000000_create_users_table.php`: Laravel users, password reset tokens, sessions.
- `0001_01_01_000001_create_cache_table.php`: cache and cache locks.
- `0001_01_01_000002_create_jobs_table.php`: jobs, job batches, failed jobs.
- `2026_05_05_000000_add_profile_fields_to_users_table.php`: staff profile and role fields.
- `2026_05_05_000010_create_workshop_core_tables.php`: organizations, workshops, participants, workshop participants, workshop facilitators.
- `2026_05_05_000020_create_curriculum_and_topic_tables.php`: curricula, topics, facilitator-topic, curriculum-topic, workshop-curriculum.
- `2026_05_05_000030_create_badge_tables.php`: badges, workshop badges, participant workshop badges.
- `2026_05_05_000040_create_feedback_tables.php`: participant feedback, feedback questions, workshop feedback questions, dynamic answers.
- `2026_05_05_000050_create_quiz_tables.php`: quizzes, questions, answer options, quiz attempts, participant answers.
- `2026_05_05_000060_create_equipment_tables.php`: equipment and workshop equipment.
- `2026_05_05_000070_create_llm_analyses_table.php`: NLP/LLM summary records.
- `2026_05_06_000000_add_image_path_to_badges_table.php`: badge image path.
- `2026_05_06_000010_add_file_storage_fields_to_curricula_table.php`: curriculum file path and file-based flag.
- `2026_05_07_000000_create_workshop_topic_table.php`: workshop-topic pivot.
- `2026_05_07_000100_create_workshop_quiz_live_tables.php`: workshop-quiz pivot and live sessions.
- `2026_05_07_000110_add_submitted_at_to_participant_feedback_table.php`: feedback submission timestamp.
- `2026_05_12_000000_add_coordinates_to_workshops_table.php`: workshop latitude and longitude.
- `2026_05_16_000000_add_status_to_workshops_table.php`: workshop lifecycle status.
- `2026_05_17_000000_add_result_json_to_llm_analyses_table.php`: raw structured NLP result JSON.
- `2026_05_19_000000_create_system_logs_table.php`: redacted operational logs.

## Core Laravel Tables

### users

Staff user table for super admins and facilitators.

Fields:

- `id`
- `name`
- `first_name`, nullable
- `last_name`, nullable
- `email`, unique
- `email_verified_at`, nullable
- `password`
- `phone`, nullable
- `type`, default `facilitator`
- `joining_date`, nullable
- `topics`, JSON nullable
- `languages`, JSON nullable
- `experience_level`, nullable
- `is_active`, default true
- `remember_token`
- `created_at`, `updated_at`

Role constants:

- `super_admin`
- `facilitator`

Relationships:

- creates organizations, workshops, topics, curricula, badges, feedback questions, and quizzes
- facilitates workshops through `workshop_facilitator`
- belongs to topics through `facilitator_topic`
- reports workshop equipment issues through `workshop_equipment.reported_by`
- owns system logs through `system_logs.user_id`

### password_reset_tokens, sessions, cache, cache_locks, jobs, job_batches, failed_jobs

Standard Laravel infrastructure tables.

## Workshop Planning

### organizations

Represents schools, companies, NGOs, associations, or event partners.

Fields:

- `id`
- `name`
- `type`, nullable
- `address`, nullable
- `location`, nullable
- `contact_person_name`, nullable
- `contact_person_email`, nullable
- `contact_person_phone`, nullable
- `phone`, nullable
- `email`, nullable
- `created_by` -> `users.id`, nullable, null on delete
- `created_at`, `updated_at`

Relationships:

- has many workshops
- belongs to creator user

### workshops

Represents one bus workshop, demo event, or activity.

Fields:

- `id`
- `organization_id` -> `organizations.id`, cascade on delete
- `group_type_id`, nullable indexed
- `related_workshop_id` -> `workshops.id`, nullable, null on delete
- `status`, default `closed`, indexed
- `title`
- `description`, nullable
- `workshop_location`, nullable
- `latitude`, decimal nullable
- `longitude`, decimal nullable
- `workshop_date`, nullable
- `starting_time`, nullable
- `ending_time`, nullable
- `is_dynamic_feedback`, default false
- `expected_participants_count`, nullable
- `actual_participants_count`, default 0
- `received_feedback_count`, default 0
- `indoor_or_outdoor`, nullable
- `power_available`, default false
- `toilet_available`, default false
- `wifi_available`, default false
- `weather_condition`, nullable
- `bus_parking_condition`, nullable
- `created_by` -> `users.id`, nullable, null on delete
- `created_at`, `updated_at`

Status constants:

- `closed`
- `open`
- `ongoing`
- `finished`

Relationships:

- belongs to organization and creator
- may belong to a related workshop
- has many follow-up workshops
- has many workshop participants and belongs to many participants
- has many workshop facilitators and belongs to many facilitator users
- belongs to many topics, curricula, quizzes, equipment, badges, and feedback questions
- has one live session
- has many participant feedback records and quiz attempts
- has many NLP analyses where `source_type = workshop`

### participants

Represents learners/workshop participants.

Fields:

- `id`
- `username`, unique
- `email`, nullable unique
- `password`, nullable
- `email_confirmed`, default false
- `age`, nullable
- `occupation`, nullable
- `highest_education`, nullable
- `is_student`, default false
- `school_type`, nullable
- `source_workshop_id` -> `workshops.id`, nullable, null on delete
- `created_at`, `updated_at`

Relationships:

- may belong to source workshop
- belongs to many workshops through `workshop_participants`
- has many workshop participant rows
- has many feedback records
- has many quiz attempts
- has many participant answers through quiz attempts
- has many participant workshop badges

### workshop_participants

Associative table between participants and workshops.

Fields:

- `id`
- `participant_id` -> `participants.id`, cascade on delete
- `workshop_id` -> `workshops.id`, cascade on delete
- `attendance_status`, default `registered`
- `created_at`, `updated_at`

Constraints:

- unique `participant_id` + `workshop_id`

### workshop_facilitator

Associative table between workshops and facilitator users.

Fields:

- `id`
- `workshop_id` -> `workshops.id`, cascade on delete
- `facilitator_id` -> `users.id`, cascade on delete
- `role_in_workshop`, nullable
- `facilitator_reflection`, nullable
- `created_at`, `updated_at`

Constraints:

- unique `workshop_id` + `facilitator_id`

## Learning Content

### curricula

Represents a versioned learning unit or learning material package.

Fields:

- `id`
- `title`
- `description`, nullable
- `target_age_min`, nullable
- `target_age_max`, nullable
- `material_type`, nullable
- `material_link`, nullable
- `file_path`, nullable
- `is_file_based`, default false
- `difficulty_level`, nullable
- `estimated_duration`, nullable
- `is_pre_workshop`, default false
- `is_post_workshop`, default false
- `version`, default `1.0`
- `created_by` -> `users.id`, nullable, null on delete
- `created_at`, `updated_at`

Relationships:

- belongs to creator user
- belongs to many topics through `curriculum_topic`
- belongs to many workshops through `workshop_curriculum`
- has many quizzes
- has many NLP analyses where `source_type = curriculum`

### topics

Represents learning themes such as 3D printing, AI, laser cutting, IoT, and microcontrollers.

Fields:

- `id`
- `title`
- `description`, nullable
- `created_by` -> `users.id`, nullable, null on delete
- `created_at`, `updated_at`

Relationships:

- belongs to creator user
- belongs to many curricula through `curriculum_topic`
- belongs to many facilitators through `facilitator_topic`
- belongs to many workshops through `workshop_topic`
- has many NLP analyses where `source_type = topic`

### facilitator_topic

Associative table between facilitator users and topics.

Fields:

- `id`
- `facilitator_id` -> `users.id`, cascade on delete
- `topic_id` -> `topics.id`, cascade on delete
- `experience_level`, nullable
- `created_at`, `updated_at`

Constraints:

- unique `facilitator_id` + `topic_id`

### curriculum_topic

Associative table between curricula and topics.

Fields:

- `id`
- `curriculum_id` -> `curricula.id`, cascade on delete
- `topic_id` -> `topics.id`, cascade on delete
- `created_at`, `updated_at`

Constraints:

- unique `curriculum_id` + `topic_id`

### workshop_curriculum

Associative table between workshops and curricula.

Fields:

- `id`
- `workshop_id` -> `workshops.id`, cascade on delete
- `curriculum_id` -> `curricula.id`, cascade on delete
- `created_at`, `updated_at`

Constraints:

- unique `workshop_id` + `curriculum_id`

### workshop_topic

Associative table between workshops and topics.

Fields:

- `id`
- `workshop_id` -> `workshops.id`, cascade on delete
- `topic_id` -> `topics.id`, cascade on delete
- `created_at`, `updated_at`

Constraints:

- unique `workshop_id` + `topic_id`

## Badges

### badges

Reusable badge definitions.

Fields:

- `id`
- `title`
- `description`, nullable
- `image_path`, nullable
- `is_workshop_badge`, default false
- `points`, default 0
- `created_by` -> `users.id`, nullable, null on delete
- `created_at`, `updated_at`

Relationships:

- belongs to creator user
- belongs to many workshops through `workshop_badge`

### workshop_badge

Associative table between workshops and badges.

Fields:

- `id`
- `workshop_id` -> `workshops.id`, cascade on delete
- `badge_id` -> `badges.id`, cascade on delete
- `guid`, UUID unique
- `created_at`, `updated_at`

Constraints:

- unique `workshop_id` + `badge_id`

### participant_workshop_badge

Optional badge acquisition table.

Fields:

- `id`
- `participant_id` -> `participants.id`, cascade on delete
- `workshop_badge_id` -> `workshop_badge.id`, cascade on delete
- `created_at`, `updated_at`

Constraints:

- unique `participant_id` + `workshop_badge_id`

## Feedback

### participant_feedback

Stores static and dynamic participant feedback for workshops.

Fields:

- `id`
- `workshop_id` -> `workshops.id`, cascade on delete
- `participant_id` -> `participants.id`, cascade on delete
- `is_dynamic`, default false
- `rating_overall`, nullable
- `rating_clarity`, nullable
- `rating_fun`, nullable
- `rating_pacing`, nullable
- `rating_difficulty`, nullable
- `rating_facilitator`, nullable
- `written_feedback`, nullable
- `submitted_at`, nullable
- `created_at`, `updated_at`

Relationships:

- belongs to workshop
- belongs to participant
- has many dynamic answers

### feedback_questions

Reusable dynamic feedback questions.

Fields:

- `id`
- `title`
- `description`, nullable
- `is_boolean`, default false
- `is_range`, default false
- `is_text`, default false
- `range_max`, nullable
- `range_min`, nullable
- `created_by` -> `users.id`, nullable, null on delete
- `created_at`, `updated_at`

Relationships:

- belongs to creator user
- belongs to many workshops through `workshop_feedback_questions`
- has many dynamic answers

### workshop_feedback_questions

Associative table between workshops and dynamic feedback questions.

Fields:

- `id`
- `workshop_id` -> `workshops.id`, cascade on delete
- `fb_question_id` -> `feedback_questions.id`, cascade on delete
- `created_at`, `updated_at`

Constraints:

- unique `workshop_id` + `fb_question_id`

### feedback_dynamic_answers

Stores answers to dynamic feedback questions.

Fields:

- `id`
- `participant_fb_id` -> `participant_feedback.id`, cascade on delete
- `fb_question_id` -> `feedback_questions.id`, cascade on delete
- `is_boolean`, default false
- `is_range`, default false
- `is_text`, default false
- `answer_boolean`, nullable
- `answer_numeric`, nullable
- `answer_text`, nullable
- `created_at`, `updated_at`

## Quizzes

### quizzes

Represents quizzes connected to curricula.

Fields:

- `id`
- `curriculum_id` -> `curricula.id`, cascade on delete
- `title`
- `description`, nullable
- `quiz_type`, nullable
- `min_score`, decimal nullable
- `max_score`, decimal nullable
- `created_by` -> `users.id`, nullable, null on delete
- `created_at`, `updated_at`

Relationships:

- belongs to curriculum
- belongs to creator user
- has many questions and attempts
- belongs to many workshops through `workshop_quiz`

### questions

Stores quiz questions.

Fields:

- `id`
- `quiz_id` -> `quizzes.id`, cascade on delete
- `question_text`
- `question_type`
- `points`, decimal default 0
- `order_index`, default 0
- `created_at`, `updated_at`

Relationships:

- belongs to quiz
- has many answer options
- has many participant answers

### answer_options

Stores possible answers for quiz questions.

Fields:

- `id`
- `question_id` -> `questions.id`, cascade on delete
- `option_text`
- `is_correct`, default false
- `order_index`, default 0
- `created_at`, `updated_at`

### quiz_attempts

Stores participant quiz attempts.

Fields:

- `id`
- `quiz_id` -> `quizzes.id`, cascade on delete
- `participant_id` -> `participants.id`, cascade on delete
- `workshop_id` -> `workshops.id`, nullable, null on delete
- `started_at`, nullable
- `submitted_at`, nullable
- `score`, decimal nullable
- `created_at`, `updated_at`

### participant_answers

Stores participant answers within quiz attempts.

Fields:

- `id`
- `attempt_id` -> `quiz_attempts.id`, cascade on delete
- `question_id` -> `questions.id`, cascade on delete
- `answer_option_id` -> `answer_options.id`, nullable, null on delete
- `answer_text`, nullable
- `is_correct`, nullable
- `points_awarded`, decimal nullable
- `created_at`, `updated_at`

### workshop_quiz

Associative table between workshops and quizzes.

Fields:

- `id`
- `workshop_id` -> `workshops.id`, cascade on delete
- `quiz_id` -> `quizzes.id`, cascade on delete
- `created_at`, `updated_at`

Constraints:

- unique `workshop_id` + `quiz_id`

## Live Workshop Sessions

### workshop_live_sessions

Stores current live state for a workshop/tablet session.

Fields:

- `id`
- `workshop_id` -> `workshops.id`, unique, cascade on delete
- `active_quiz_id` -> `quizzes.id`, nullable, null on delete
- `status`, default `waiting`
- `is_feedback_open`, default false
- `quiz_started_at`, nullable
- `quiz_ended_at`, nullable
- `feedback_opened_at`, nullable
- `updated_by` -> `users.id`, nullable, null on delete
- `created_at`, `updated_at`

Status constants:

- `waiting`
- `quiz_active`
- `quiz_ended`

## Equipment

### equipment

Represents bus equipment, tools, and devices.

Fields:

- `id`
- `name`
- `type`, nullable
- `model`, nullable
- `status`, default `available`
- `location`, nullable
- `last_maintenance_date`, nullable
- `notes`, nullable
- `created_at`, `updated_at`

Relationships:

- belongs to many workshops through `workshop_equipment`
- has many workshop equipment issue/assignment rows

### workshop_equipment

Associative table between workshops and equipment, also used for issue history.

Fields:

- `id`
- `workshop_id` -> `workshops.id`, cascade on delete
- `equipment_id` -> `equipment.id`, cascade on delete
- `issue_reported`, default false
- `notes`, nullable
- `reported_by` -> `users.id`, nullable, null on delete
- `created_at`, `updated_at`

Constraints:

- unique `workshop_id` + `equipment_id`

Notes:

- Reporting an issue sets `issue_reported = true` on the workshop-equipment row and can set equipment status to unavailable.
- Resolving an issue restores equipment availability while preserving the workshop-equipment history row.

## NLP and Operations

### llm_analyses

Stores derived NLP/LLM summaries separately from source data.

Fields:

- `id`
- `source_type`
- `source_id`
- `model_name`
- `sentiment`, nullable
- `summary`, nullable
- `themes_json`, JSON nullable
- `problems_json`, JSON nullable
- `positive_points_json`, JSON nullable
- `recommended_action`, nullable
- `result_json`, JSONB nullable
- `processed_at`, nullable
- `created_at`, `updated_at`

Indexes:

- `source_type` + `source_id`

Current source types:

- `workshop`
- `facilitator`
- `topic`
- `curriculum`

### system_logs

Stores redacted operational logs for external services and diagnostics.

Fields:

- `id`
- `action`, indexed
- `status`, indexed
- `user_id` -> `users.id`, nullable, null on delete
- `source_type`, nullable
- `source_id`, nullable
- `request_json`, JSONB nullable
- `response_json`, JSONB nullable
- `error_message`, nullable
- `error_json`, JSONB nullable
- `metadata_json`, JSONB nullable
- `duration_ms`, nullable
- `created_at`, `updated_at`

Indexes:

- `source_type` + `source_id`
- `created_at`

Status constants:

- `started`
- `success`
- `failed`
- `cached`

## Model Inventory

Implemented Eloquent models:

- `AnswerOption`
- `Badge`
- `Curriculum`
- `CurriculumTopic`
- `Equipment`
- `FacilitatorTopic`
- `FeedbackDynamicAnswer`
- `FeedbackQuestion`
- `LlmAnalysis`
- `Organization`
- `Participant`
- `ParticipantAnswer`
- `ParticipantFeedback`
- `ParticipantWorkshopBadge`
- `Question`
- `Quiz`
- `QuizAttempt`
- `SystemLog`
- `Topic`
- `User`
- `Workshop`
- `WorkshopBadge`
- `WorkshopCurriculum`
- `WorkshopEquipment`
- `WorkshopFacilitator`
- `WorkshopFeedbackQuestion`
- `WorkshopLiveSession`
- `WorkshopParticipant`
- `WorkshopTopic`

## Schema Rules for Future Changes

- Keep migrations PostgreSQL-compatible.
- Use foreign keys and indexes where they support real queries.
- Keep optional workshop data nullable.
- Store source-of-truth records separately from generated summaries.
- Use JSONB for new structured NLP/log payloads.
- Do not overwrite raw feedback when adding NLP features.
- Update this file whenever migrations, relationships, or model responsibilities change.
