<?php

namespace Database\Seeders;

use App\Models\Curriculum;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;

class QuizSeeder extends Seeder
{
    /**
     * Seed demo quizzes with varied question styles.
     */
    public function run(): void
    {
        $creatorId = User::query()
            ->where('email', 'superadmin@flow-siegen.de')
            ->value('id');

        collect($this->quizzes())->each(function (array $data) use ($creatorId) {
            $curriculumTitle = $data['curriculum_title'];
            $questions = $data['questions'];
            unset($data['curriculum_title'], $data['questions']);

            $curriculum = Curriculum::query()
                ->where('title', $curriculumTitle)
                ->firstOrFail();

            $quiz = Quiz::updateOrCreate([
                'title' => $data['title'],
            ], [
                ...$data,
                'curriculum_id' => $curriculum->id,
                'created_by' => $creatorId,
            ]);

            $quiz->questions()->delete();

            collect($questions)->each(function (array $questionData) use ($quiz) {
                $options = $questionData['options'] ?? [];
                unset($questionData['options']);

                $question = $quiz->questions()->create($questionData);
                collect($options)->each(fn (array $optionData) => $question->answerOptions()->create($optionData));
            });
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function quizzes(): array
    {
        return [
            $this->quizBlueprint('3D Printing Basics - Pre Check', '3D Printing Basics', 'pre', $this->questions3dPrintingBasics()),
            $this->quizBlueprint('3D Printing Basics - Post Check', '3D Printing Basics', 'post', $this->questions3dPrintingBasicsAdvanced()),
            $this->quizBlueprint('Arduino Starter - Pre Check', 'Arduino Electronics Starter', 'pre', $this->questionsArduinoBasics()),
            $this->quizBlueprint('Arduino Starter - Post Check', 'Arduino Electronics Starter', 'post', $this->questionsArduinoAdvanced()),
            $this->quizBlueprint('AI Concepts - Practice', 'AI Concepts and Reflection', 'practice', $this->questionsAiConcepts()),
            $this->quizBlueprint('Laser Safety - Pre Check', 'Laser Cutting Safety Essentials', 'pre', $this->questionsLaserSafety()),
            $this->quizBlueprint('Laser Design Workflow - Assessment', 'Laser Cutting Design Workflow', 'assessment', $this->questionsLaserDesign()),
            $this->quizBlueprint('3D Scanning Fundamentals - Practice', '3D Scanning Fundamentals', 'practice', $this->questions3dScanningBasics()),
            $this->quizBlueprint('3D Scan Cleanup - Assessment', '3D Scan Cleanup and Repair', 'assessment', $this->questions3dScanCleanup()),
            $this->quizBlueprint('AI Prompting - Pre Check', 'AI Prompting for Beginners', 'pre', $this->questionsAiPrompting()),
            $this->quizBlueprint('AI Ethics - Reflection Quiz', 'AI Ethics and Bias Check', 'post', $this->questionsAiEthics()),
            $this->quizBlueprint('Arduino Sensors - Assessment', 'Arduino Sensors and Data Logging', 'assessment', $this->questionsArduinoSensors()),
            $this->quizBlueprint('Arduino Debugging - Clinic Quiz', 'Arduino Debugging Clinic', 'assessment', $this->questionsArduinoDebugging()),
            $this->quizBlueprint('Sustainable 3D Printing - Practice', '3D Printing Sustainable Materials', 'practice', $this->questions3dPrintingSustainability()),
            $this->quizBlueprint('Digital Fabrication Capstone - Mixed Quiz', 'Digital Fabrication Capstone Sprint', 'assessment', $this->questionsCapstoneMixed()),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $questions
     * @return array<string, mixed>
     */
    private function quizBlueprint(string $title, string $curriculumTitle, string $type, array $questions): array
    {
        $maxScore = collect($questions)->sum('points');

        return [
            'title' => $title,
            'description' => "Seeded {$type} quiz for {$curriculumTitle}.",
            'quiz_type' => $type,
            'min_score' => 0,
            'max_score' => $maxScore,
            'curriculum_title' => $curriculumTitle,
            'questions' => $questions,
        ];
    }

    /**
     * @param  array<int, string>  $options
     * @return array<string, mixed>
     */
    private function singleChoice(string $questionText, array $options, int $correctIndex, int $order): array
    {
        return [
            'question_text' => $questionText,
            'question_type' => 'single_choice',
            'points' => 1,
            'order_index' => $order,
            'options' => collect($options)->values()->map(fn (string $option, int $idx) => [
                'option_text' => $option,
                'is_correct' => $idx === $correctIndex,
                'order_index' => $idx + 1,
            ])->all(),
        ];
    }

    /**
     * @param  array<int, string>  $options
     * @param  array<int, int>  $correctIndexes
     * @return array<string, mixed>
     */
    private function multipleChoice(string $questionText, array $options, array $correctIndexes, int $order): array
    {
        return [
            'question_text' => $questionText,
            'question_type' => 'multiple_choice',
            'points' => 2,
            'order_index' => $order,
            'options' => collect($options)->values()->map(fn (string $option, int $idx) => [
                'option_text' => $option,
                'is_correct' => in_array($idx, $correctIndexes, true),
                'order_index' => $idx + 1,
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function textQuestion(string $questionText, int $order): array
    {
        return [
            'question_text' => $questionText,
            'question_type' => 'text',
            'points' => 2,
            'order_index' => $order,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function questions3dPrintingBasics(): array
    {
        return [
            $this->singleChoice('Which file is commonly sent to a 3D printer?', ['G-code', 'PNG image', 'PowerPoint'], 0, 1),
            $this->singleChoice('What does bed leveling primarily improve?', ['Print speed only', 'First-layer adhesion', 'Color quality'], 1, 2),
            $this->singleChoice('Which filament is beginner friendly?', ['PLA', 'Concrete', 'Wood glue'], 0, 3),
            $this->multipleChoice('Which checks should happen before printing?', ['Nozzle clean', 'Bed temperature set', 'Ignore material settings', 'Model sliced'], [0, 1, 3], 4),
            $this->singleChoice('What is infill used for?', ['Internal strength', 'Color correction', 'Cooling fan speed'], 0, 5),
            $this->multipleChoice('Which actions reduce print failure risk?', ['Use supports when needed', 'Watch first layer', 'Leave printer unattended', 'Use valid filament profile'], [0, 1, 3], 6),
            $this->singleChoice('What is the safest reaction to nozzle clog signs?', ['Pause and inspect', 'Push filament forcefully', 'Raise speed to maximum'], 0, 7),
            $this->textQuestion('Write one pre-print checklist step you would teach new participants.', 8),
        ];
    }

    private function questions3dPrintingBasicsAdvanced(): array
    {
        return [
            $this->singleChoice('What can too-low nozzle temperature cause?', ['Under-extrusion', 'Perfect bridges', 'Faster print time'], 0, 1),
            $this->singleChoice('What does retraction mainly reduce?', ['Stringing', 'Model scale', 'Bed adhesion'], 0, 2),
            $this->multipleChoice('Which slicer settings often need tuning together?', ['Layer height', 'Print speed', 'Nozzle temp', 'Mouse DPI'], [0, 1, 2], 3),
            $this->singleChoice('A brim is most useful for which scenario?', ['Small footprint parts', 'Already stable large base', 'Text editing tasks'], 0, 4),
            $this->multipleChoice('Which are signs of over-extrusion?', ['Bulging layers', 'Elephant foot risk', 'Invisible lines', 'Dimensional inaccuracies'], [0, 1, 3], 5),
            $this->singleChoice('What does cooling fan mostly influence?', ['Bridging and surface quality', 'Filament color', 'USB bandwidth'], 0, 6),
            $this->multipleChoice('Which post-processing tasks are common?', ['Support removal', 'Light sanding', 'Database indexing', 'Tolerance check'], [0, 1, 3], 7),
            $this->textQuestion('Describe one troubleshooting sequence for poor first-layer adhesion.', 8),
        ];
    }

    private function questionsArduinoBasics(): array
    {
        return [
            $this->singleChoice('Which board is commonly used for beginner Arduino workshops?', ['Arduino Uno', 'Gaming GPU', 'Network switch'], 0, 1),
            $this->singleChoice('What protects an LED from too much current?', ['Resistor', 'USB cable', 'Bluetooth antenna'], 0, 2),
            $this->singleChoice('What does GND represent?', ['Ground reference', 'Graphics node', 'General data'], 0, 3),
            $this->multipleChoice('Which are safe wiring habits?', ['Power off while rewiring', 'Check polarity', 'Short 5V to GND', 'Verify pin map'], [0, 1, 3], 4),
            $this->singleChoice('Which function runs once at program start?', ['setup()', 'loop()', 'delay()'], 0, 5),
            $this->singleChoice('Which function repeats continuously?', ['loop()', 'setup()', 'println()'], 0, 6),
            $this->multipleChoice('Which items are needed for a blinking LED demo?', ['LED', 'Resistor', 'Breadboard/jumpers', 'Laser mirror'], [0, 1, 2], 7),
            $this->textQuestion('Write one beginner mistake in Arduino wiring and how to avoid it.', 8),
        ];
    }

    private function questionsArduinoAdvanced(): array
    {
        return [
            $this->singleChoice('What does debouncing solve?', ['Noisy repeated button reads', 'Wi-Fi passwords', 'Battery charging'], 0, 1),
            $this->singleChoice('analogRead() on Uno returns values in which range?', ['0 to 1023', '0 to 255', '1 to 100'], 0, 2),
            $this->multipleChoice('Which techniques improve stable sensor readings?', ['Averaging', 'Calibration', 'Random delays only', 'Shielded wiring'], [0, 1, 3], 3),
            $this->singleChoice('What is PWM typically used for?', ['Controlling perceived output level', 'Changing USB protocol', 'Formatting SD cards'], 0, 4),
            $this->multipleChoice('Useful debugging practices include:', ['Serial prints', 'Stepwise isolation', 'Ignoring wiring', 'Known-good test sketch'], [0, 1, 3], 5),
            $this->singleChoice('What should happen before changing power rails?', ['Disconnect power', 'Increase voltage quickly', 'Touch live wires'], 0, 6),
            $this->multipleChoice('When code fails unexpectedly, check:', ['Pin assignments', 'Library versions', 'Upload target board', 'Desk color'], [0, 1, 2], 7),
            $this->textQuestion('Describe a short debugging checklist for a non-responsive sensor.', 8),
        ];
    }

    private function questionsAiConcepts(): array
    {
        return [
            $this->singleChoice('AI model output quality depends strongly on:', ['Input prompt quality', 'Screen brightness', 'Keyboard brand'], 0, 1),
            $this->singleChoice('A hallucination in AI usually means:', ['Confident but incorrect output', 'Faster response', 'Encrypted response'], 0, 2),
            $this->multipleChoice('Responsible AI use often includes:', ['Fact-checking', 'Bias awareness', 'Copying private data blindly', 'Source validation'], [0, 1, 3], 3),
            $this->singleChoice('Which prompt style usually improves results?', ['Clear context and constraints', 'Single vague word', 'No task goal'], 0, 4),
            $this->multipleChoice('Good AI classroom practice includes:', ['Human review', 'Attribution when needed', 'Ignoring errors', 'Iterative refinement'], [0, 1, 3], 5),
            $this->singleChoice('Which is a limitation of many LLMs?', ['No guaranteed factual accuracy', 'Cannot output text', 'No language support'], 0, 6),
            $this->multipleChoice('When evaluating AI output, check for:', ['Accuracy', 'Relevance', 'Safety', 'Randomness only'], [0, 1, 2], 7),
            $this->textQuestion('Write one practical use case for AI in your learning context.', 8),
        ];
    }

    private function questionsLaserSafety(): array
    {
        return [
            $this->singleChoice('What is the first safety step before cutting?', ['Confirm approved material', 'Increase power randomly', 'Disable ventilation'], 0, 1),
            $this->singleChoice('A laser cutter should generally be:', ['Supervised while running', 'Left alone', 'Covered with cloth'], 0, 2),
            $this->multipleChoice('Which are common safety checks?', ['Ventilation on', 'Lens clean', 'Emergency stop known', 'Door forced open'], [0, 1, 2], 3),
            $this->singleChoice('If flame appears in the cut bed, you should:', ['Stop and handle immediately', 'Ignore it', 'Raise speed to max'], 0, 4),
            $this->multipleChoice('Why avoid unknown plastics?', ['Toxic fumes risk', 'Machine damage risk', 'Better engraving always', 'Fire risk'], [0, 1, 3], 5),
            $this->singleChoice('What does proper focus improve?', ['Cut quality and consistency', 'Internet speed', 'Color saturation'], 0, 6),
            $this->multipleChoice('Safe workspace habits include:', ['Clear clutter', 'Keep extinguisher accessible', 'Block exit path', 'Use checklist'], [0, 1, 3], 7),
            $this->textQuestion('List one safety rule you would announce before a laser session.', 8),
        ];
    }

    private function questionsLaserDesign(): array
    {
        return [
            $this->singleChoice('Kerf compensation mainly addresses:', ['Material removed by laser width', 'Font size', 'Screen resolution'], 0, 1),
            $this->singleChoice('Vector cut lines usually require:', ['Stroke-based paths', 'Embedded video', 'Random gradients'], 0, 2),
            $this->multipleChoice('Before final cut, you should:', ['Check dimensions', 'Run test piece', 'Ignore line colors', 'Confirm layer settings'], [0, 1, 3], 3),
            $this->singleChoice('For press-fit parts, tolerance planning is:', ['Essential', 'Optional always', 'Unrelated'], 0, 4),
            $this->multipleChoice('Common workflow steps include:', ['Design vector', 'Assign operations', 'Export correctly', 'Skip material test'], [0, 1, 2], 5),
            $this->singleChoice('Engrave vs cut differences are mostly controlled by:', ['Power/speed settings', 'Mouse pad color', 'Cable length'], 0, 6),
            $this->multipleChoice('Design cleanup often includes:', ['Removing duplicate lines', 'Closing open paths', 'Keeping hidden junk geometry', 'Unit checks'], [0, 1, 3], 7),
            $this->textQuestion('Describe a quick pre-flight checklist for sending a laser job.', 8),
        ];
    }

    private function questions3dScanningBasics(): array
    {
        return [
            $this->singleChoice('Good scan quality usually needs:', ['Stable movement and coverage', 'Random shaking', 'Low battery only'], 0, 1),
            $this->singleChoice('What helps track geometry during scanning?', ['Distinct features/markers', 'Blank reflective surfaces', 'Dark room only'], 0, 2),
            $this->multipleChoice('Common scan issues include:', ['Holes', 'Noise', 'Misalignment', 'Guaranteed perfect mesh'], [0, 1, 2], 3),
            $this->singleChoice('Overly reflective surfaces can:', ['Reduce scan reliability', 'Always improve detail', 'Auto-fix holes'], 0, 4),
            $this->multipleChoice('Basic scan workflow often includes:', ['Capture', 'Align', 'Mesh', 'Export'], [0, 1, 2, 3], 5),
            $this->singleChoice('Why keep consistent distance while scanning?', ['To maintain data quality', 'To drain battery faster', 'To change material'], 0, 6),
            $this->multipleChoice('Before scanning, prepare by:', ['Clearing background clutter', 'Choosing stable lighting', 'Skipping calibration always', 'Planning object rotation'], [0, 1, 3], 7),
            $this->textQuestion('Write one tip for scanning a small object with fine detail.', 8),
        ];
    }

    private function questions3dScanCleanup(): array
    {
        return [
            $this->singleChoice('Mesh cleanup usually starts with:', ['Removing obvious noise', 'Changing object color', 'Uploading to social media'], 0, 1),
            $this->singleChoice('Hole filling is used to:', ['Repair missing mesh areas', 'Increase battery life', 'Add random text'], 0, 2),
            $this->multipleChoice('Repair workflow may include:', ['Decimation', 'Smoothing', 'Non-manifold fix', 'Skipping topology checks'], [0, 1, 2], 3),
            $this->singleChoice('Non-manifold geometry can break:', ['3D printing/slicing steps', 'Camera focus', 'Workshop attendance'], 0, 4),
            $this->multipleChoice('Before export, validate:', ['Scale', 'Watertight mesh', 'Orientation', 'Unlabeled chaos'], [0, 1, 2], 5),
            $this->singleChoice('Decimation helps by:', ['Reducing polygon count', 'Adding random holes', 'Changing ownership'], 0, 6),
            $this->multipleChoice('When preparing for print, do:', ['Check wall thickness', 'Check supports', 'Ignore dimensions', 'Test slice preview'], [0, 1, 3], 7),
            $this->textQuestion('Describe one cleanup step that improved your scan quality the most.', 8),
        ];
    }

    private function questionsAiPrompting(): array
    {
        return [
            $this->singleChoice('A clear prompt should include:', ['Task and context', 'Only emojis', 'No constraints'], 0, 1),
            $this->singleChoice('Prompt iteration means:', ['Refining based on results', 'Never changing input', 'Deleting all context'], 0, 2),
            $this->multipleChoice('Useful prompt elements are:', ['Role', 'Goal', 'Format constraints', 'Random noise'], [0, 1, 2], 3),
            $this->singleChoice('For reliable output structure, ask for:', ['Explicit format', 'Mystery format', 'No formatting'], 0, 4),
            $this->multipleChoice('To improve factual quality, you can:', ['Ask for sources', 'Cross-check claims', 'Blindly trust output', 'Narrow scope'], [0, 1, 3], 5),
            $this->singleChoice('Too broad prompts often produce:', ['Generic responses', 'Guaranteed precision', 'Compiler errors only'], 0, 6),
            $this->multipleChoice('Safe prompting includes avoiding:', ['Sensitive personal data sharing', 'Clear objectives', 'High-level context', 'Unnecessary secrets'], [0, 3], 7),
            $this->textQuestion('Write a prompt template you would reuse for workshop reflection summaries.', 8),
        ];
    }

    private function questionsAiEthics(): array
    {
        return [
            $this->singleChoice('Bias in AI can appear as:', ['Unfair patterns in output', 'Faster loading times', 'Smaller files'], 0, 1),
            $this->singleChoice('Transparency in AI use means:', ['Disclosing AI assistance when relevant', 'Hiding all use', 'Ignoring limitations'], 0, 2),
            $this->multipleChoice('Ethical review may consider:', ['Fairness', 'Privacy', 'Potential harm', 'Keyboard layout'], [0, 1, 2], 3),
            $this->singleChoice('Which is a good practice before deployment?', ['Human evaluation with edge cases', 'No testing', 'No documentation'], 0, 4),
            $this->multipleChoice('Sensitive data handling should include:', ['Minimization', 'Consent awareness', 'Access control', 'Public posting by default'], [0, 1, 2], 5),
            $this->singleChoice('Accountability means:', ['Clear responsibility for outcomes', 'Nobody owns decisions', 'Only machine decides'], 0, 6),
            $this->multipleChoice('Signs of risky output include:', ['Stereotypes', 'Confident false claims', 'Context mismatch', 'Neutral uncertainty'], [0, 1, 2], 7),
            $this->textQuestion('Describe one safeguard you would require before using AI in a school process.', 8),
        ];
    }

    private function questionsArduinoSensors(): array
    {
        return [
            $this->singleChoice('Data logging in Arduino projects is often used to:', ['Store sensor readings over time', 'Change solder color', 'Disable inputs'], 0, 1),
            $this->singleChoice('A pull-up resistor in digital input circuits helps:', ['Stabilize default state', 'Increase voltage randomly', 'Reduce memory usage'], 0, 2),
            $this->multipleChoice('Good sensor integration steps include:', ['Calibration', 'Sampling plan', 'Unit labeling', 'Skipping wiring checks'], [0, 1, 2], 3),
            $this->singleChoice('If readings are noisy, one common fix is:', ['Averaging/filtering', 'Random reboot loops', 'Cut sensor cable'], 0, 4),
            $this->multipleChoice('For time-series logging, track:', ['Timestamp', 'Sensor value', 'Context/event markers', 'Keyboard battery'], [0, 1, 2], 5),
            $this->singleChoice('I2C communication usually requires:', ['SDA and SCL lines', 'Only one wire', 'No power'], 0, 6),
            $this->multipleChoice('Before deployment, validate:', ['Range limits', 'Power stability', 'Data format', 'Undefined pin mode'], [0, 1, 2], 7),
            $this->textQuestion('Describe a simple data-logging experiment you would run with participants.', 8),
        ];
    }

    private function questionsArduinoDebugging(): array
    {
        return [
            $this->singleChoice('First debug step when nothing works is often:', ['Check power and ground', 'Rewrite everything', 'Delete sketch'], 0, 1),
            $this->singleChoice('Serial Monitor helps you:', ['Inspect runtime values', 'Print stickers', 'Solder components'], 0, 2),
            $this->multipleChoice('Structured debugging includes:', ['Reproduce issue', 'Isolate subsystem', 'Log observations', 'Change many variables at once'], [0, 1, 2], 3),
            $this->singleChoice('Wrong board/port selection can cause:', ['Upload failures', 'Brighter LEDs', 'Lower resistance'], 0, 4),
            $this->multipleChoice('When debugging sensors, inspect:', ['Wiring continuity', 'Pin mode', 'Voltage levels', 'Laptop wallpaper'], [0, 1, 2], 5),
            $this->singleChoice('Incremental testing means:', ['Verify small steps one by one', 'Only final test', 'No test data'], 0, 6),
            $this->multipleChoice('Good fix documentation includes:', ['Root cause', 'Change made', 'Verification result', 'Random guess only'], [0, 1, 2], 7),
            $this->textQuestion('Write one debugging lesson learned you would add to facilitator notes.', 8),
        ];
    }

    private function questions3dPrintingSustainability(): array
    {
        return [
            $this->singleChoice('Sustainable printing starts with:', ['Thoughtful design and material planning', 'Maximum waste', 'Skipping prototypes'], 0, 1),
            $this->singleChoice('Reducing support structures can:', ['Lower material use', 'Increase random waste', 'Prevent all failures'], 0, 2),
            $this->multipleChoice('Eco-conscious workshop habits include:', ['Reuse failed-print material where possible', 'Batch print jobs', 'Ignore print orientation', 'Choose appropriate infill'], [0, 1, 3], 3),
            $this->singleChoice('Choosing durable design often helps by:', ['Extending product lifetime', 'Forcing reprint every day', 'Increasing toxic output'], 0, 4),
            $this->multipleChoice('Waste reduction strategies include:', ['Prototype small sections first', 'Right-size wall thickness', 'Unlimited trial prints', 'Track failure reasons'], [0, 1, 3], 5),
            $this->singleChoice('Material profile mismatch can cause:', ['Failed prints and waste', 'Guaranteed savings', 'No slicer impact'], 0, 6),
            $this->multipleChoice('Sustainability reflection may include:', ['Energy awareness', 'Repairability', 'Material choice', 'Ignoring lifecycle'], [0, 1, 2], 7),
            $this->textQuestion('Share one change that could reduce material waste in future workshops.', 8),
        ];
    }

    private function questionsCapstoneMixed(): array
    {
        return [
            $this->singleChoice('A strong capstone starts with:', ['Clear problem statement', 'Tool-first random build', 'No plan'], 0, 1),
            $this->multipleChoice('Cross-topic prototypes might combine:', ['3D printed parts', 'Laser-cut structures', 'Sensor logic', 'No testing'], [0, 1, 2], 2),
            $this->singleChoice('Rapid validation is best done by:', ['Small test cycles', 'One final big reveal only', 'Skipping users'], 0, 3),
            $this->multipleChoice('Good team workflow includes:', ['Role clarity', 'Shared checklist', 'Frequent sync', 'Hidden decisions'], [0, 1, 2], 4),
            $this->singleChoice('Risk management in capstones means:', ['Identifying blockers early', 'Ignoring dependencies', 'Adding random scope'], 0, 5),
            $this->multipleChoice('Demo readiness checks include:', ['Power and connectivity', 'Backup files', 'Timing rehearsal', 'No fallback plan'], [0, 1, 2], 6),
            $this->singleChoice('Impact reflection asks:', ['What value was created?', 'Which font looked best?', 'How loud was the room?'], 0, 7),
            $this->textQuestion('Describe one concrete improvement you would implement in the next capstone sprint.', 8),
        ];
    }
}
