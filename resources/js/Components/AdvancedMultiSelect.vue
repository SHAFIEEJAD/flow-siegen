<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
    options: {
        type: Array,
        default: () => [],
    },
    valueKey: {
        type: String,
        default: 'id',
    },
    labelKey: {
        type: String,
        default: 'title',
    },
    subtitleKey: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: 'Select options',
    },
    searchPlaceholder: {
        type: String,
        default: 'Search options',
    },
});

const emit = defineEmits(['update:modelValue']);

const root = ref(null);
const isOpen = ref(false);
const search = ref('');

const optionValue = (option) => option[props.valueKey];
const optionLabel = (option) => option[props.labelKey] || '';
const optionSubtitle = (option) => props.subtitleKey ? option[props.subtitleKey] : '';

const selectedValueSet = computed(() => new Set(props.modelValue.map((value) => String(value))));

const selectedOptions = computed(() => props.options.filter((option) => selectedValueSet.value.has(String(optionValue(option)))));

const filteredOptions = computed(() => {
    const query = search.value.trim().toLowerCase();

    if (!query) {
        return props.options;
    }

    return props.options.filter((option) => optionLabel(option).toLowerCase().includes(query));
});

const isSelected = (option) => selectedValueSet.value.has(String(optionValue(option)));

const toggleOption = (option) => {
    const value = optionValue(option);

    if (isSelected(option)) {
        emit('update:modelValue', props.modelValue.filter((item) => String(item) !== String(value)));
        return;
    }

    emit('update:modelValue', [...props.modelValue, value]);
};

const removeOption = (value) => {
    emit('update:modelValue', props.modelValue.filter((item) => String(item) !== String(value)));
};

const clearSelection = () => {
    emit('update:modelValue', []);
};

const closeOnOutsideClick = (event) => {
    if (!root.value?.contains(event.target)) {
        isOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', closeOnOutsideClick);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', closeOnOutsideClick);
});
</script>

<template>
    <div ref="root" class="relative" :class="isOpen ? 'z-[10000]' : 'z-0'">
        <button
            type="button"
            class="flex min-h-[42px] w-full items-center justify-between gap-3 rounded-md border border-zinc-300 bg-white px-3 py-2 text-left text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
            :aria-expanded="isOpen"
            @click="isOpen = !isOpen"
        >
            <span v-if="selectedOptions.length" class="flex flex-wrap gap-1.5">
                <span
                    v-for="option in selectedOptions"
                    :key="optionValue(option)"
                    class="inline-flex items-center gap-1 rounded-full bg-teal-100 px-2.5 py-1 text-xs font-medium text-teal-800"
                    @click.stop
                >
                    {{ optionLabel(option) }}
                    <span
                        role="button"
                        tabindex="0"
                        class="text-teal-700 hover:text-teal-950"
                        @click.stop="removeOption(optionValue(option))"
                        @keydown.enter.stop.prevent="removeOption(optionValue(option))"
                    >
                        x
                    </span>
                </span>
            </span>
            <span v-else class="text-zinc-500">{{ placeholder }}</span>
            <span class="shrink-0 text-zinc-400">v</span>
        </button>

        <div v-if="isOpen" class="absolute left-0 top-full z-[10001] mt-2 w-full overflow-hidden rounded-md border border-zinc-200 bg-white shadow-xl">
            <div class="border-b border-zinc-100 p-2">
                <input
                    v-model="search"
                    type="search"
                    class="block w-full rounded-md border-zinc-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    :placeholder="searchPlaceholder"
                    @click.stop
                />
                <div v-if="selectedOptions.length" class="mt-2 flex flex-wrap gap-1.5">
                    <span
                        v-for="option in selectedOptions"
                        :key="`selected-${optionValue(option)}`"
                        class="inline-flex items-center gap-1 rounded-full bg-teal-100 px-2.5 py-1 text-xs font-medium text-teal-800"
                    >
                        {{ optionLabel(option) }}
                        <button type="button" class="text-teal-700 hover:text-teal-950" @click="removeOption(optionValue(option))">
                            x
                        </button>
                    </span>
                </div>
            </div>

            <div class="max-h-60 overflow-y-auto p-1">
                <button
                    v-for="option in filteredOptions"
                    :key="optionValue(option)"
                    type="button"
                    class="flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-sm hover:bg-zinc-50"
                    :class="isSelected(option) ? 'font-semibold text-teal-800' : 'text-zinc-700'"
                    @click="toggleOption(option)"
                >
                    <span>
                        <span class="block">{{ optionLabel(option) }}</span>
                        <span v-if="optionSubtitle(option)" class="block text-xs font-normal text-zinc-500">{{ optionSubtitle(option) }}</span>
                    </span>
                    <span v-if="isSelected(option)" class="text-xs font-medium text-teal-700">Selected</span>
                </button>

                <p v-if="filteredOptions.length === 0" class="px-3 py-4 text-center text-sm text-zinc-500">
                    No matching options.
                </p>
            </div>

            <div class="flex items-center justify-between border-t border-zinc-100 px-3 py-2">
                <span class="text-xs text-zinc-500">{{ selectedOptions.length }} selected</span>
                <button type="button" class="text-xs font-medium text-zinc-700 hover:text-teal-800" @click="clearSelection">
                    Clear
                </button>
            </div>
        </div>
    </div>
</template>
