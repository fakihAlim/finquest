<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
    Chart,
    LineController,
    LineElement,
    PointElement,
    LinearScale,
    CategoryScale,
    Filler,
    Tooltip,
} from 'chart.js';

Chart.register(LineController, LineElement, PointElement, LinearScale, CategoryScale, Filler, Tooltip);

const props = defineProps({
    labels: { type: Array, required: true },
    values: { type: Array, required: true },
    label: { type: String, default: 'Saldo (VRp)' },
    color: { type: String, default: '#0f5c5c' },
});

const canvasRef = ref(null);
let chartInstance = null;

const renderChart = () => {
    if (!canvasRef.value) return;
    if (chartInstance) {
        chartInstance.destroy();
    }

    const ctx = canvasRef.value.getContext('2d');
    const gradient = ctx.createLinearGradient(0, 0, 0, 180);
    gradient.addColorStop(0, `${props.color}33`);
    gradient.addColorStop(1, `${props.color}05`);

    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: props.labels,
            datasets: [
                {
                    label: props.label,
                    data: props.values,
                    borderColor: props.color,
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    pointRadius: 3.5,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: props.color,
                    pointBorderWidth: 2,
                    tension: 0.32,
                    fill: true,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (context) => `VRp${Math.round(Number(context.parsed.y)).toLocaleString('id-ID')}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11 } },
                },
                y: {
                    grid: { color: '#e5e0d4' },
                    ticks: {
                        font: { size: 11 },
                        callback: (val) => `VRp${Math.round(Number(val)).toLocaleString('id-ID')}`,
                    },
                },
            },
        },
    });
};

onMounted(renderChart);
watch(() => [props.labels, props.values, props.color], renderChart, { deep: true });
onBeforeUnmount(() => {
    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }
});
</script>

<template>
    <div class="relative h-48 w-full sm:h-56">
        <canvas ref="canvasRef" />
    </div>
</template>
