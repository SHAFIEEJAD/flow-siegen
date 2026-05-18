<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';

const props = defineProps({
    initialState: {
        type: Object,
        required: true,
    },
});

const state = ref(props.initialState);
const currentQuestionIndex = ref(0);
const lastFeedbackQuestions = ref(props.initialState.feedbackQuestions || []);
const answerDrafts = reactive({});
const feedbackDrafts = reactive({});
const staticFeedbackDrafts = reactive({
    rating_overall: 3,
    rating_clarity: 3,
    rating_fun: 3,
    rating_pacing: 3,
    rating_difficulty: 3,
    rating_facilitator: 3,
    written_feedback: '',
});
const registerForm = reactive({
    username: '',
    email: '',
    age: '',
    occupation: '',
    highest_education: '',
    is_student: false,
    school_type: '',
});
const isSaving = ref(false);
const isSubmittingFeedback = ref(false);
const hasHydratedFeedbackDrafts = ref(false);
const errorMessage = ref('');
let pollTimer = null;

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const request = async (url, options = {}) => {
    const response = await fetch(url, {
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            ...(options.headers || {}),
        },
        ...options,
    });

    if (!response.ok) {
        throw new Error('The workshop screen could not save your latest step.');
    }

    return response.json();
};

const refreshState = async () => {
    try {
        const wasFeedbackOpen = Boolean(participant.value && state.value.liveSession?.is_feedback_open);
        const wasFeedbackSubmitted = isFeedbackSubmitted.value;
        const feedbackQuestionsBeforeClose = [...lastFeedbackQuestions.value];
        const nextState = await request(route('workshop.status'));

        if (wasFeedbackOpen && !nextState.liveSession?.is_feedback_open && !wasFeedbackSubmitted) {
            await submitFeedback(feedbackQuestionsBeforeClose);
            return;
        }

        state.value = nextState;
        syncDrafts();
    } catch (error) {
        errorMessage.value = error.message;
    }
};

const registerParticipant = async () => {
    isSaving.value = true;
    errorMessage.value = '';

    try {
        state.value = await request(route('workshop.register'), {
            method: 'POST',
            body: JSON.stringify(registerForm),
        });
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSaving.value = false;
    }
};

const activeQuiz = computed(() => state.value.activeQuiz);
const questions = computed(() => activeQuiz.value?.questions || []);
const currentQuestion = computed(() => questions.value[currentQuestionIndex.value]);
const participant = computed(() => state.value.participant);
const attempt = computed(() => state.value.attempt);
const isQuizActive = computed(() => state.value.liveSession?.status === 'quiz_active' && activeQuiz.value);
const isQuizCompleted = computed(() => Boolean(attempt.value?.submitted_at));
const shouldShowFeedback = computed(() => Boolean(participant.value && state.value.liveSession?.is_feedback_open));
const isFeedbackSubmitted = computed(() => Boolean(state.value.feedback?.submitted_at));
const answeredQuestionIds = computed(() => new Set((attempt.value?.participant_answers || []).map((answer) => Number(answer.question_id))));
const workshopStatusTitle = computed(() => shouldShowFeedback.value ? 'Feedback is open' : 'Waiting for the facilitator');
const workshopStatusCopy = computed(() => shouldShowFeedback.value ? 'You can submit feedback now. This screen still updates automatically if a quiz starts.' : 'This screen updates automatically when a quiz or feedback starts.');
const staticFeedbackFields = [
    { key: 'rating_clarity', label: 'Clarity' },
    { key: 'rating_fun', label: 'Fun' },
    { key: 'rating_pacing', label: 'Pacing' },
    { key: 'rating_difficulty', label: 'Difficulty' },
    { key: 'rating_facilitator', label: 'Facilitator' },
];

