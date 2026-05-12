<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    workshops: {
        type: Array,
        default: () => [],
    },
});

const mapContainer = ref(null);
const loadError = ref('');
const activeMapMode = ref('rating');

let map = null;
let animationFrame = null;

const maplibreCssUrl = 'https://unpkg.com/maplibre-gl@5.10.0/dist/maplibre-gl.css';
const maplibreScriptUrl = 'https://unpkg.com/maplibre-gl@5.10.0/dist/maplibre-gl.js';
const topicPalette = ['#0f766e', '#2563eb', '#7c3aed', '#c2410c', '#0891b2', '#be123c', '#4d7c0f', '#a16207'];

const mappedWorkshops = computed(() => props.workshops.filter((workshop) => {
    const [longitude, latitude] = workshop.coordinates || [];

    return Number.isFinite(Number(latitude)) && Number.isFinite(Number(longitude));
}));

const geojson = computed(() => ({
    type: 'FeatureCollection',
    features: mappedWorkshops.value.map((workshop) => ({
        type: 'Feature',
        geometry: {
            type: 'Point',
            coordinates: workshop.coordinates.map((coordinate) => Number(coordinate)),
        },
        properties: {
            id: workshop.id,
            name: workshop.name,
            location: workshop.location || '',
            date: workshop.date || '',
            participants: workshop.participants,
            expectedParticipants: workshop.expected_participants,
            feedbackCount: workshop.feedback_count,
            rating: workshop.rating ?? '',
            level: workshop.level,
            weight: workshop.participants,
            curricula: (workshop.curricula || []).join(', '),
            topics: (workshop.topics || []).join(', '),
        },
    })),
}));

const topicStats = computed(() => {
    const counts = mappedWorkshops.value.reduce((items, workshop) => {
        (workshop.topics || []).forEach((topic) => {
            items[topic] = (items[topic] || 0) + 1;
        });

        return items;
    }, {});

    return Object.entries(counts)
        .sort(([first], [second]) => first.localeCompare(second))
        .map(([label, count], index) => ({
            label,
            count,
            color: topicPalette[index % topicPalette.length],
        }));
});

const topicColorFor = (topic) => topicStats.value.find((item) => item.label === topic)?.color || '#64748b';

const topicGeojson = computed(() => ({
    type: 'FeatureCollection',
    features: mappedWorkshops.value.flatMap((workshop) => {
        const topics = workshop.topics || [];
        const [longitude, latitude] = workshop.coordinates.map((coordinate) => Number(coordinate));

        return topics.map((topic, index) => {
            const offsetRadius = topics.length > 1 ? 0.0032 : 0;
            const angle = (Math.PI * 2 * index) / Math.max(1, topics.length);

            return {
                type: 'Feature',
                geometry: {
                    type: 'Point',
                    coordinates: [
                        longitude + Math.cos(angle) * offsetRadius,
                        latitude + Math.sin(angle) * offsetRadius,
                    ],
                },
                properties: {
                    id: workshop.id,
                    name: workshop.name,
                    location: workshop.location || '',
                    date: workshop.date || '',
                    participants: workshop.participants,
                    expectedParticipants: workshop.expected_participants,
                    feedbackCount: workshop.feedback_count,
                    rating: workshop.rating ?? '',
                    topic,
                    topicColor: topicColorFor(topic),
                    curricula: (workshop.curricula || []).join(', '),
                    topics: topics.join(', '),
                },
            };
        });
    }),
}));

const loadMaplibre = () => new Promise((resolve, reject) => {
    if (window.maplibregl) {
        resolve(window.maplibregl);
        return;
    }

    if (!document.querySelector(`link[href="${maplibreCssUrl}"]`)) {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = maplibreCssUrl;
        document.head.appendChild(link);
    }

    const existingScript = document.querySelector(`script[src="${maplibreScriptUrl}"]`);

    if (existingScript) {
        existingScript.addEventListener('load', () => resolve(window.maplibregl), { once: true });
        existingScript.addEventListener('error', reject, { once: true });
        return;
    }

    const script = document.createElement('script');
    script.src = maplibreScriptUrl;
    script.async = true;
    script.onload = () => resolve(window.maplibregl);
    script.onerror = reject;
    document.body.appendChild(script);
});

const levelColorExpression = [
    'match',
    ['get', 'level'],
    'high',
    '#22c55e',
    'medium',
    '#eab308',
    '#ef4444',
];

const levelStrokeExpression = (opacity) => [
    'match',
    ['get', 'level'],
    'high',
    `rgba(34, 197, 94, ${opacity})`,
    'medium',
    `rgba(234, 179, 8, ${opacity})`,
    `rgba(239, 68, 68, ${opacity})`,
];

