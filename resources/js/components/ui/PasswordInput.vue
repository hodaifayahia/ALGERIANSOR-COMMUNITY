<script setup lang="ts">
import { Eye, EyeOff } from '@lucide/vue';
import { ref, useId } from 'vue';
import { useI18n } from 'vue-i18n';
import Input from './Input.vue';

/**
 * Password input with an accessible show/hide toggle (aria-pressed, aria-controls).
 * Attributes (id, name, autocomplete, aria-describedby…) are forwarded to the <input>.
 */
defineOptions({ inheritAttrs: false });

const props = defineProps<{
    id?: string;
    invalid?: boolean;
}>();

const model = defineModel<string>({ default: '' });

const { t } = useI18n();
const fallbackId = useId();
const visible = ref(false);
</script>

<template>
    <div class="relative">
        <Input
            v-bind="$attrs"
            :id="props.id ?? fallbackId"
            v-model="model"
            :type="visible ? 'text' : 'password'"
            :invalid="invalid"
            class="pe-12"
        />
        <button
            type="button"
            class="absolute inset-y-0 end-0 flex w-11 items-center justify-center rounded-e-control text-ink-500 hover:text-ink-800 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600 dark:text-ink-400 dark:hover:text-sand-100"
            :aria-label="visible ? t('app.hide_password') : t('app.show_password')"
            :aria-pressed="visible"
            :aria-controls="props.id ?? fallbackId"
            @click="visible = !visible"
        >
            <EyeOff v-if="visible" class="size-5" aria-hidden="true" />
            <Eye v-else class="size-5" aria-hidden="true" />
        </button>
    </div>
</template>
