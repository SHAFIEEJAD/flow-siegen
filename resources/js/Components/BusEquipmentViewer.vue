<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import * as THREE from 'three';
import { MTLLoader } from 'three/addons/loaders/MTLLoader.js';
import { OBJLoader } from 'three/addons/loaders/OBJLoader.js';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const props = defineProps({
    equipment: {
        type: Array,
        default: () => [],
    },
});

const viewport = ref(null);
const loadingState = ref('Loading 3D bus model');
const selectedEquipmentId = ref(null);
const isCeilingHidden = ref(false);
const reportForm = useForm({
    notes: '',
});

let renderer = null;
let scene = null;
let camera = null;
let controls = null;
let bus = null;
let resizeObserver = null;
let animationFrame = null;
let raycaster = null;
let mouse = null;
let hoveredMesh = null;
let blinkClock = 0;

const ceilingMeshNames = ['Körper1:6', 'Körper1:7', 'Körper1:8'];
const equipmentMeshNames = ['Körper8:1', 'Körper7:1', 'Körper9:1', 'Körper10:1', 'Körper11:1', 'Körper12'];
const meshEquipmentMap = new Map();
const equipmentMeshMap = new Map();
const ceilingMeshes = [];
const clickableMeshes = [];

const equipmentSlots = computed(() => props.equipment.slice(0, equipmentMeshNames.length));
const selectedEquipment = computed(() => props.equipment.find((item) => Number(item.id) === Number(selectedEquipmentId.value)));

const statusColor = (equipment) => {
    if (!equipment) {
        return 0xfacc15;
    }

    if (Number(equipment.issue_count || 0) > 0 || ['maintenance', 'unavailable', 'out_of_service'].includes(equipment.status)) {
        return 0xef4444;
    }

    if (equipment.status === 'in_use') {
        return 0x2563eb;
    }

    return 0x22c55e;
};

const statusText = (equipment) => {
    if (!equipment) {
        return 'Unassigned';
    }

    if (equipment.status === 'unavailable' && Number(equipment.issue_count || 0) > 0) {
        return `${equipment.issue_count} open issue${Number(equipment.issue_count) === 1 ? '' : 's'}`;
    }

    return equipment.status || 'available';
};

const selectedMesh = () => selectedEquipmentId.value ? equipmentMeshMap.get(Number(selectedEquipmentId.value)) : null;

const applyMeshMaterial = (mesh, equipment) => {
    if (!mesh.material) {
        return;
    }

    mesh.material = mesh.material.clone();
    mesh.material.color.setHex(statusColor(equipment));
    mesh.material.emissive = new THREE.Color(0x000000);
    mesh.material.userData.baseColor = mesh.material.color.clone();
};

const selectEquipment = (equipmentId) => {
    selectedEquipmentId.value = Number(equipmentId);
};

const reportSelectedIssue = () => {
    if (!selectedEquipment.value) {
        return;
    }

    reportForm.post(route('admin.equipment.report-issue', selectedEquipment.value.id), {
        preserveScroll: true,
        onSuccess: () => reportForm.reset('notes'),
    });
};

const toggleCeiling = () => {
    isCeilingHidden.value = !isCeilingHidden.value;
    ceilingMeshes.forEach((mesh) => {
        mesh.visible = !isCeilingHidden.value;
    });
};

const resizeRenderer = () => {
    if (!renderer || !camera || !viewport.value) {
        return;
    }

    const { clientWidth, clientHeight } = viewport.value;

    renderer.setSize(clientWidth, clientHeight);
    camera.aspect = clientWidth / Math.max(1, clientHeight);
    camera.updateProjectionMatrix();
};

const setupRenderer = () => {
    scene = new THREE.Scene();
    scene.background = new THREE.Color(0xf4f4f5);

    camera = new THREE.PerspectiveCamera(60, 1, 0.1, 1000);
    camera.position.set(5, 3, 8);

    renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    viewport.value.appendChild(renderer.domElement);

    const ambientLight = new THREE.AmbientLight(0xffffff, 0.7);
    scene.add(ambientLight);

    const directionalLight = new THREE.DirectionalLight(0xffffff, 0.9);
    directionalLight.position.set(8, 10, 8);
    scene.add(directionalLight);

    controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.05;
    controls.minDistance = 2;
    controls.maxDistance = 28;

    raycaster = new THREE.Raycaster();
    mouse = new THREE.Vector2();

    resizeObserver = new ResizeObserver(resizeRenderer);
    resizeObserver.observe(viewport.value);
    resizeRenderer();
};

