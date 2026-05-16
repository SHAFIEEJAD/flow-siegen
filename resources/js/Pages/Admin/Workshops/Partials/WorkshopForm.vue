<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineEmits(['submit']);

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    organizations: {
        type: Array,
        default: () => [],
    },
    relatedWorkshops: {
        type: Array,
        default: () => [],
    },
    facilitators: {
        type: Array,
        default: () => [],
    },
    topics: {
        type: Array,
        default: () => [],
    },
    curricula: {
        type: Array,
        default: () => [],
    },
    quizzes: {
        type: Array,
        default: () => [],
    },
    equipment: {
        type: Array,
        default: () => [],
    },
    badges: {
        type: Array,
        default: () => [],
    },
    feedbackQuestions: {
        type: Array,
        default: () => [],
    },
    locationOptions: {
        type: Array,
        default: () => [],
    },
    submitLabel: {
        type: String,
        default: 'Save',
    },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user);
const isSuperAdmin = computed(() => currentUser.value?.type === 'super_admin');
const isMapOpen = ref(false);
const mapZoom = ref(13);
const mapCenter = ref({
    latitude: Number(props.form.latitude) || 50.8755,
    longitude: Number(props.form.longitude) || 8.0165,
});
const pinchStartDistance = ref(null);
const tileSize = 256;
const mapTileCount = 3;
const mapPixelSize = tileSize * mapTileCount;

const lonLatToPixel = (latitude, longitude, zoom) => {
    const sinLatitude = Math.sin(latitude * Math.PI / 180);
    const scale = tileSize * 2 ** zoom;

    return {
        x: ((longitude + 180) / 360) * scale,
        y: (0.5 - Math.log((1 + sinLatitude) / (1 - sinLatitude)) / (4 * Math.PI)) * scale,
    };
};

const pixelToLonLat = (x, y, zoom) => {
    const scale = tileSize * 2 ** zoom;
    const longitude = (x / scale) * 360 - 180;
    const latitude = (Math.atan(Math.sinh(Math.PI * (1 - 2 * y / scale))) * 180) / Math.PI;

    return { latitude, longitude };
};

const mapCenterPixel = computed(() => lonLatToPixel(mapCenter.value.latitude, mapCenter.value.longitude, mapZoom.value));
const mapOriginPixel = computed(() => ({
    x: Math.floor(mapCenterPixel.value.x / tileSize - 1) * tileSize,
    y: Math.floor(mapCenterPixel.value.y / tileSize - 1) * tileSize,
}));

const mapTiles = computed(() => {
    const maxTile = 2 ** mapZoom.value;
    const originTileX = Math.floor(mapOriginPixel.value.x / tileSize);
    const originTileY = Math.floor(mapOriginPixel.value.y / tileSize);
    const tiles = [];

    for (let y = 0; y < mapTileCount; y += 1) {
        for (let x = 0; x < mapTileCount; x += 1) {
            const tileX = originTileX + x;
            const tileY = originTileY + y;

            tiles.push({
                key: `${mapZoom.value}-${tileX}-${tileY}`,
                left: x * tileSize,
                top: y * tileSize,
                url: `https://tile.openstreetmap.org/${mapZoom.value}/${((tileX % maxTile) + maxTile) % maxTile}/${tileY}.png`,
            });
        }
    }

    return tiles;
});

const mapMarkerStyle = computed(() => {
    if (!props.form.latitude || !props.form.longitude) {
        return null;
    }

    const markerPixel = lonLatToPixel(Number(props.form.latitude), Number(props.form.longitude), mapZoom.value);

    return {
        left: `${((markerPixel.x - mapOriginPixel.value.x) / mapPixelSize) * 100}%`,
        top: `${((markerPixel.y - mapOriginPixel.value.y) / mapPixelSize) * 100}%`,
    };
});

const openMap = () => {
    mapCenter.value = {
        latitude: Number(props.form.latitude) || 50.8755,
        longitude: Number(props.form.longitude) || 8.0165,
    };
    isMapOpen.value = true;
};