const syncDrafts = () => {
    (attempt.value?.participant_answers || []).forEach((answer) => {
        if (answer.answer_option_id) {
            const question = questions.value.find((item) => Number(item.id) === Number(answer.question_id));

            if (question?.question_type === 'multiple_choice') {
                answerDrafts[answer.question_id] ||= [];

                if (!answerDrafts[answer.question_id].includes(answer.answer_option_id)) {
                    answerDrafts[answer.question_id].push(answer.answer_option_id);
                }
            } else {
                answerDrafts[answer.question_id] = answer.answer_option_id;
            }
        } else if (answer.answer_text) {
            answerDrafts[answer.question_id] = answer.answer_text;
        }
    });

    if (state.value.feedbackQuestions?.length) {
        lastFeedbackQuestions.value = state.value.feedbackQuestions;
    }

    if (!hasHydratedFeedbackDrafts.value) {
        Object.values(state.value.feedbackAnswers || {}).forEach((answer) => {
            if (answer.is_boolean) {
                feedbackDrafts[answer.fb_question_id] = answer.answer_boolean;
            } else if (answer.is_range) {
                feedbackDrafts[answer.fb_question_id] = answer.answer_numeric;
            } else {
                feedbackDrafts[answer.fb_question_id] = answer.answer_text;
            }
        });

        if (state.value.feedback) {
            staticFeedbackDrafts.rating_overall = state.value.feedback.rating_overall || 3;

            staticFeedbackFields.forEach((field) => {
                staticFeedbackDrafts[field.key] = state.value.feedback[field.key] || 3;
            });

            staticFeedbackDrafts.written_feedback = state.value.feedback.written_feedback || '';
        }

        hasHydratedFeedbackDrafts.value = Boolean(participant.value);
    }
};

const optionSelected = (questionId, optionId) => {
    const selected = answerDrafts[questionId] || [];

    return selected.includes(optionId);
};

const toggleMultipleOption = (questionId, optionId) => {
    const selected = answerDrafts[questionId] || [];

    answerDrafts[questionId] = selected.includes(optionId)
        ? selected.filter((id) => id !== optionId)
        : [...selected, optionId];
};

const saveCurrentAnswer = async () => {
    const question = currentQuestion.value;

    if (!question) {
        return;
    }

    isSaving.value = true;
    errorMessage.value = '';

    const draft = answerDrafts[question.id];
    const payload = {
        question_id: question.id,
    };

    if (question.question_type === 'multiple_choice') {
        payload.answer_option_ids = draft || [];
    } else if (question.question_type === 'text') {
        payload.answer_text = draft || '';
    } else {
        payload.answer_option_id = draft || null;
    }

    try {
        state.value = await request(route('workshop.answers.store'), {
            method: 'POST',
            body: JSON.stringify(payload),
        });
    } catch (error) {
        errorMessage.value = error.message;
        throw error;
    } finally {
        isSaving.value = false;
    }
};

const nextQuestion = async () => {
    await saveCurrentAnswer();

    if (currentQuestionIndex.value < questions.value.length - 1) {
        currentQuestionIndex.value += 1;
    }
};

const completeQuiz = async () => {
    await saveCurrentAnswer();
    isSaving.value = true;

    try {
        state.value = await request(route('workshop.complete-quiz'), {
            method: 'POST',
            body: JSON.stringify({}),
        });
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSaving.value = false;
    }
};

const saveFeedbackAnswer = async (question) => {
    const payload = {
        feedback_question_id: question.id,
    };

    if (question.is_boolean) {
        payload.answer_boolean = feedbackDrafts[question.id];
    } else if (question.is_range) {
        payload.answer_numeric = feedbackDrafts[question.id];
    } else {
        payload.answer_text = feedbackDrafts[question.id] || '';
    }

    try {
        state.value = await request(route('workshop.feedback-answers.store'), {
            method: 'POST',
            body: JSON.stringify(payload),
        });
    } catch (error) {
        errorMessage.value = error.message;
    }
};

const saveStaticFeedback = async () => {
    const payload = {
        ...staticFeedbackDrafts,
    };

    staticFeedbackFields.forEach((field) => {
        payload[field.key] = payload[field.key] === '' ? null : Number(payload[field.key]);
    });

    try {
        state.value = await request(route('workshop.static-feedback.store'), {
            method: 'POST',
            body: JSON.stringify(payload),
        });
    } catch (error) {
        errorMessage.value = error.message;
    }
};

