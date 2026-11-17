<script setup lang="ts">
import { computed } from 'vue';
import { langAttrs, type AppPermissionsData } from '@/components/pages/types';
import IconBadge from '@/components/site/IconBadge.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { SectionComponentProps } from '@/types';

/**
 * `app_permissions` (/app): the privacy summary of the app's Android permissions: what each one is used for.
 */
const props = defineProps<SectionComponentProps<AppPermissionsData>>();

const data = computed(() => props.section.data);
</script>

<template>
    <SectionShell :section="section">
        <ul class="grid gap-6 md:grid-cols-3">
            <li
                v-for="item in data.items"
                :key="item.key"
                class="flex flex-col gap-3 rounded-2xl border border-sand-200 p-6 dark:border-ink-700"
            >
                <IconBadge :name="item.icon" />
                <h3 class="text-lg font-semibold text-ink-900 dark:text-sand-50">{{ item.title }}</h3>
                <p v-if="item.text" v-bind="langAttrs(item.text_lang)" class="text-ink-700 dark:text-ink-200">
                    {{ item.text }}
                </p>
            </li>
        </ul>
        <p
            v-if="data.note"
            v-bind="langAttrs(data.note_lang)"
            class="mt-6 rounded-xl bg-sand-50 p-4 text-sm text-ink-700 dark:bg-ink-800 dark:text-ink-200"
        >
            {{ data.note }}
        </p>
    </SectionShell>
</template>