const selectMapLocation = (event) => {
    const bounds = event.currentTarget.getBoundingClientRect();
    const x = mapOriginPixel.value.x + ((event.clientX - bounds.left) / bounds.width) * mapPixelSize;
    const y = mapOriginPixel.value.y + ((event.clientY - bounds.top) / bounds.height) * mapPixelSize;
    const coordinates = pixelToLonLat(x, y, mapZoom.value);

    props.form.latitude = coordinates.latitude.toFixed(7);
    props.form.longitude = coordinates.longitude.toFixed(7);
    mapCenter.value = coordinates;
};

const zoomMap = (step) => {
    mapZoom.value = Math.min(18, Math.max(3, mapZoom.value + step));
};

const zoomMapWithWheel = (event) => {
    zoomMap(event.deltaY > 0 ? -1 : 1);
};

const touchDistance = (touches) => {
    const [first, second] = touches;
    const x = first.clientX - second.clientX;
    const y = first.clientY - second.clientY;

    return Math.hypot(x, y);
};

const startMapTouch = (event) => {
    if (event.touches.length === 2) {
        pinchStartDistance.value = touchDistance(event.touches);
    }
};

const moveMapTouch = (event) => {
    if (event.touches.length !== 2 || !pinchStartDistance.value) {
        return;
    }

    const distance = touchDistance(event.touches);

    if (Math.abs(distance - pinchStartDistance.value) < 40) {
        return;
    }

    zoomMap(distance > pinchStartDistance.value ? 1 : -1);
    pinchStartDistance.value = distance;
};

const endMapTouch = () => {
    pinchStartDistance.value = null;
};

const facilitatorAssignment = (form, facilitatorId) => {
    let assignment = form.facilitator_assignments.find((item) => Number(item.facilitator_id) === Number(facilitatorId));

    if (!assignment) {
        assignment = {
            facilitator_id: facilitatorId,
            selected: false,
            role_in_workshop: '',
            facilitator_reflection: '',
        };

        form.facilitator_assignments.push(assignment);
    }

    assignment.facilitator_reflection ??= '';

    return assignment;
};

const canEditFacilitatorReflection = (facilitatorId) => isSuperAdmin.value || Number(currentUser.value?.id) === Number(facilitatorId);

const equipmentGroups = computed(() => Object.values(
    props.equipment.reduce((groups, item) => {
        const key = item.type || 'Other';

        groups[key] ||= {
            type: key,
            items: [],
        };

        groups[key].items.push(item);

        return groups;
    }, {}),
).sort((a, b) => a.type.localeCompare(b.type)));

const setEquipmentSelection = (form, ids, selected) => {
    const normalizedIds = ids.map((id) => Number(id));
    const current = new Set(form.equipment_ids.map((id) => Number(id)));

    normalizedIds.forEach((id) => {
        if (selected) {
            current.add(id);
        } else {
            current.delete(id);
        }
    });

    form.equipment_ids = Array.from(current);
};

const selectedCount = (form, ids) => {
    const selectedIds = new Set(form.equipment_ids.map((id) => Number(id)));

    return ids.filter((id) => selectedIds.has(Number(id))).length;
};
</script>