const loadBusModel = () => {
    const mtlLoader = new MTLLoader();
    mtlLoader.setPath('/models/bus/');
    mtlLoader.load('Bus_14_open.mtl', (materials) => {
        materials.preload();

        const objLoader = new OBJLoader();
        objLoader.setMaterials(materials);
        objLoader.setPath('/models/bus/');
        objLoader.load('Bus_14_open.obj', (object) => {
            bus = object;
            bus.scale.set(0.006, 0.006, 0.006);
            bus.position.set(0, 0, 0);

            object.traverse((child) => {
                if (!child.isMesh) {
                    return;
                }

                if (ceilingMeshNames.includes(child.name)) {
                    ceilingMeshes.push(child);
                }

                const slotIndex = equipmentMeshNames.indexOf(child.name);

                if (slotIndex >= 0) {
                    const equipment = equipmentSlots.value[slotIndex];

                    clickableMeshes.push(child);
                    applyMeshMaterial(child, equipment);

                    if (equipment) {
                        meshEquipmentMap.set(child, equipment);
                        equipmentMeshMap.set(Number(equipment.id), child);
                    }
                }
            });

            scene.add(bus);

            const bounds = new THREE.Box3().setFromObject(bus);
            const center = bounds.getCenter(new THREE.Vector3());

            controls.target.copy(center);
            controls.update();
            camera.lookAt(center);

            if (equipmentSlots.value[0]) {
                selectedEquipmentId.value = equipmentSlots.value[0].id;
            }

            loadingState.value = '';
        }, undefined, () => {
            loadingState.value = '3D bus model could not be loaded.';
        });
    }, undefined, () => {
        loadingState.value = '3D bus materials could not be loaded.';
    });
};

const updateMouseFromEvent = (event) => {
    const rect = renderer.domElement.getBoundingClientRect();

    mouse.x = ((event.clientX - rect.left) / rect.width) * 2 - 1;
    mouse.y = -((event.clientY - rect.top) / rect.height) * 2 + 1;
};

const onPointerMove = (event) => {
    if (!renderer || !raycaster || !camera) {
        return;
    }

    updateMouseFromEvent(event);
    raycaster.setFromCamera(mouse, camera);

    const hit = raycaster.intersectObjects(clickableMeshes, false)[0]?.object || null;

    hoveredMesh = hit;
    renderer.domElement.style.cursor = hit ? 'pointer' : 'default';
};

const onClick = (event) => {
    if (!hoveredMesh) {
        onPointerMove(event);
    }

    const equipment = hoveredMesh ? meshEquipmentMap.get(hoveredMesh) : null;

    if (equipment) {
        selectEquipment(equipment.id);
    }
};

const animate = () => {
    animationFrame = requestAnimationFrame(animate);
    controls?.update();

    const mesh = selectedMesh();

    clickableMeshes.forEach((item) => {
        if (item.material?.emissive) {
            item.material.emissive.setHex(0x000000);
        }
    });

    if (mesh?.material?.emissive) {
        blinkClock += 0.04;
        const intensity = (Math.sin(blinkClock * Math.PI) + 1) / 2;
        mesh.material.emissive.setRGB(0.45 * intensity, 0.36 * intensity, 0.08 * intensity);
    }

    renderer?.render(scene, camera);
};

const disposeScene = () => {
    if (animationFrame) {
        cancelAnimationFrame(animationFrame);
    }

    resizeObserver?.disconnect();
    renderer?.domElement?.removeEventListener('pointermove', onPointerMove);
    renderer?.domElement?.removeEventListener('click', onClick);

    bus?.traverse((child) => {
        child.geometry?.dispose?.();

        if (Array.isArray(child.material)) {
            child.material.forEach((material) => material.dispose?.());
        } else {
            child.material?.dispose?.();
        }
    });

    controls?.dispose();
    renderer?.dispose();
    renderer?.domElement?.remove();
};