const feedbackPayload = (questionsForSubmission = lastFeedbackQuestions.value) => ({
    workshop_id: state.value.workshop?.id,
    rating_overall: Number(staticFeedbackDrafts.rating_overall),
    rating_clarity: Number(staticFeedbackDrafts.rating_clarity),
    rating_fun: Number(staticFeedbackDrafts.rating_fun),
    rating_pacing: Number(staticFeedbackDrafts.rating_pacing),
    rating_difficulty: Number(staticFeedbackDrafts.rating_difficulty),
    rating_facilitator: Number(staticFeedbackDrafts.rating_facilitator),
    written_feedback: staticFeedbackDrafts.written_feedback || '',
    dynamic_answers: (questionsForSubmission || []).map((question) => {
        const answer = {
            feedback_question_id: question.id,
        };

        if (question.is_boolean) {
            if (feedbackDrafts[question.id] !== undefined && feedbackDrafts[question.id] !== null) {
                answer.answer_boolean = feedbackDrafts[question.id];
            }
        } else if (question.is_range) {
            answer.answer_numeric = feedbackDrafts[question.id] === undefined || feedbackDrafts[question.id] === '' ? null : Number(feedbackDrafts[question.id]);
        } else {
            answer.answer_text = feedbackDrafts[question.id] || '';
        }

        return answer;
    }),
});

const submitFeedback = async (questionsForSubmission = lastFeedbackQuestions.value) => {
    if (!state.value.workshop?.id || isSubmittingFeedback.value) {
        return;
    }

    isSubmittingFeedback.value = true;
    errorMessage.value = '';

    try {
        state.value = await request(route('workshop.feedback.submit'), {
            method: 'POST',
            body: JSON.stringify(feedbackPayload(questionsForSubmission)),
        });
        syncDrafts();
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSubmittingFeedback.value = false;
    }
};

watch(() => activeQuiz.value?.id, () => {
    currentQuestionIndex.value = 0;
    syncDrafts();
});

onMounted(() => {
    syncDrafts();
    pollTimer = window.setInterval(refreshState, 3000);
});

onUnmounted(() => {
    window.clearInterval(pollTimer);
});
</script>

