<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Alert from '@/components/ui/Alert.vue';

/**
 * Session messages shared by HandleInertiaRequests: `flash.success` and `flash.error` (e.g. the reason a suspended
 * member was signed out). Pages show `flash.status` themselves, since Fortify uses it for codes too.
 */
const page = usePage();

const flash = computed(() => page.props.flash);
</script>

<template>
    <div v-if="flash.success || flash.error" class="mb-6 flex flex-col gap-3">
        <Alert v-if="flash.error" variant="error">{{ flash.error }}</Alert>
        <Alert v-if="flash.success" variant="success">{{ flash.success }}</Alert>
    </div>
</template>