<template>
    <form class="space-y-4" @submit.prevent="$emit('submit')">
        <details open class="group overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4">
                <h2 class="text-base font-semibold text-zinc-950">Core details</h2>
                <span class="text-sm font-medium text-zinc-500 group-open:hidden">Expand</span>
                <span class="text-sm font-medium text-zinc-500 group-open:inline hidden">Collapse</span>
            </summary>

            <div class="space-y-4 border-t border-zinc-100 p-5">

            <div>
                <InputLabel for="title" value="Title" />
                <TextInput id="title" v-model="form.title" class="mt-1 block w-full" required autofocus />
                <InputError class="mt-2" :message="form.errors.title" />
            </div>

            <div>
                <InputLabel for="description" value="Description" />
                <textarea id="description" v-model="form.description" rows="4" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                <InputError class="mt-2" :message="form.errors.description" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="organization_id" value="Organization" />
                    <select id="organization_id" v-model="form.organization_id" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                        <option value="">Select organization</option>
                        <option v-for="organization in organizations" :key="organization.id" :value="organization.id">
                            {{ organization.name }}{{ organization.type ? ` (${organization.type})` : '' }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.organization_id" />
                </div>
                <div>
                    <InputLabel for="related_workshop_id" value="Related workshop" />
                    <select id="related_workshop_id" v-model="form.related_workshop_id" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">No related workshop</option>
                        <option v-for="workshop in relatedWorkshops" :key="workshop.id" :value="workshop.id">
                            {{ workshop.title }}{{ workshop.workshop_date ? ` (${workshop.workshop_date})` : '' }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.related_workshop_id" />
                </div>
            </div>
            </div>
        </details>

        <details open class="group overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4">
                <h2 class="text-base font-semibold text-zinc-950">Schedule and logistics</h2>
                <span class="text-sm font-medium text-zinc-500 group-open:hidden">Expand</span>
                <span class="text-sm font-medium text-zinc-500 group-open:inline hidden">Collapse</span>
            </summary>

            <div class="space-y-4 border-t border-zinc-100 p-5">

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <InputLabel for="workshop_date" value="Date" />
                    <TextInput id="workshop_date" v-model="form.workshop_date" type="date" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.workshop_date" />
                </div>
                <div>
                    <InputLabel for="starting_time" value="Start time" />
                    <TextInput id="starting_time" v-model="form.starting_time" type="time" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.starting_time" />
                </div>
                <div>
                    <InputLabel for="ending_time" value="End time" />
                    <TextInput id="ending_time" v-model="form.ending_time" type="time" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.ending_time" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="workshop_location" value="Workshop location" />
                    <TextInput id="workshop_location" v-model="form.workshop_location" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.workshop_location" />
                </div>
                <div>
                    <InputLabel for="indoor_or_outdoor" value="Setting" />
                    <select id="indoor_or_outdoor" v-model="form.indoor_or_outdoor" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select setting</option>
                        <option v-for="option in locationOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.indoor_or_outdoor" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <InputLabel for="latitude" value="Latitude" />
                    <TextInput id="latitude" v-model="form.latitude" type="number" step="0.0000001" min="-90" max="90" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.latitude" />
                </div>
                <div>
                    <InputLabel for="longitude" value="Longitude" />
                    <TextInput id="longitude" v-model="form.longitude" type="number" step="0.0000001" min="-180" max="180" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.longitude" />
                </div>
                <div>
                    <InputLabel value="Map" />
                    <button type="button" class="mt-1 block h-[42px] w-full rounded-md bg-teal-700 px-3 text-sm font-medium text-white shadow-sm hover:bg-teal-800" @click="openMap">
                        Select from map
                    </button>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <label class="flex items-center rounded-md border border-zinc-200 px-3 py-2">
                    <Checkbox v-model:checked="form.power_available" />
                    <span class="ms-2 text-sm text-zinc-700">Power available</span>
                </label>
                <label class="flex items-center rounded-md border border-zinc-200 px-3 py-2">
                    <Checkbox v-model:checked="form.toilet_available" />
                    <span class="ms-2 text-sm text-zinc-700">Toilet available</span>
                </label>
                <label class="flex items-center rounded-md border border-zinc-200 px-3 py-2">
                    <Checkbox v-model:checked="form.wifi_available" />
                    <span class="ms-2 text-sm text-zinc-700">Wi-Fi available</span>
                </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="weather_condition" value="Weather condition" />
                    <TextInput id="weather_condition" v-model="form.weather_condition" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.weather_condition" />
                </div>
                <div>
                    <InputLabel for="bus_parking_condition" value="Bus parking condition" />
                    <textarea id="bus_parking_condition" v-model="form.bus_parking_condition" rows="2" class="mt-1 block w-full rounded-md border-zinc-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    <InputError class="mt-2" :message="form.errors.bus_parking_condition" />
                </div>
            </div>
            </div>
        </details>

        <div v-if="isMapOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/50 px-4 py-6">
            <div class="w-full max-w-3xl overflow-hidden rounded-lg bg-white shadow-xl">
                <div class="flex flex-col gap-3 border-b border-zinc-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-zinc-950">Select workshop location</h2>
                        <p class="mt-1 text-sm text-zinc-500">Click the map to update latitude and longitude.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-700" @click="zoomMap(-1)">
                            -
                        </button>
                        <span class="min-w-10 text-center text-sm font-medium text-zinc-600">{{ mapZoom }}</span>
                        <button type="button" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-700" @click="zoomMap(1)">
                            +
                        </button>
                    </div>
                </div>

                <button
                    type="button"
                    class="relative block aspect-[4/3] w-full cursor-crosshair touch-none overflow-hidden bg-zinc-100 text-left"
                    @click="selectMapLocation"
                    @touchstart.passive="startMapTouch"
                    @touchmove.prevent="moveMapTouch"
                    @touchend="endMapTouch"
                    @wheel.prevent="zoomMapWithWheel"
                >
                    <img
                        v-for="tile in mapTiles"
                        :key="tile.key"
                        :src="tile.url"
                        alt=""
                        class="absolute h-1/3 w-1/3 select-none"
                        draggable="false"
                        :style="{ left: `${(tile.left / mapPixelSize) * 100}%`, top: `${(tile.top / mapPixelSize) * 100}%` }"
                    />
                    <span v-if="mapMarkerStyle" class="absolute h-5 w-5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-teal-700 shadow" :style="mapMarkerStyle"></span>
                </button>

                <div class="flex flex-col gap-3 border-t border-zinc-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-zinc-600">
                        {{ form.latitude || 'No latitude' }}, {{ form.longitude || 'No longitude' }}
                    </p>
                    <button type="button" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white" @click="isMapOpen = false">
                        Done
                    </button>
                </div>
            </div>
        </div>

        <details open class="group overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4">
                <h2 class="text-base font-semibold text-zinc-950">Participants and feedback</h2>
                <span class="text-sm font-medium text-zinc-500 group-open:hidden">Expand</span>
                <span class="text-sm font-medium text-zinc-500 group-open:inline hidden">Collapse</span>
            </summary>

            <div class="space-y-4 border-t border-zinc-100 p-5">

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <InputLabel for="expected_participants_count" value="Expected participants" />
                    <TextInput id="expected_participants_count" v-model="form.expected_participants_count" type="number" min="0" class="mt-1 block w-full" />
                    <InputError class="mt-2" :message="form.errors.expected_participants_count" />
                </div>
                <div>
                    <InputLabel for="actual_participants_count" value="Actual participants" />
                    <TextInput id="actual_participants_count" v-model="form.actual_participants_count" type="number" min="0" readonly class="mt-1 block w-full bg-zinc-50 text-zinc-500" />
                    <p class="mt-1 text-xs text-zinc-500">Calculated from registered workshop participants.</p>
                    <InputError class="mt-2" :message="form.errors.actual_participants_count" />
                </div>
                <div>
                    <InputLabel for="received_feedback_count" value="Received feedback" />
                    <TextInput id="received_feedback_count" v-model="form.received_feedback_count" type="number" min="0" readonly class="mt-1 block w-full bg-zinc-50 text-zinc-500" />
                    <p class="mt-1 text-xs text-zinc-500">Calculated from submitted feedback records.</p>
                    <InputError class="mt-2" :message="form.errors.received_feedback_count" />
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-[minmax(0,18rem)_1fr]">
                <label class="flex h-fit items-center rounded-md border border-zinc-200 px-3 py-2">
                    <Checkbox v-model:checked="form.is_dynamic_feedback" />
                    <span class="ms-2 text-sm text-zinc-700">Use dynamic feedback questions</span>
                </label>

                <div v-if="form.is_dynamic_feedback" class="rounded-md border border-zinc-200 p-3">
                    <InputLabel value="Feedback questions" />
                    <div class="mt-2 grid gap-2 md:grid-cols-2">
                        <label v-for="question in feedbackQuestions" :key="question.id" class="flex items-start rounded-md border border-zinc-100 px-3 py-2">
                            <Checkbox :value="question.id" v-model:checked="form.feedback_question_ids" class="mt-0.5" />
                            <span class="ms-2 text-sm text-zinc-700">{{ question.title }} <span class="text-zinc-500">({{ question.question_type }})</span></span>
                        </label>
                    </div>
                    <InputError class="mt-2" :message="form.errors.feedback_question_ids" />
                </div>
            </div>
            </div>
        </details>

        <details open class="group overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4">
                <h2 class="text-base font-semibold text-zinc-950">Facilitators</h2>
                <span class="text-sm font-medium text-zinc-500 group-open:hidden">Expand</span>
                <span class="text-sm font-medium text-zinc-500 group-open:inline hidden">Collapse</span>
            </summary>

            <div class="space-y-4 border-t border-zinc-100 p-5">

            <div class="space-y-2">
                <div v-for="facilitator in facilitators" :key="facilitator.id" class="space-y-3 rounded-md border border-zinc-200 px-3 py-3">
                    <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(12rem,18rem)] sm:items-center">
                        <label class="flex min-w-0 items-center">
                            <Checkbox v-model:checked="facilitatorAssignment(form, facilitator.id).selected" />
                            <span class="ms-2 truncate text-sm font-medium text-zinc-800">{{ facilitator.name }}</span>
                        </label>
                        <TextInput
                            v-model="facilitatorAssignment(form, facilitator.id).role_in_workshop"
                            class="block w-full"
                            placeholder="Role in workshop"
                            :disabled="!facilitatorAssignment(form, facilitator.id).selected"
                        />
                    </div>
                    <div :class="{ 'opacity-60': !facilitatorAssignment(form, facilitator.id).selected || !canEditFacilitatorReflection(facilitator.id) }">
                        <InputLabel :for="`facilitator_reflection_${facilitator.id}`" value="Facilitator reflection" />
                        <textarea
                            :id="`facilitator_reflection_${facilitator.id}`"
                            v-model="facilitatorAssignment(form, facilitator.id).facilitator_reflection"
                            rows="4"
                            class="mt-1 block w-full rounded-md border-zinc-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="Add observations about atmosphere, learning progress, blockers, and follow-up ideas."
                            :disabled="!facilitatorAssignment(form, facilitator.id).selected || !canEditFacilitatorReflection(facilitator.id)"
                        ></textarea>
                    </div>
                </div>
            </div>
            <InputError class="mt-2" :message="form.errors.facilitator_assignments" />
            </div>
        </details>

        <details open class="group overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4">
                <h2 class="text-base font-semibold text-zinc-950">Topics and curricula</h2>
                <span class="text-sm font-medium text-zinc-500 group-open:hidden">Expand</span>
                <span class="text-sm font-medium text-zinc-500 group-open:inline hidden">Collapse</span>
            </summary>

            <div class="space-y-4 border-t border-zinc-100 p-5">

            <div>
                <InputLabel value="Topics" />
                <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <label v-for="topic in topics" :key="topic.id" class="flex items-center rounded-md border border-zinc-200 px-3 py-2">
                        <Checkbox :value="topic.id" v-model:checked="form.topic_ids" />
                        <span class="ms-2 text-sm text-zinc-700">{{ topic.title }}</span>
                    </label>
                </div>
                <InputError class="mt-2" :message="form.errors.topic_ids" />
            </div>

            <div>
                <InputLabel value="Curricula" />
                <div class="mt-2 grid gap-2 lg:grid-cols-2">
                    <label v-for="curriculum in curricula" :key="curriculum.id" class="flex items-center rounded-md border border-zinc-200 px-3 py-2">
                        <Checkbox :value="curriculum.id" v-model:checked="form.curriculum_ids" />
                        <span class="ms-2 text-sm text-zinc-700">
                            {{ curriculum.title }} <span class="text-zinc-500">v{{ curriculum.version }}</span>
                        </span>
                    </label>
                </div>
                <InputError class="mt-2" :message="form.errors.curriculum_ids" />
            </div>

            <div>
                <InputLabel value="Workshop quizzes" />
                <div class="mt-2 grid gap-2 lg:grid-cols-2">
                    <label v-for="quiz in quizzes" :key="quiz.id" class="flex items-start rounded-md border border-zinc-200 px-3 py-2">
                        <Checkbox :value="quiz.id" v-model:checked="form.quiz_ids" class="mt-0.5" />
                        <span class="ms-2 text-sm text-zinc-700">
                            <span class="block font-medium text-zinc-900">{{ quiz.title }}</span>
                            <span class="text-zinc-500">
                                {{ quiz.curriculum?.title || 'No curriculum' }}{{ quiz.quiz_type ? `, ${quiz.quiz_type}` : '' }}{{ quiz.questions_count !== undefined ? `, ${quiz.questions_count} questions` : '' }}
                            </span>
                        </span>
                    </label>
                </div>
                <InputError class="mt-2" :message="form.errors.quiz_ids" />
            </div>
            </div>
        </details>

        <details open class="group overflow-hidden rounded-lg border border-zinc-200 bg-white">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4">
                <h2 class="text-base font-semibold text-zinc-950">Equipment and badges</h2>
                <span class="text-sm font-medium text-zinc-500 group-open:hidden">Expand</span>
                <span class="text-sm font-medium text-zinc-500 group-open:inline hidden">Collapse</span>
            </summary>

            <div class="space-y-4 border-t border-zinc-100 p-5">

            <div>
                <div class="flex items-center justify-between gap-3">
                    <InputLabel value="Equipment" />
                    <div class="flex gap-2">
                        <button type="button" class="rounded-md border border-zinc-300 px-2 py-1 text-xs font-medium text-zinc-700 hover:border-teal-700 hover:text-teal-800" @click="setEquipmentSelection(form, equipment.map((item) => item.id), true)">
                            Select all
                        </button>
                        <button type="button" class="rounded-md border border-zinc-300 px-2 py-1 text-xs font-medium text-zinc-700 hover:border-teal-700 hover:text-teal-800" @click="setEquipmentSelection(form, equipment.map((item) => item.id), false)">
                            Clear
                        </button>
                    </div>
                </div>
                <div class="mt-2 space-y-3">
                    <div v-for="group in equipmentGroups" :key="group.type" class="rounded-md border border-zinc-200 p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-medium text-zinc-900">
                                {{ group.type }}
                                <span class="font-normal text-zinc-500">{{ selectedCount(form, group.items.map((item) => item.id)) }}/{{ group.items.length }} selected</span>
                            </p>
                            <div class="flex gap-2">
                                <button type="button" class="rounded-md border border-zinc-300 px-2 py-1 text-xs font-medium text-zinc-700 hover:border-teal-700 hover:text-teal-800" @click="setEquipmentSelection(form, group.items.map((item) => item.id), true)">
                                    Select group
                                </button>
                                <button type="button" class="rounded-md border border-zinc-300 px-2 py-1 text-xs font-medium text-zinc-700 hover:border-teal-700 hover:text-teal-800" @click="setEquipmentSelection(form, group.items.map((item) => item.id), false)">
                                    Clear group
                                </button>
                            </div>
                        </div>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            <label v-for="item in group.items" :key="item.id" class="flex items-center rounded-md border border-zinc-100 px-3 py-2">
                                <Checkbox :value="item.id" v-model:checked="form.equipment_ids" />
                                <span class="ms-2 text-sm text-zinc-700">{{ item.name }}</span>
                            </label>
                        </div>
                    </div>
                </div>
                <InputError class="mt-2" :message="form.errors.equipment_ids" />
            </div>

            <div>
                <InputLabel value="Badges" />
                <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <label v-for="badge in badges" :key="badge.id" class="flex items-center rounded-md border border-zinc-200 px-3 py-2">
                        <Checkbox :value="badge.id" v-model:checked="form.badge_ids" />
                        <span class="ms-2 text-sm text-zinc-700">{{ badge.title }} ({{ badge.points }} pts)</span>
                    </label>
                </div>
                <InputError class="mt-2" :message="form.errors.badge_ids" />
            </div>
            </div>
        </details>

        <div class="flex justify-end gap-3 rounded-lg border border-zinc-200 bg-white p-5">
            <Link :href="route('admin.workshops.index')" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-700">
                Cancel
            </Link>
            <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                {{ submitLabel }}
            </PrimaryButton>
        </div>
    </form>
</template>