const clusterColorExpression = [
    'case',
    ['>', ['get', 'low_count'], 0],
    '#ef4444',
    ['>', ['get', 'medium_count'], 0],
    '#eab308',
    '#22c55e',
];

const escapeHtml = (value) => String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');

const popupRow = (label, value) => value ? `<div class="impact-map-popup-meta">${label}: ${escapeHtml(value)}</div>` : '';

const ratingLayerIds = [
    'clusters-glow',
    'clusters',
    'cluster-count',
    'workshop-wave-outer',
    'workshop-wave-middle',
    'workshop-wave-inner',
    'workshop-points',
];

const topicLayerIds = ['topic-workshop-points'];

const setLayerVisibility = (layerIds, visible) => {
    if (!map) {
        return;
    }

    layerIds.forEach((layerId) => {
        if (map.getLayer(layerId)) {
            map.setLayoutProperty(layerId, 'visibility', visible ? 'visible' : 'none');
        }
    });
};

const updateMapMode = () => {
    setLayerVisibility(ratingLayerIds, activeMapMode.value === 'rating');
    setLayerVisibility(topicLayerIds, activeMapMode.value === 'topic');
};

const addImpactLayers = () => {
    map.addSource('workshops', {
        type: 'geojson',
        data: geojson.value,
        cluster: true,
        clusterRadius: 52,
        clusterMaxZoom: 11,
        clusterProperties: {
            low_count: ['+', ['case', ['==', ['get', 'level'], 'low'], 1, 0]],
            medium_count: ['+', ['case', ['==', ['get', 'level'], 'medium'], 1, 0]],
            high_count: ['+', ['case', ['==', ['get', 'level'], 'high'], 1, 0]],
        },
    });

    map.addSource('topic-workshops', {
        type: 'geojson',
        data: topicGeojson.value,
    });

    map.addLayer({
        id: 'clusters-glow',
        type: 'circle',
        source: 'workshops',
        filter: ['has', 'point_count'],
        paint: {
            'circle-color': 'rgba(0, 0, 0, 0)',
            'circle-radius': ['step', ['get', 'point_count'], 36, 3, 50, 6, 64],
            'circle-stroke-color': clusterColorExpression,
            'circle-stroke-width': 2,
            'circle-stroke-opacity': 0.32,
            'circle-blur': 0.12,
        },
    });

    map.addLayer({
        id: 'clusters',
        type: 'circle',
        source: 'workshops',
        filter: ['has', 'point_count'],
        paint: {
            'circle-color': clusterColorExpression,
            'circle-opacity': 0.5,
            'circle-radius': ['step', ['get', 'point_count'], 17, 3, 22, 6, 28],
            'circle-stroke-width': 2,
            'circle-stroke-color': '#ffffff',
        },
    });

    map.addLayer({
        id: 'cluster-count',
        type: 'symbol',
        source: 'workshops',
        filter: ['has', 'point_count'],
        layout: {
            'text-field': ['get', 'point_count_abbreviated'],
            'text-size': 13,
        },
        paint: {
            'text-color': '#ffffff',
        },
    });

    [
        ['workshop-wave-outer', 34, levelStrokeExpression(0.2), 1, 0.15],
        ['workshop-wave-middle', 24, levelStrokeExpression(0.42), 3, 0.1],
        ['workshop-wave-inner', 14, levelStrokeExpression(0.68), 5, 0.05],
    ].forEach(([id, radius, strokeColor, strokeWidth, blur]) => {
        map.addLayer({
            id,
            type: 'circle',
            source: 'workshops',
            filter: ['!', ['has', 'point_count']],
            paint: {
                'circle-radius': radius,
                'circle-color': 'rgba(0, 0, 0, 0)',
                'circle-stroke-color': strokeColor,
                'circle-stroke-width': strokeWidth,
                'circle-blur': blur,
            },
        });
    });

    map.addLayer({
        id: 'workshop-points',
        type: 'circle',
        source: 'workshops',
        filter: ['!', ['has', 'point_count']],
        paint: {
            'circle-radius': ['interpolate', ['linear'], ['get', 'participants'], 10, 7, 50, 13],
            'circle-color': levelColorExpression,
            'circle-opacity': 0.5,
            'circle-stroke-width': 2,
            'circle-stroke-color': '#ffffff',
        },
    });

    map.addLayer({
        id: 'topic-workshop-points',
        type: 'circle',
        source: 'topic-workshops',
        layout: {
            visibility: 'none',
        },
        paint: {
            'circle-radius': 10,
            'circle-color': ['get', 'topicColor'],
            'circle-opacity': 0.65,
            'circle-stroke-width': 2,
            'circle-stroke-color': '#ffffff',
        },
    });
};