<template>
    <Head title="Workshop" />

    <main class="min-h-screen bg-zinc-50 px-4 py-6 text-zinc-950 sm:px-6">
        <section class="mx-auto max-w-3xl space-y-5">
            <div class="rounded-lg border border-zinc-200 bg-white p-5">
                <p class="text-sm font-medium text-teal-700">FLOW Siegen workshop</p>
                <h1 class="mt-1 text-2xl font-semibold">{{ state.workshop?.title || 'Waiting for workshop' }}</h1>
                <p v-if="state.workshop?.workshop_location" class="mt-1 text-sm text-zinc-500">{{ state.workshop.workshop_location }}</p>
            </div>

            <div v-if="errorMessage" class="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                {{ errorMessage }}
            </div>

            <div v-if="!state.workshop" class="rounded-lg border border-zinc-200 bg-white p-8 text-center">
                <p class="text-sm font-medium text-teal-700">Workshop closed</p>
                <h2 class="mt-2 text-xl font-semibold">Waiting for the facilitator</h2>
                <p class="mt-2 text-sm text-zinc-500">This screen will update when a workshop is opened.</p>
            </div>

            <form v-else-if="!participant" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5" @submit.prevent="registerParticipant">
                <div>
                    <h2 class="text-lg font-semibold">Participant details</h2>
                    <p class="mt-1 text-sm text-zinc-500">Enter your details before the quiz starts.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium text-zinc-700" for="username">Username</label>
                        <input id="username" v-model="registerForm.username" required class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                    <div>
                        <label class="text-sm font-medium text-zinc-700" for="email">Email</label>
                        <input id="email" v-model="registerForm.email" type="email" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                    <div>
                        <label class="text-sm font-medium text-zinc-700" for="age">Age</label>
                        <input id="age" v-model="registerForm.age" type="number" min="0" max="120" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                    <div>
                        <label class="text-sm font-medium text-zinc-700" for="occupation">Occupation</label>
                        <input id="occupation" v-model="registerForm.occupation" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                    <div>
                        <label class="text-sm font-medium text-zinc-700" for="highest_education">Highest education</label>
                        <input id="highest_education" v-model="registerForm.highest_education" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                    <div>
                        <label class="text-sm font-medium text-zinc-700" for="school_type">School type</label>
                        <input id="school_type" v-model="registerForm.school_type" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                </div>

                <label class="flex items-center">
                    <input v-model="registerForm.is_student" type="checkbox" class="rounded border-zinc-300 text-teal-700 shadow-sm focus:ring-teal-700" />
                    <span class="ms-2 text-sm text-zinc-700">I am a student</span>
                </label>

                <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white disabled:opacity-40" :disabled="isSaving">
                    Continue
                </button>
            </form>

            <div v-else-if="!isQuizActive" class="space-y-5">
                <div class="rounded-lg border border-zinc-200 bg-white p-8 text-center">
                    <p class="text-sm font-medium text-teal-700">Hello, {{ participant.username }}</p>
                    <h2 class="mt-2 text-xl font-semibold">{{ workshopStatusTitle }}</h2>
                    <p class="mt-2 text-sm text-zinc-500">{{ workshopStatusCopy }}</p>
                </div>

                <div v-if="isFeedbackSubmitted" class="rounded-lg border border-teal-200 bg-teal-50 p-6 text-center">
                    <p class="text-sm font-medium text-teal-800">Thank you</p>
                    <h2 class="mt-2 text-xl font-semibold text-zinc-950">Your feedback has been submitted.</h2>
                    <p class="mt-2 text-sm text-zinc-600">You can leave this tablet ready for the next participant.</p>
                </div>

                <div v-if="shouldShowFeedback && !isFeedbackSubmitted" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5">
                    <h2 class="text-lg font-semibold">Workshop feedback</h2>

                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <label class="text-sm font-medium text-zinc-800" for="rating_overall">Overall rating</label>
                            <span class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-700">{{ staticFeedbackDrafts.rating_overall }}/5</span>
                        </div>
                        <input id="rating_overall" v-model="staticFeedbackDrafts.rating_overall" type="range" min="1" max="5" step="1" class="mt-2 block w-full accent-teal-700" />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div v-for="field in staticFeedbackFields" :key="field.key">
                            <div class="flex items-center justify-between gap-3">
                                <label class="text-sm font-medium text-zinc-800" :for="field.key">{{ field.label }}</label>
                                <span class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-700">{{ staticFeedbackDrafts[field.key] || 3 }}/5</span>
                            </div>
                            <input :id="field.key" v-model="staticFeedbackDrafts[field.key]" type="range" min="1" max="5" step="1" class="mt-2 block w-full accent-teal-700" />
                        </div>
                    </div>

                    <div v-for="question in state.feedbackQuestions" :key="question.id" class="rounded-md border border-zinc-200 p-3">
                        <label class="text-sm font-medium text-zinc-800">{{ question.title }}</label>

                        <select v-if="question.is_boolean" v-model="feedbackDrafts[question.id]" class="mt-2 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option :value="null">Select answer</option>
                            <option :value="true">Yes</option>
                            <option :value="false">No</option>
                        </select>

                        <input v-else-if="question.is_range" v-model="feedbackDrafts[question.id]" type="number" :min="question.range_min || 1" :max="question.range_max || 5" class="mt-2 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />

                        <textarea v-else v-model="feedbackDrafts[question.id]" rows="3" class="mt-2 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>

                    <div>
                        <label class="text-sm font-medium text-zinc-800" for="written_feedback">Written feedback</label>
                        <textarea id="written_feedback" v-model="staticFeedbackDrafts.written_feedback" rows="3" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>

                    <div class="flex justify-end border-t border-zinc-100 pt-4">
                        <button type="button" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white disabled:opacity-40" :disabled="isSubmittingFeedback" @click="submitFeedback()">
                            Submit feedback
                        </button>
                    </div>
                </div>
            </div>

            <div v-else-if="isQuizCompleted" class="space-y-5">
                <div class="rounded-lg border border-zinc-200 bg-white p-6 text-center">
                    <p class="text-sm font-medium text-teal-700">{{ activeQuiz.title }}</p>
                    <h2 class="mt-2 text-xl font-semibold">Quiz submitted</h2>
                    <p class="mt-2 text-sm text-zinc-500">Your answers have been saved.</p>
                </div>

                <div v-if="isFeedbackSubmitted" class="rounded-lg border border-teal-200 bg-teal-50 p-6 text-center">
                    <p class="text-sm font-medium text-teal-800">Thank you</p>
                    <h2 class="mt-2 text-xl font-semibold text-zinc-950">Your feedback has been submitted.</h2>
                    <p class="mt-2 text-sm text-zinc-600">You can leave this tablet ready for the next participant.</p>
                </div>

                <div v-if="shouldShowFeedback && !isFeedbackSubmitted" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5">
                    <h2 class="text-lg font-semibold">Workshop feedback</h2>

                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <label class="text-sm font-medium text-zinc-800" for="submitted_rating_overall">Overall rating</label>
                            <span class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-700">{{ staticFeedbackDrafts.rating_overall }}/5</span>
                        </div>
                        <input id="submitted_rating_overall" v-model="staticFeedbackDrafts.rating_overall" type="range" min="1" max="5" step="1" class="mt-2 block w-full accent-teal-700" />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div v-for="field in staticFeedbackFields" :key="field.key">
                            <div class="flex items-center justify-between gap-3">
                                <label class="text-sm font-medium text-zinc-800" :for="`submitted_${field.key}`">{{ field.label }}</label>
                                <span class="rounded-full bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-700">{{ staticFeedbackDrafts[field.key] || 3 }}/5</span>
                            </div>
                            <input :id="`submitted_${field.key}`" v-model="staticFeedbackDrafts[field.key]" type="range" min="1" max="5" step="1" class="mt-2 block w-full accent-teal-700" />
                        </div>
                    </div>

                    <div v-for="question in state.feedbackQuestions" :key="question.id" class="rounded-md border border-zinc-200 p-3">
                        <label class="text-sm font-medium text-zinc-800">{{ question.title }}</label>

                        <select v-if="question.is_boolean" v-model="feedbackDrafts[question.id]" class="mt-2 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option :value="null">Select answer</option>
                            <option :value="true">Yes</option>
                            <option :value="false">No</option>
                        </select>

                        <input v-else-if="question.is_range" v-model="feedbackDrafts[question.id]" type="number" :min="question.range_min || 1" :max="question.range_max || 5" class="mt-2 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />

                        <textarea v-else v-model="feedbackDrafts[question.id]" rows="3" class="mt-2 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>

                    <div>
                        <label class="text-sm font-medium text-zinc-800" for="submitted_written_feedback">Written feedback</label>
                        <textarea id="submitted_written_feedback" v-model="staticFeedbackDrafts.written_feedback" rows="3" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>

                    <div class="flex justify-end border-t border-zinc-100 pt-4">
                        <button type="button" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white disabled:opacity-40" :disabled="isSubmittingFeedback" @click="submitFeedback()">
                            Submit feedback
                        </button>
                    </div>
                </div>
            </div>

            <div v-else class="space-y-5 rounded-lg border border-zinc-200 bg-white p-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-teal-700">{{ activeQuiz.title }}</p>
                        <h2 class="mt-1 text-xl font-semibold">Question {{ currentQuestionIndex + 1 }} of {{ questions.length }}</h2>
                    </div>
                    <span v-if="answeredQuestionIds.has(Number(currentQuestion?.id))" class="rounded-full bg-teal-100 px-3 py-1 text-xs font-medium text-teal-800">Saved</span>
                </div>

                <div v-if="currentQuestion" class="space-y-4">
                    <p class="text-lg font-medium text-zinc-950">{{ currentQuestion.question_text }}</p>

                    <div v-if="currentQuestion.question_type === 'text'">
                        <textarea v-model="answerDrafts[currentQuestion.id]" rows="5" class="block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>

                    <div v-else class="space-y-2">
                        <label v-for="option in currentQuestion.answer_options" :key="option.id" class="flex items-center rounded-md border border-zinc-200 px-3 py-3">
                            <input
                                v-if="currentQuestion.question_type === 'multiple_choice'"
                                type="checkbox"
                                class="rounded border-zinc-300 text-teal-700 shadow-sm focus:ring-teal-700"
                                :checked="optionSelected(currentQuestion.id, option.id)"
                                @change="toggleMultipleOption(currentQuestion.id, option.id)"
                            />
                            <input
                                v-else
                                v-model="answerDrafts[currentQuestion.id]"
                                type="radio"
                                class="border-zinc-300 text-teal-700 shadow-sm focus:ring-teal-700"
                                :value="option.id"
                            />
                            <span class="ms-3 text-sm font-medium text-zinc-800">{{ option.option_text }}</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-between gap-3 border-t border-zinc-100 pt-4">
                    <button type="button" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-700 disabled:opacity-40" :disabled="currentQuestionIndex === 0 || isSaving" @click="currentQuestionIndex -= 1">
                        Back
                    </button>
                    <button v-if="currentQuestionIndex < questions.length - 1" type="button" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white disabled:opacity-40" :disabled="isSaving" @click="nextQuestion">
                        Save and next
                    </button>
                    <button v-else type="button" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white disabled:opacity-40" :disabled="isSaving" @click="completeQuiz">
                        Submit quiz
                    </button>
                </div>
            </div>
        </section>
    </main>
</template>