watch(equipmentSlots, () => {
    clickableMeshes.forEach((mesh, index) => {
        const equipment = equipmentSlots.value[index];

        applyMeshMaterial(mesh, equipment);
        meshEquipmentMap.set(mesh, equipment);

        if (equipment) {
            equipmentMeshMap.set(Number(equipment.id), mesh);
        }
    });
});

onMounted(async () => {
    await nextTick();
    setupRenderer();
    renderer.domElement.addEventListener('pointermove', onPointerMove);
    renderer.domElement.addEventListener('click', onClick);
    loadBusModel();
    animate();
});

onBeforeUnmount(disposeScene);
</script>

<template>
    <section class="grid items-stretch overflow-hidden rounded-lg border border-zinc-200 bg-white lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="relative min-h-[520px] bg-zinc-100">
            <div ref="viewport" class="absolute inset-0 h-full w-full"></div>

            <div class="absolute left-4 top-4 flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rounded-md bg-zinc-950/80 px-3 py-2 text-sm font-medium text-white shadow-lg backdrop-blur"
                    @click="toggleCeiling"
                >
                    {{ isCeilingHidden ? 'Show ceiling' : 'Hide ceiling' }}
                </button>
            </div>

            <div v-if="loadingState" class="absolute inset-0 flex items-center justify-center bg-white/80 p-6 text-center">
                <p class="rounded-lg border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-zinc-700 shadow-sm">
                    {{ loadingState }}
                </p>
            </div>
        </div>

        <aside class="border-t border-zinc-200 p-5 lg:border-l lg:border-t-0">
            <div>
                <p class="text-sm font-medium text-teal-700">Mobile FabLab bus</p>
                <h3 class="mt-1 text-lg font-semibold text-zinc-950">Integrated equipment</h3>
            </div>

            <div v-if="selectedEquipment" class="mt-4 rounded-lg border border-zinc-200 bg-zinc-50 p-4">
                <p class="text-sm font-semibold text-zinc-950">{{ selectedEquipment.name }}</p>
                <p class="mt-1 text-sm text-zinc-600">{{ selectedEquipment.type }}{{ selectedEquipment.model ? ` · ${selectedEquipment.model}` : '' }}</p>
                <p class="mt-2 text-sm text-zinc-500">{{ statusText(selectedEquipment) }}</p>

                <form class="mt-4 flex flex-col gap-2 sm:flex-row" @submit.prevent="reportSelectedIssue">
                    <input
                        v-model="reportForm.notes"
                        type="text"
                        class="min-w-0 flex-1 rounded-md border-zinc-300 text-sm shadow-sm focus:border-teal-700 focus:ring-teal-700"
                        placeholder="Describe the issue"
                    />
                    <button
                        type="submit"
                        class="rounded-md bg-zinc-950 px-3 py-2 text-sm font-medium text-white transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="reportForm.processing"
                    >
                        Report Issue
                    </button>
                </form>
                <p v-if="reportForm.errors.notes" class="mt-2 text-xs text-red-600">{{ reportForm.errors.notes }}</p>
            </div>

            <div class="mt-5 space-y-2">
                <button
                    v-for="item in equipmentSlots"
                    :key="item.id"
                    type="button"
                    class="flex w-full items-center justify-between gap-3 rounded-md border px-3 py-2 text-left text-sm transition"
                    :class="Number(selectedEquipmentId) === Number(item.id)
                        ? 'border-teal-700 bg-teal-50 text-zinc-950'
                        : 'border-zinc-200 text-zinc-700 hover:bg-zinc-50'"
                    @click="selectEquipment(item.id)"
                >
                    <span>
                        <span class="block font-medium">{{ item.name }}</span>
                        <span class="block text-xs text-zinc-500">{{ item.location || 'Bus interior' }}</span>
                    </span>
                    <span
                        class="h-3 w-3 shrink-0 rounded-full"
                        :class="Number(item.issue_count || 0) > 0 || ['maintenance', 'unavailable', 'out_of_service'].includes(item.status)
                            ? 'bg-red-500'
                            : item.status === 'in_use'
                                ? 'bg-blue-600'
                                : 'bg-green-500'"
                    ></span>
                </button>
            </div>

            <p v-if="equipment.length > equipmentSlots.length" class="mt-4 text-xs text-zinc-500">
                Showing {{ equipmentSlots.length }} mapped equipment positions from {{ equipment.length }} registered items.
            </p>
        </aside>
    </section>
</template>
