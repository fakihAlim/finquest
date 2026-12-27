<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    id: { type: String, default: undefined },
    placeholder: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    inputClass: {
        type: String,
        default: 'mt-1.5 block min-h-[44px] w-full rounded-xl border border-[var(--color-line)] bg-white px-3.5 text-sm tabular-nums',
    },
});

const emit = defineEmits(['update:modelValue']);

const formatDots = (val) => {
    const digits = String(val ?? '').replace(/\D/g, '');
    if (digits === '') return '';
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
};

const displayValue = computed(() => formatDots(props.modelValue));

const onInput = (event) => {
    const digits = event.target.value.replace(/\D/g, '');
    const formatted = formatDots(digits);
    event.target.value = formatted;
    emit('update:modelValue', digits === '' ? '' : Number(digits));
};
</script>

<template>
    <input
        :id="id"
        type="text"
        inputmode="numeric"
        autocomplete="off"
        :value="displayValue"
        :placeholder="placeholder"
        :required="required"
        :disabled="disabled"
        :class="inputClass"
        @input="onInput"
    />
</template>
