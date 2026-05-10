<?php

namespace Database\Seeders;

use App\Models\FeedbackQuestion;
use App\Models\Participant;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ParticipantSubmissionSeeder extends Seeder
{
    /**
     * Seed realistic participant attendance, quiz attempts, and qualitative feedback for NLP prototyping.
     */
    public function run(): void
    {
        $feedbackQuestions = FeedbackQuestion::query()->orderBy('id')->get();

        Workshop::query()
            ->whereIn('title', collect($this->workshopProfiles())->pluck('title'))
            ->with(['quizzes.questions.answerOptions', 'participantFeedback', 'quizAttempts'])
            ->get()
            ->sortBy(fn (Workshop $workshop) => array_search($workshop->title, collect($this->workshopProfiles())->pluck('title')->all(), true))
            ->each(function (Workshop $workshop) use ($feedbackQuestions) {
                $profile = collect($this->workshopProfiles())->firstWhere('title', $workshop->title);

                if (! $profile) {
                    return;
                }

                $workshop->feedbackQuestions()->syncWithoutDetaching($feedbackQuestions->pluck('id')->all());
                $workshop->participantFeedback()->delete();
                $workshop->quizAttempts()->delete();

                $participants = $this->seedParticipants($workshop, $profile);

                $participants->each(function (Participant $participant, int $index) use ($workshop, $profile, $feedbackQuestions) {
                    $workshop->quizzes->each(fn ($quiz) => $this->seedQuizAttempt($workshop, $participant, $quiz, $profile, $index));

                    $this->seedFeedback($workshop, $participant, $profile, $feedbackQuestions, $index);
                });

                $workshop->update([
                    'actual_participants_count' => $participants->count(),
                    'received_feedback_count' => $participants->count(),
                ]);

                $this->seedFacilitatorReflections($workshop, $profile);
            });
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return EloquentCollection<int, Participant>
     */
    private function seedParticipants(Workshop $workshop, array $profile): EloquentCollection
    {
        $participants = new EloquentCollection;

        for ($index = 1; $index <= $profile['participants']; $index++) {
            $participant = Participant::updateOrCreate([
                'username' => sprintf('flow-demo-w%02d-p%02d', $profile['number'], $index),
            ], [
                'email' => sprintf('flow-demo-w%02d-p%02d@example.test', $profile['number'], $index),
                'email_confirmed' => true,
                'age' => $this->ages()[$index % count($this->ages())],
                'occupation' => $this->occupations()[$index % count($this->occupations())],
                'highest_education' => $this->educationLevels()[$index % count($this->educationLevels())],
                'is_student' => $index % 4 !== 0,
                'school_type' => $index % 4 !== 0 ? $this->schoolTypes()[$index % count($this->schoolTypes())] : null,
                'source_workshop_id' => $workshop->id,
            ]);

            $workshop->participants()->syncWithoutDetaching([
                $participant->id => ['attendance_status' => 'attended'],
            ]);

            $participants->push($participant);
        }

        return $participants;
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function seedQuizAttempt(Workshop $workshop, Participant $participant, $quiz, array $profile, int $participantIndex): void
    {
        $submittedAt = Carbon::parse($workshop->workshop_date)
            ->setTimeFromTimeString($workshop->ending_time ?? '13:00')
            ->subMinutes(20 - ($participantIndex % 6));

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'participant_id' => $participant->id,
            'workshop_id' => $workshop->id,
            'started_at' => $submittedAt->copy()->subMinutes(18 + ($participantIndex % 5)),
            'submitted_at' => $submittedAt,
            'score' => 0,
        ]);

        $score = 0.0;
        $questions = $quiz->questions->sortBy('order_index')->values();
        $correctQuota = (int) round($questions->count() * $this->performanceRatio($profile, $participantIndex));

        $questions->each(function (Question $question, int $questionIndex) use ($attempt, $profile, $participantIndex, $correctQuota, &$score) {
            $shouldBeCorrect = $questionIndex < $correctQuota;
            $points = (float) $question->points;

            if ($question->question_type === 'text') {
                $awarded = $shouldBeCorrect ? $points : ($profile['base_ratio'] >= 0.6 ? $points / 2 : 0);
                $attempt->participantAnswers()->create([
                    'question_id' => $question->id,
                    'answer_text' => $this->quizTextAnswer($profile, $participantIndex, $shouldBeCorrect),
                    'is_correct' => $awarded >= $points,
                    'points_awarded' => $awarded,
                ]);
                $score += $awarded;

                return;
            }

            $options = $question->answerOptions->sortBy('order_index')->values();
            $correctOptions = $options->where('is_correct', true)->values();
            $selectedOptions = $shouldBeCorrect
                ? $correctOptions
                : $options->where('is_correct', false)->take($question->question_type === 'multiple_choice' ? 2 : 1)->values();

            $selectedOptions->each(function ($option, int $selectedIndex) use ($attempt, $question, $shouldBeCorrect, $points, $correctOptions, &$score) {
                $awarded = $shouldBeCorrect ? $points / max(1, $correctOptions->count()) : 0;

                $attempt->participantAnswers()->create([
                    'question_id' => $question->id,
                    'answer_option_id' => $option->id,
                    'is_correct' => $shouldBeCorrect,
                    'points_awarded' => $awarded,
                ]);

                $score += $awarded;
            });
        });

        $attempt->update(['score' => $score]);
    }

    /**
     * @param  array<string, mixed>  $profile
     * @param  EloquentCollection<int, FeedbackQuestion>  $feedbackQuestions
     */
    private function seedFeedback(Workshop $workshop, Participant $participant, array $profile, EloquentCollection $feedbackQuestions, int $participantIndex): void
    {
        $ratings = $this->ratingsFor($profile, $participantIndex);
        $submittedAt = Carbon::parse($workshop->workshop_date)
            ->setTimeFromTimeString($workshop->ending_time ?? '13:00')
            ->addMinutes(4 + ($participantIndex % 11));

        $feedback = $workshop->participantFeedback()->create([
            'participant_id' => $participant->id,
            'is_dynamic' => true,
            'rating_overall' => $ratings['overall'],
            'rating_clarity' => $ratings['clarity'],
            'rating_fun' => $ratings['fun'],
            'rating_pacing' => $ratings['pacing'],
            'rating_difficulty' => $ratings['difficulty'],
            'rating_facilitator' => $ratings['facilitator'],
            'written_feedback' => $this->writtenFeedback($profile, $participantIndex),
            'submitted_at' => $submittedAt,
        ]);

        $feedbackQuestions->each(function (FeedbackQuestion $question) use ($feedback, $profile, $participantIndex, $ratings) {
            $feedback->dynamicAnswers()->create([
                'fb_question_id' => $question->id,
                'is_boolean' => $question->is_boolean,
                'is_range' => $question->is_range,
                'is_text' => $question->is_text,
                'answer_boolean' => $question->is_boolean ? $this->booleanAnswer($question->title, $profile, $participantIndex) : null,
                'answer_numeric' => $question->is_range ? $this->rangeAnswer($question->title, $ratings) : null,
                'answer_text' => $question->is_text ? $this->dynamicTextAnswer($question->title, $profile, $participantIndex) : null,
            ]);
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function workshopProfiles(): array
    {
        return [
            ['number' => 1, 'title' => 'Intro to 3D Printing at Loehrtor', 'participants' => 18, 'base_ratio' => 0.78, 'label' => 'above average', 'issue' => 'bed leveling drift on two printers', 'positive' => 'the slicer walkthrough made the whole process feel manageable', 'improvement' => 'start with a printed checklist beside each printer'],
            ['number' => 2, 'title' => 'Arduino LED Lab BlueBox', 'participants' => 17, 'base_ratio' => 0.46, 'label' => 'below average', 'issue' => 'USB driver and port selection problems delayed uploads', 'positive' => 'the LED circuit finally clicked after the facilitator drew the current path', 'improvement' => 'prepare laptops and test board drivers before participants arrive'],
            ['number' => 3, 'title' => 'AI Prompting for Study Projects', 'participants' => 20, 'base_ratio' => 0.64, 'label' => 'average', 'issue' => 'Wi-Fi logins and model access were unreliable for several groups', 'positive' => 'prompt templates were useful for study summaries and project planning', 'improvement' => 'bring an offline fallback example set for weak connectivity'],
            ['number' => 4, 'title' => 'Laser Safety Mobile Demo', 'participants' => 16, 'base_ratio' => 0.91, 'label' => 'excellent', 'issue' => 'the ventilation noise made a few safety explanations hard to hear', 'positive' => 'the safety checklist and material examples were very clear', 'improvement' => 'repeat the emergency stop demo once the room is quieter'],
            ['number' => 5, 'title' => '3D Scanning Objects Workshop', 'participants' => 18, 'base_ratio' => 0.55, 'label' => 'below average', 'issue' => 'reflective objects repeatedly caused tracking loss in the scanner app', 'positive' => 'participants understood why lighting and object texture matter', 'improvement' => 'bring matte spray or more non-reflective practice objects'],
            ['number' => 6, 'title' => 'Sustainable Printing Challenge', 'participants' => 19, 'base_ratio' => 0.82, 'label' => 'above average', 'issue' => 'one filament spool was brittle and caused repeated failed first attempts', 'positive' => 'the material waste discussion connected well to the design challenge', 'improvement' => 'label filament age and test a short print before the workshop'],
            ['number' => 7, 'title' => 'Arduino Sensor Data Morning', 'participants' => 21, 'base_ratio' => 0.69, 'label' => 'average', 'issue' => 'sensor readings jumped because jumper wires were loose on several tables', 'positive' => 'data logging made the electronics feel more meaningful than just blinking LEDs', 'improvement' => 'use stronger jumper wires and add a cable-check step'],
            ['number' => 8, 'title' => 'AI Ethics Discussion Lab', 'participants' => 18, 'base_ratio' => 0.88, 'label' => 'excellent', 'issue' => 'the projector contrast was low during the bias example slides', 'positive' => 'case discussions made fairness and privacy concrete', 'improvement' => 'print the scenario cards so small groups can read them independently'],
            ['number' => 9, 'title' => 'Laser Design Workflow Afternoon', 'participants' => 17, 'base_ratio' => 0.72, 'label' => 'above average', 'issue' => 'SVG import units changed for several files and confused the dimensions', 'positive' => 'the test-cut routine helped participants trust their press-fit designs', 'improvement' => 'include a short unit and export settings check before cutting'],
            ['number' => 10, 'title' => 'Scan Cleanup for Printable Models', 'participants' => 19, 'base_ratio' => 0.52, 'label' => 'below average', 'issue' => 'the mesh cleanup software froze when large scans were opened', 'positive' => 'the before-and-after examples made mesh repair goals understandable', 'improvement' => 'use smaller sample files or laptops with more memory for cleanup practice'],
            ['number' => 11, 'title' => 'Arduino Debugging Clinic', 'participants' => 18, 'base_ratio' => 0.74, 'label' => 'above average', 'issue' => 'several breadboards had loose rails that made fixes look random', 'positive' => 'the step-by-step debugging routine helped participants find their own mistakes', 'improvement' => 'mark unreliable breadboards and add a known-good test circuit at each table'],
            ['number' => 12, 'title' => 'Capstone Sprint Bus Day', 'participants' => 22, 'base_ratio' => 0.86, 'label' => 'excellent', 'issue' => 'teams lost time waiting for shared tools during the final build hour', 'positive' => 'combining 3D printing, laser cutting, Arduino, and AI made the project feel realistic', 'improvement' => 'reserve tool slots per team and keep a simple queue visible'],
            ['number' => 13, 'title' => '3D Printing Post Reflection', 'participants' => 16, 'base_ratio' => 0.68, 'label' => 'average', 'issue' => 'some participants could not connect their earlier print failures to slicer settings yet', 'positive' => 'reviewing failed prints made troubleshooting less abstract', 'improvement' => 'show three failure examples with the exact slicer setting that caused them'],
            ['number' => 14, 'title' => 'Arduino Post Assessment Session', 'participants' => 18, 'base_ratio' => 0.57, 'label' => 'below average', 'issue' => 'library version mismatches caused code that worked on one laptop to fail on another', 'positive' => 'the assessment showed which electronics basics need another pass', 'improvement' => 'standardize the Arduino IDE and libraries before assessment sessions'],
            ['number' => 15, 'title' => 'AI Concepts Reflection Circle', 'participants' => 17, 'base_ratio' => 0.76, 'label' => 'above average', 'issue' => 'participants sometimes mixed up hallucination, bias, and privacy risks in discussion', 'positive' => 'the reflection format helped people explain AI limits in their own words', 'improvement' => 'add a small glossary card with examples for each AI risk term'],
            ['number' => 16, 'title' => 'Laser and Arduino Sign Build', 'participants' => 20, 'base_ratio' => 0.62, 'label' => 'average', 'issue' => 'alignment between laser-cut holes and Arduino components was inconsistent', 'positive' => 'building a physical sign made the connection between design files and electronics visible', 'improvement' => 'provide a shared measurement template before teams export their laser files'],
            ['number' => 17, 'title' => 'AI and Fabrication Ideas Lab', 'participants' => 19, 'base_ratio' => 0.83, 'label' => 'above average', 'issue' => 'image and prompt examples loaded slowly when several groups used the network at once', 'positive' => 'AI brainstorming helped teams generate more practical prototype ideas', 'improvement' => 'cache example prompts and images locally before the session starts'],
            ['number' => 18, 'title' => 'Scanning Heritage Objects', 'participants' => 16, 'base_ratio' => 0.49, 'label' => 'below average', 'issue' => 'dark and glossy heritage objects produced missing scan areas for many groups', 'positive' => 'participants understood why object preparation matters for documentation quality', 'improvement' => 'choose practice objects with varied but scan-friendly surfaces before using heritage pieces'],
            ['number' => 19, 'title' => 'Mobile FabLab Open Workshop', 'participants' => 24, 'base_ratio' => 0.59, 'label' => 'average', 'issue' => 'open-station rotation made instructions inconsistent between tables', 'positive' => 'the open format let participants discover which fabrication tool interested them most', 'improvement' => 'use station cards with the same safety and first-step instructions at every table'],
            ['number' => 20, 'title' => 'Advanced Prototype Showcase', 'participants' => 21, 'base_ratio' => 0.93, 'label' => 'excellent', 'issue' => 'large final files were slow to transfer before presentation', 'positive' => 'the showcase pushed teams to explain design decisions and technical tradeoffs clearly', 'improvement' => 'collect final files earlier and keep presentation backups on a local drive'],
        ];
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function performanceRatio(array $profile, int $participantIndex): float
    {
        $offsets = [-0.12, -0.06, 0, 0.05, 0.1, -0.02];

        return max(0.2, min(0.98, $profile['base_ratio'] + $offsets[$participantIndex % count($offsets)]));
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return array<string, int>
     */
    private function ratingsFor(array $profile, int $participantIndex): array
    {
        $base = match (true) {
            $profile['base_ratio'] >= 0.85 => 5,
            $profile['base_ratio'] >= 0.7 => 4,
            $profile['base_ratio'] >= 0.6 => 3,
            default => 3,
        };
        $dip = $participantIndex % 5 === 0 ? 1 : 0;
        $boost = $participantIndex % 7 === 0 && $profile['base_ratio'] >= 0.7 ? 1 : 0;

        return [
            'overall' => $this->clampRating($base + $boost - $dip),
            'clarity' => $this->clampRating($base - ($participantIndex % 4 === 0 ? 1 : 0)),
            'fun' => $this->clampRating($base + ($participantIndex % 3 === 0 ? 1 : 0) - $dip),
            'pacing' => $this->clampRating($base - ($profile['base_ratio'] < 0.6 || $participantIndex % 6 === 0 ? 1 : 0)),
            'difficulty' => $this->clampRating($profile['base_ratio'] < 0.6 ? 4 : ($profile['base_ratio'] > 0.85 ? 2 : 3)),
            'facilitator' => $this->clampRating($base + ($profile['base_ratio'] >= 0.75 ? 1 : 0) - ($participantIndex % 8 === 0 ? 1 : 0)),
        ];
    }

    private function clampRating(int $rating): int
    {
        return max(1, min(5, $rating));
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function seedFacilitatorReflections(Workshop $workshop, array $profile): void
    {
        $workshop->workshopFacilitators()
            ->with('facilitator')
            ->get()
            ->each(function ($assignment, int $index) use ($profile) {
                $assignment->update([
                    'facilitator_reflection' => $this->facilitatorReflection(
                        $profile,
                        $assignment->role_in_workshop ?? 'Facilitator',
                        $assignment->facilitator?->first_name ?? 'The facilitator',
                        $index
                    ),
                ]);
            });
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function facilitatorReflection(array $profile, string $role, string $facilitatorName, int $assignmentIndex): string
    {
        $tone = match (true) {
            $profile['base_ratio'] >= 0.85 => 'very strong and confident',
            $profile['base_ratio'] >= 0.7 => 'positive with a few operational points to improve',
            $profile['base_ratio'] >= 0.6 => 'mixed but productive',
            default => 'challenging and uneven',
        };

        $learningSignal = match (true) {
            $profile['base_ratio'] >= 0.85 => 'Most participants could explain the core idea back in their own words, and the room had a noticeably proud energy by the end.',
            $profile['base_ratio'] >= 0.7 => 'Participants were engaged and generally moved from uncertainty into useful hands-on progress.',
            $profile['base_ratio'] >= 0.6 => 'The group reached the main learning goal, but several participants needed extra reassurance and repeated examples.',
            default => 'The learning goal was only partially reached for some groups, mainly because the repeated technical barrier consumed attention.',
        };

        $participantMood = match (true) {
            $profile['base_ratio'] >= 0.85 => 'excited, focused, and willing to present results',
            $profile['base_ratio'] >= 0.7 => 'encouraged and curious, especially during the practical phase',
            $profile['base_ratio'] >= 0.6 => 'interested but sometimes hesitant',
            default => 'frustrated in places, although still willing to keep trying when supported',
        };

        $templates = [
            ':name reflected from the :role perspective that the workshop atmosphere was :tone. :learning_signal Participant comments matched this: they often described feeling :participant_mood. The main blocker was :issue, so the next run should :improvement.',
            'From the :role role, :name saw a :tone session. The clearest success was that :positive. At the same time, participant feedback repeatedly pointed to :issue. I would keep the task structure but :improvement.',
            ':name noted that the workshop had :tone dynamics. :learning_signal The emotional pattern in the feedback was mostly :participant_mood, with tension appearing whenever :issue. For the next workshop, the preparation should focus on this specific barrier.',
            'As :role, :name would rate the session as :tone. The strongest moment was when :positive. The weaker moment was the recurring issue around :issue, which affected pacing and confidence. A concrete improvement is to :improvement.',
        ];

        return strtr($templates[$assignmentIndex % count($templates)], [
            ':name' => $facilitatorName,
            ':role' => $role,
            ':tone' => $tone,
            ':learning_signal' => $learningSignal,
            ':participant_mood' => $participantMood,
            ':positive' => $profile['positive'],
            ':issue' => $profile['issue'],
            ':improvement' => $profile['improvement'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function writtenFeedback(array $profile, int $participantIndex): string
    {
        $themes = $this->feedbackThemes($profile, $participantIndex);
        $templates = [
            'I felt :emotion during the workshop. What helped most was that :useful. The hardest moment was when :barrier interrupted our work, but :facilitator, which kept me from giving up.',
            'My confidence changed today: :confidence. I liked that :useful, although the problem with :barrier made the room feel slower than expected.',
            'The session was practical, and :collaboration. I felt :emotion because :useful, but next time I would :improvement.',
            ':pacing. That affected my mood because :barrier made the task feel harder than it should have. The best part was still that :useful.',
            'I came in unsure and left thinking: :future_intent. It helped that :facilitator, but :barrier should be solved before the next group.',
            'The workshop made me feel :emotion. :collaboration, and that made the task easier. The main improvement would be to :improvement.',
            'I was surprised that :surprise. At the same time, dealing with :barrier was annoying, so I would recommend that you :improvement.',
            'The part that worked best was that :useful. That gave me :confidence. The repeated barrier was :barrier, and it made some participants visibly frustrated.',
            'The atmosphere was good when :collaboration. I felt :emotion in those moments, but :pacing because :barrier.',
            'For my learning, the strongest part was that :useful. Emotionally, I felt :emotion, especially because :facilitator.',
            'I would join a follow-up because :future_intent. The thing that reduced my motivation was :barrier.',
            'The facilitator explanations were useful because :facilitator. I still felt stuck when :barrier got in the way, so please :improvement.',
            'The workshop felt realistic to me. :surprise. My group was :collaboration, which made the barrier around :barrier easier to handle.',
            'I felt proud when :confidence. The low point was :barrier, and a simple fix would be to :improvement.',
            ':pacing. I appreciated that :useful, but I noticed :barrier more than once and it changed the energy in the room.',
            'My group learned something concrete because :collaboration. I personally felt :emotion, and my next step is that :future_intent.',
            'The topic connected to my interests when :useful. I felt less confident while dealing with :barrier, so the workshop needs to :improvement.',
            'I liked the human support in the room: :facilitator. The technical barrier was :barrier, but I still felt :emotion by the end.',
            'The most memorable part was that :surprise. The most stressful part was :barrier. I would keep the task but :improvement.',
            'Overall, I left with :confidence. :pacing, and :future_intent.',
        ];

        return strtr(
            $templates[$participantIndex % count($templates)],
            collect($themes)->mapWithKeys(fn (string $value, string $key) => [":{$key}" => $value])->all()
        );
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return array<string, string>
     */
    private function feedbackThemes(array $profile, int $participantIndex): array
    {
        $positiveEmotion = match (true) {
            $profile['base_ratio'] >= 0.85 => 'excited and proud',
            $profile['base_ratio'] >= 0.7 => 'encouraged',
            $profile['base_ratio'] >= 0.6 => 'curious but still a little unsure',
            default => 'frustrated at moments but still interested',
        };

        $confidence = match (true) {
            $profile['base_ratio'] >= 0.85 => 'real confidence that I could explain the method to someone else',
            $profile['base_ratio'] >= 0.7 => 'more confidence than I had at the start',
            $profile['base_ratio'] >= 0.6 => 'some confidence, but I still need another practice round',
            default => 'low confidence during the difficult parts, even though I understood the goal',
        };

        return [
            'emotion' => $participantIndex % 6 === 0 ? 'a bit stressed at first and relieved later' : $positiveEmotion,
            'confidence' => $participantIndex % 5 === 0 ? 'mixed confidence because I needed help more than once' : $confidence,
            'useful' => $profile['positive'],
            'barrier' => $profile['issue'],
            'surprise' => $participantIndex % 4 === 0
                ? 'small changes in the setup had a big effect on the result'
                : $profile['positive'].' was easier to apply than I expected',
            'collaboration' => $participantIndex % 3 === 0
                ? 'my group solved more when we talked through the problem together'
                : 'people at the table shared ideas and checked each other\'s work',
            'facilitator' => $participantIndex % 7 === 0
                ? 'the facilitator stayed calm when the group got stuck'
                : 'the facilitator gave hints without taking over the task',
            'pacing' => $profile['base_ratio'] < 0.6
                ? 'The pacing felt rushed when the technical problem appeared'
                : 'The pacing mostly worked, with enough time to test and ask questions',
            'improvement' => $profile['improvement'],
            'future_intent' => $participantIndex % 4 === 0
                ? 'I want to try the same method again with a cleaner setup'
                : 'I can imagine using this topic in a future project',
        ];
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function dynamicTextAnswer(string $questionTitle, array $profile, int $participantIndex): string
    {
        if (str_contains($questionTitle, 'most useful')) {
            return ucfirst($profile['positive']).'.';
        }

        return ucfirst($profile['improvement']).' because '.$profile['issue'].' affected several participants.';
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function quizTextAnswer(array $profile, int $participantIndex, bool $shouldBeCorrect): string
    {
        if (! $shouldBeCorrect) {
            return 'I am still unsure and would need another guided example before explaining this confidently.';
        }

        return match ($profile['number']) {
            1, 6, 13 => 'I would check bed leveling, material profile, nozzle temperature, and the first layer before leaving a print running.',
            2, 7, 11, 14 => 'I would check power, ground, pin numbers, polarity, and then use Serial Monitor to isolate one part at a time.',
            3, 8, 15, 17 => 'I would give the AI clear context, constraints, desired format, and then review the output for bias and factual errors.',
            4, 9, 16 => 'I would confirm approved material, ventilation, focus, line colors, dimensions, and run a small test before the final job.',
            12, 19, 20 => 'I would start with a clear problem, test each subsystem early, keep backup files, and document what changed before the demo.',
            default => 'I would clean obvious noise, fill holes carefully, check scale and wall thickness, then verify the model in the slicer.',
        };
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function booleanAnswer(string $questionTitle, array $profile, int $participantIndex): bool
    {
        if (str_contains($questionTitle, 'recommend')) {
            return $profile['base_ratio'] >= 0.6 || $participantIndex % 4 !== 0;
        }

        return $profile['base_ratio'] >= 0.55 || $participantIndex % 3 !== 0;
    }

    /**
     * @param  array<string, int>  $ratings
     */
    private function rangeAnswer(string $questionTitle, array $ratings): int
    {
        if (str_contains($questionTitle, 'confident')) {
            return $ratings['facilitator'];
        }

        return $ratings['overall'];
    }

    /**
     * @return list<int>
     */
    private function ages(): array
    {
        return [14, 15, 16, 17, 18, 19, 21, 24, 29, 34, 42];
    }

    /**
     * @return list<string>
     */
    private function occupations(): array
    {
        return ['Student', 'Apprentice', 'Teacher', 'University student', 'Engineer', 'Designer', 'Youth worker'];
    }

    /**
     * @return list<string>
     */
    private function educationLevels(): array
    {
        return ['Secondary school', 'High school', 'Vocational training', 'Bachelor', 'Master'];
    }

    /**
     * @return list<string>
     */
    private function schoolTypes(): array
    {
        return ['Gymnasium', 'Realschule', 'Berufskolleg', 'University'];
    }
}
