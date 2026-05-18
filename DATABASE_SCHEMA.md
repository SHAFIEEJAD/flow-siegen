# FLOW Siegen Database Schema

Source: ERD page 1 from `FLOW System.drawio (8).pdf`.

## Technology Notes

- Database: PostgreSQL
- Backend: Laravel
- Frontend: Inertia + Vue + Tailwind
- Naming style: Laravel-friendly snake_case table names
- Use timestamps on most tables unless explicitly unnecessary.
- Use foreign keys where possible.
- Some fields such as counts can be treated as cached/reporting values, not source of truth.

---

## users

Represents admins and facilitators.

Fields:
- id
- first_name
- last_name
- email
- phone
- type
- joining_date
- topics
- languages
- experience_level
- is_active
- created_at
- updated_at

Notes:
- `topics` may later be replaced by `facilitator_topic`.
- `languages` can stay as text/JSON for prototype simplicity.

---

## organizations

Represents schools, companies, NGOs, associations, or event partners.

Fields:
- id
- name
- type
- address
- location
- contact_person_name
- contact_person_email
- contact_person_phone
- phone
- email
- created_by → users.id
- created_at
- updated_at

Relationships:
- organization has many workshops
- organization belongs to creator user

---

## workshops

Represents one bus workshop, demo event, or activity.

Fields:
- id
- organization_id → organizations.id
- group_type_id
- related_workshop_id → workshops.id, nullable
- status (closed, open, ongoing, finished)
- title
- description
- workshop_location
- latitude, nullable
- longitude, nullable
- workshop_date
- starting_time
- ending_time
- is_dynamic_feedback
- expected_participants_count
- actual_participants_count
- received_feedback_count
- indoor_or_outdoor
- power_available
- toilet_available
- wifi_available
- weather_condition
- bus_parking_condition
- created_by → users.id
- created_at
- updated_at

Relationships:
- workshop belongs to organization
- workshop belongs to creator user
- workshop may belong to related workshop
- workshop has many workshop participants
- workshop belongs to many participants through workshop_participants
- workshop belongs to many facilitators through workshop_facilitator
- workshop belongs to many topics through workshop_topic
- workshop belongs to many curricula through workshop_curriculum
- workshop has many participant feedback records
- workshop has many quiz attempts
- workshop belongs to many equipment through workshop_equipment
- workshop belongs to many badges through workshop_badge
- workshop belongs to many feedback questions through workshop_feedback_question

---

## workshop_topic

Associative table between workshops and topics.

Fields:
- id
- workshop_id → workshops.id
- topic_id → topics.id
- created_at
- updated_at

Constraints:
- unique workshop_id + topic_id

Relationships:
- belongs to workshop
- belongs to topic

---

## participants

Represents learners/workshop participants.

Fields:
- id
- username
- email
- password
- email_confirmed
- age
- occupation
- highest_education
- is_student
- school_type
- source_workshop_id → workshops.id, nullable
- created_at
- updated_at

Relationships:
- participant may belong to source workshop
- participant belongs to many workshops through workshop_participants
- participant has many feedback records
- participant has many quiz attempts
- participant has many participant answers through quiz attempts
- participant may receive workshop badges through participant_workshop_badge

---

## workshop_participants

Associative table between participants and workshops.

Fields:
- id
- participant_id → participants.id
- workshop_id → workshops.id
- attendance_status
- created_at
- updated_at

Constraints:
- unique participant_id + workshop_id

Relationships:
- belongs to participant
- belongs to workshop

---

## curricula

Represents a versioned learning unit or learning material package.

Fields:
- id
- title
- description
- target_age_min
- target_age_max
- material_type
- material_link
- difficulty_level
- estimated_duration
- is_pre_workshop
- is_post_workshop
- version
- created_by → users.id
- created_at
- updated_at

Notes:
- Changing the learning material means creating a new curriculum version.
- The system evaluates curricula, not individual material files.

Relationships:
- curriculum belongs to creator user
- curriculum belongs to many topics through curriculum_topic
- curriculum belongs to many workshops through workshop_curriculum
- curriculum has many quizzes

---

## topics

Represents learning themes such as 3D printing, AI, laser cutting, IoT, microcontrollers.

Fields:
- id
- title
- description
- created_by → users.id
- created_at
- updated_at

Relationships:
- topic belongs to creator user
- topic belongs to many curricula through curriculum_topic
- topic belongs to many facilitators through facilitator_topic

---

## workshop_facilitator

Associative table between workshops and facilitators.

Fields:
- id
- workshop_id → workshops.id
- facilitator_id → users.id
- role_in_workshop
- facilitator_reflection
- created_at
- updated_at

Constraints:
- unique workshop_id + facilitator_id, unless multiple roles per facilitator are allowed

Relationships:
- belongs to workshop
- belongs to facilitator user

---

## facilitator_topic

Associative table between facilitator users and topics.

Fields:
- id
- facilitator_id → users.id
- topic_id → topics.id
- experience_level
- created_at
- updated_at

Constraints:
- unique facilitator_id + topic_id

Relationships:
- belongs to facilitator user
- belongs to topic

---

## curriculum_topic

Associative table between curricula and topics.

Fields:
- id
- curriculum_id → curricula.id
- topic_id → topics.id
- created_at
- updated_at

Constraints:
- unique curriculum_id + topic_id

Relationships:
- belongs to curriculum
- belongs to topic

---

## workshop_curriculum

Associative table between workshops and curricula.

Fields:
- id
- workshop_id → workshops.id
- curriculum_id → curricula.id
- created_at
- updated_at