const fitMapToWorkshops = () => {
    if (!map || mappedWorkshops.value.length === 0) {
        return;
    }

    const coordinates = geojson.value.features.map((feature) => feature.geometry.coordinates);

    const bounds = coordinates.reduce((currentBounds, coordinate) => {
        currentBounds.extend(coordinate);

        return currentBounds;
    }, new window.maplibregl.LngLatBounds(coordinates[0], coordinates[0]));

    map.fitBounds(bounds, {
        padding: 72,
        maxZoom: 10.5,
        duration: 0,
    });
};

const animateImpactWaves = () => {
    const waveStart = performance.now();
    const waveDuration = 2600;

    const wavePhase = (offset = 0) => ((performance.now() - waveStart + offset) % waveDuration) / waveDuration;
    const fadeOut = (t, maxOpacity) => maxOpacity * Math.pow(1 - t, 1.9);

    const updateRing = (layerId, t, baseRadius, expansion, baseWidth, maxOpacity) => {
        if (!map || !map.getLayer(layerId)) {
            return;
        }

        map.setPaintProperty(layerId, 'circle-radius', baseRadius + t * expansion);
        map.setPaintProperty(layerId, 'circle-stroke-width', Math.max(0, baseWidth * Math.pow(1 - t, 1.25)));
        map.setPaintProperty(layerId, 'circle-stroke-opacity', fadeOut(t, maxOpacity));
    };

    const tick = () => {
        const t1 = wavePhase(0);
        const t2 = wavePhase(waveDuration * 0.33);
        const t3 = wavePhase(waveDuration * 0.66);

        updateRing('workshop-wave-inner', t1, 9, 44, 7, 0.72);
        updateRing('workshop-wave-middle', t2, 9, 46, 6, 0.58);
        updateRing('workshop-wave-outer', t3, 9, 48, 5, 0.44);
        updateRing('clusters-glow', t1, 24, 66, 7, 0.48);

        animationFrame = requestAnimationFrame(tick);
    };

    tick();
};

const bindMapEvents = (maplibregl) => {
    map.on('click', 'clusters', async (event) => {
        const features = map.queryRenderedFeatures(event.point, { layers: ['clusters'] });
        const clusterId = features[0].properties.cluster_id;
        const zoom = await map.getSource('workshops').getClusterExpansionZoom(clusterId);

        map.easeTo({
            center: features[0].geometry.coordinates,
            zoom: Math.min(zoom, 13.5),
            duration: 650,
        });
    });

    map.on('click', 'workshop-points', (event) => {
        const feature = event.features[0];
        const coordinates = feature.geometry.coordinates.slice();
        const props = feature.properties;
        const rating = props.rating ? `${props.rating}/5 from ${props.feedbackCount} ratings` : 'No ratings yet';
        const attendance = Number(props.expectedParticipants) > 0
            ? `${props.participants} of ${props.expectedParticipants} expected`
            : props.participants;

        new maplibregl.Popup({ offset: 18 })
            .setLngLat(coordinates)
            .setHTML(`
                <div class="impact-map-popup-title">${escapeHtml(props.name)}</div>
                ${props.location ? `<div class="impact-map-popup-location">${escapeHtml(props.location)}</div>` : ''}
                ${popupRow('Date', props.date)}
                ${popupRow('Participants', attendance)}
                ${popupRow('Average rating', rating)}
                ${popupRow('Curricula', props.curricula)}
                ${popupRow('Topics', props.topics)}
            `)
            .addTo(map);
    });

    map.on('click', 'topic-workshop-points', (event) => {
        const feature = event.features[0];
        const coordinates = feature.geometry.coordinates.slice();
        const props = feature.properties;
        const rating = props.rating ? `${props.rating}/5 from ${props.feedbackCount} ratings` : 'No ratings yet';
        const attendance = Number(props.expectedParticipants) > 0
            ? `${props.participants} of ${props.expectedParticipants} expected`
            : props.participants;

        new maplibregl.Popup({ offset: 18 })
            .setLngLat(coordinates)
            .setHTML(`
                <div class="impact-map-popup-title">${escapeHtml(props.name)}</div>
                ${props.location ? `<div class="impact-map-popup-location">${escapeHtml(props.location)}</div>` : ''}
                ${popupRow('Topic', props.topic)}
                ${popupRow('Date', props.date)}
                ${popupRow('Participants', attendance)}
                ${popupRow('Average rating', rating)}
                ${popupRow('Curricula', props.curricula)}
            `)
            .addTo(map);
    });

    ['clusters', 'workshop-points', 'topic-workshop-points'].forEach((layerId) => {
        map.on('mouseenter', layerId, () => { map.getCanvas().style.cursor = 'pointer'; });
        map.on('mouseleave', layerId, () => { map.getCanvas().style.cursor = ''; });
    });
};

