<script setup lang="ts">
defineProps<{
    id: string;
    heading: string;
}>();
</script>

<template>
    <section :aria-labelledby="id" class="flex flex-col gap-3">
        <h2 :id="id" class="text-lg font-bold text-ink-900 dark:text-sand-50">{{ heading }}</h2>
        <div class="flex flex-col gap-2 leading-relaxed text-ink-700 dark:text-ink-200">
            <slot />
        </div>
    </section>
</template>