Constraints:
- unique workshop_id + curriculum_id

Relationships:
- belongs to workshop
- belongs to curriculum

---

## badges

Represents reusable badge definitions.

Fields:
- id
- title
- description
- is_workshop_badge
- points
- created_by → users.id
- created_at
- updated_at

Relationships:
- badge belongs to creator user
- badge belongs to many workshops through workshop_badge

---

## workshop_badge

Associative table between workshops and badges.

Fields:
- id
- workshop_id → workshops.id
- badge_id → badges.id
- guid
- created_at
- updated_at

Relationships:
- belongs to workshop
- belongs to badge
- has many participant_workshop_badge records

---

## participant_workshop_badge

Loose optional badge acquisition table.

Fields:
- id
- participant_id → participants.id
- workshop_badge_id → workshop_badge.id
- created_at
- updated_at

Notes:
- Badge acquisition is optional and intentionally loose.
- The system should not require every workshop or participant to use badges.

Relationships:
- belongs to participant
- belongs to workshop_badge

---

## participant_feedback

Stores participant feedback for workshops.

Fields:
- id
- workshop_id → workshops.id
- participant_id → participants.id
- is_dynamic
- rating_overall
- rating_clarity
- rating_fun
- rating_pacing
- rating_difficulty
- rating_facilitator
- written_feedback
- created_at
- updated_at

Relationships:
- belongs to workshop
- belongs to participant
- has many feedback_dynamic_answers

---

## feedback_questions

Stores reusable dynamic feedback questions.

Fields:
- id
- title
- description
- is_boolean
- is_range
- is_text
- range_max
- range_min
- created_by → users.id
- created_at
- updated_at

Relationships:
- feedback question belongs to creator user
- feedback question belongs to many workshops through workshop_feedback_question
- feedback question has many dynamic answers

---

## workshop_feedback_questions

Associative table between workshops and dynamic feedback questions.

Fields:
- id
- workshop_id → workshops.id
- fb_question_id → feedback_questions.id
- created_at
- updated_at

Constraints:
- unique workshop_id + fb_question_id

Relationships:
- belongs to workshop
- belongs to feedback question

---

## feedback_dynamic_answers

Stores answers to dynamic feedback questions.

Fields:
- id
- participant_fb_id → participant_feedback.id
- fb_question_id → feedback_questions.id
- is_boolean
- is_range
- is_text
- answer_boolean
- answer_numeric
- answer_text
- created_at
- updated_at

Relationships:
- belongs to participant_feedback
- belongs to feedback_question

---

## quizzes

Represents quizzes connected to curricula.

Fields:
- id
- curriculum_id → curricula.id
- title
- description
- quiz_type
- min_score
- max_score
- created_by → users.id
- created_at
- updated_at

Relationships:
- quiz belongs to curriculum
- quiz belongs to creator user
- quiz has many questions
- quiz has many quiz attempts

Notes:
- Quizzes may be used during workshops or online materials.
- Do not force quiz attempts to depend on workshop_participants.

---

## questions

Stores quiz questions.

Fields:
- id
- quiz_id → quizzes.id
- question_text
- question_type
- points
- order_index
- created_at
- updated_at

Relationships:
- question belongs to quiz
- question has many answer options
- question has many participant answers

---

## answer_options

Stores possible answers for quiz questions.

Fields:
- id
- question_id → questions.id
- option_text
- is_correct
- order_index
- created_at
- updated_at

Relationships:
- answer option belongs to question
- answer option may be selected by many participant answers

---

## quiz_attempts

Stores participant quiz attempts.

Fields:
- id
- quiz_id → quizzes.id
- participant_id → participants.id
- workshop_id → workshops.id, nullable
- started_at
- submitted_at
- score
- created_at
- updated_at

Relationships:
- quiz attempt belongs to quiz
- quiz attempt belongs to participant
- quiz attempt may belong to workshop
- quiz attempt has many participant answers

Notes:
- `workshop_id` is nullable because quizzes may also be used for online materials.

---

## participant_answers

Stores participant answers within quiz attempts.

Fields:
- id
- attempt_id → quiz_attempts.id
- question_id → questions.id
- answer_option_id → answer_options.id, nullable
- answer_text
- is_correct
- points_awarded
- created_at
- updated_at

Relationships:
- participant answer belongs to quiz attempt
- participant answer belongs to question
- participant answer may belong to answer option

---

## equipment

Represents bus equipment, tools, and devices.

Fields:
- id
- name
- type
- model
- status
- location
- last_maintenance_date
- notes
- created_at
- updated_at

Relationships:
- equipment belongs to many workshops through workshop_equipment

Notes:
- Dashboard issue reports set `equipment.status` to `unavailable`.
- Resolving a dashboard issue sets `equipment.status` back to `available` while leaving the `workshop_equipment` issue record intact for history.

---

## workshop_equipment

Associative table between workshops and equipment.

Fields:
- id
- workshop_id → workshops.id
- equipment_id → equipment.id
- issue_reported
- notes
- reported_by → users.id, nullable
- created_at
- updated_at

Relationships:
- belongs to workshop
- belongs to equipment
- belongs to reporting user

---

## Future Table: llm_analyses

Planned for qualitative feedback intelligence.

Fields:
- id
- source_type
- source_id
- model_name
- sentiment
- summary
- themes_json
- problems_json
- positive_points_json
- recommended_action
- embedding vector
- processed_at
- created_at
- updated_at

Notes:
- Raw feedback remains unchanged.
- LLM output is stored separately.
- pgvector may be used for semantic search and long-term clustering.
