<script setup lang="ts">
import { CircleCheck } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { AppRequirementsData } from '@/components/pages/types';
import SectionShell from '@/components/site/SectionShell.vue';
import { formatFileSize } from '@/lib/format';
import type { SectionComponentProps } from '@/types';

/**
 * `app_requirements` (/app): what a phone needs. `{size}` in a line becomes the current APK's size in the page's
 * locale (the presenter drops that line while no release is published).
 */
const props = defineProps<SectionComponentProps<AppRequirementsData>>();
const { locale } = useI18n();

const items = computed(() => {
    const size = formatFileSize(props.section.data.size_bytes, locale.value);

    return props.section.data.items.map((item) => item.replaceAll('{size}', size));
});
</script>

<template>
    <SectionShell :section="section" width="narrow">
        <ul class="flex flex-col gap-3">
            <li
                v-for="(item, index) in items"
                :key="index"
                class="flex items-start gap-3 text-ink-800 dark:text-sand-100"
            >
                <CircleCheck
                    class="mt-0.5 size-5 shrink-0 text-secondary-700 dark:text-secondary-300"
                    aria-hidden="true"
                />
                <span>{{ item }}</span>
            </li>
        </ul>
    </SectionShell>
</template>