onMounted(async () => {
    try {
        const maplibregl = await loadMaplibre();

        map = new maplibregl.Map({
            container: mapContainer.value,
            center: [8.14, 50.93],
            zoom: 9.2,
            minZoom: 7.2,
            maxZoom: 13.5,
            pitch: 0,
            bearing: 0,
            maxBounds: [
                [6.7, 49.7],
                [9.3, 51.9],
            ],
            style: {
                version: 8,
                sources: {
                    osm: {
                        type: 'raster',
                        tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                        tileSize: 256,
                        attribution: '© OpenStreetMap contributors',
                    },
                },
                layers: [
                    { id: 'osm', type: 'raster', source: 'osm' },
                ],
            },
        });

        map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-right');

        map.on('load', () => {
            addImpactLayers();
            fitMapToWorkshops();
            updateMapMode();
            animateImpactWaves();
            bindMapEvents(maplibregl);
        });
    } catch (error) {
        loadError.value = 'Impact map could not be loaded.';
    }
});

onBeforeUnmount(() => {
    if (animationFrame) {
        cancelAnimationFrame(animationFrame);
    }

    if (map) {
        map.remove();
    }
});

watch(geojson, (data) => {
    if (!map?.getSource('workshops')) {
        return;
    }

    map.getSource('workshops').setData(data);
    fitMapToWorkshops();
});

watch(topicGeojson, (data) => {
    if (!map?.getSource('topic-workshops')) {
        return;
    }

    map.getSource('topic-workshops').setData(data);
});

watch(activeMapMode, () => {
    updateMapMode();
});
</script>

<template>
    <section class="relative h-[560px] overflow-hidden rounded-lg border border-zinc-200 bg-zinc-100">
        <div ref="mapContainer" class="h-full w-full"></div>

        <div class="absolute left-5 top-5 z-10 inline-flex rounded-lg bg-white/95 p-1 text-sm font-medium text-zinc-700 shadow-xl backdrop-blur">
            <button
                type="button"
                class="rounded-md px-3 py-1.5 transition"
                :class="activeMapMode === 'rating' ? 'bg-teal-700 text-white' : 'hover:bg-zinc-100'"
                @click="activeMapMode = 'rating'"
            >
                Rating
            </button>
            <button
                type="button"
                class="rounded-md px-3 py-1.5 transition"
                :class="activeMapMode === 'topic' ? 'bg-teal-700 text-white' : 'hover:bg-zinc-100'"
                @click="activeMapMode = 'topic'"
            >
                Topic
            </button>
        </div>

        <div class="absolute bottom-5 left-5 z-10 max-h-64 overflow-y-auto rounded-lg bg-white/95 px-4 py-3 text-sm text-zinc-900 shadow-xl backdrop-blur">
            <template v-if="activeMapMode === 'rating'">
                <div class="flex items-center gap-2">
                    <span class="h-3 w-3 rounded-full bg-green-500"></span>
                    Above average
                </div>
                <div class="mt-2 flex items-center gap-2">
                    <span class="h-3 w-3 rounded-full bg-yellow-500"></span>
                    Average
                </div>
                <div class="mt-2 flex items-center gap-2">
                    <span class="h-3 w-3 rounded-full bg-red-500"></span>
                    Below average
                </div>
            </template>
            <template v-else>
                <div v-for="(topic, index) in topicStats" :key="topic.label" class="flex items-center gap-2" :class="{ 'mt-2': index > 0 }">
                    <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: topic.color }"></span>
                    {{ topic.label }} - {{ topic.count }}
                </div>
            </template>
        </div>

        <div v-if="loadError" class="absolute inset-0 z-20 flex items-center justify-center bg-white/90 p-6 text-center">
            <p class="rounded-lg border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-zinc-700 shadow-sm">
                {{ loadError }}
            </p>
        </div>

        <div v-else-if="mappedWorkshops.length === 0" class="absolute inset-0 z-20 flex items-center justify-center bg-white/80 p-6 text-center">
            <p class="rounded-lg border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-zinc-700 shadow-sm">
                Add latitude and longitude to workshops to show impact points on the map.
            </p>
        </div>
    </section>
</template>

<style scoped>
:global(.maplibregl-popup-content) {
    border-radius: 14px;
    box-shadow: 0 18px 45px rgba(15, 23, 42, 0.22);
    padding: 12px 14px;
}

:global(.impact-map-popup-title) {
    font-weight: 700;
    margin-bottom: 4px;
}

:global(.impact-map-popup-location) {
    color: #475569;
    font-size: 13px;
    margin-bottom: 6px;
}

:global(.impact-map-popup-meta) {
    color: #475569;
    font-size: 12px;
    line-height: 1.45;
}
</style>
