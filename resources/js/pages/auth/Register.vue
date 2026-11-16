<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowRight, Briefcase, Check, GraduationCap, Info, Presentation } from '@lucide/vue';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import { I18nT, useI18n } from 'vue-i18n';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import Field from '@/components/ui/Field.vue';
import FieldError from '@/components/ui/FieldError.vue';
import { focusFirstInvalid } from '@/components/ui/focus-first-invalid';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import RadioCards, { type RadioCardOption } from '@/components/ui/RadioCards.vue';
import Select from '@/components/ui/Select.vue';
import Stepper, { type StepperStep } from '@/components/ui/Stepper.vue';
import TagInput from '@/components/ui/TagInput.vue';
import { mirrorClass } from '@/composables/useDirection';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { routes } from '@/lib/routes';
import { cn, readableTextColor } from '@/lib/utils';

interface Department {
    id: number;
    name: string;
}

interface Faculty {
    id: number;
    /** Id of the institution the faculty belongs to. */
    institution: number;
    name: string;
    short_name: string | null;
    departments: Department[];
}

interface Cause {
    id: number;
    /** Id of the institution of a local cause; null for causes shared by every institution. */
    institution: number | null;
    name: string;
    short_name: string | null;
    description: string | null;
    color: string;
    sdg_number: number | null;
}

/** An institution that accepts registrations, with its own registration rules (ADR-043). */
interface Institution {
    value: number;
    label: string;
    email_domains: string[];
    restricted: boolean;
    teachers_require_approval: boolean;
    staff_require_approval: boolean;
}

interface Option {
    value: string;
    label: string;
}

const props = defineProps<{
    registration: {
        open: boolean;
        max_causes: number;
        max_skills: number;
    };
    institutions: Institution[];
    faculties: Faculty[];
    causes: Cause[];
    memberTypes: Option[];
    levels: Option[];
    skillSuggestions: string[];
    initialMemberType: string | null;
    legal: {
        privacy_url: string;
        terms_url: string;
    };
}>();

const { t } = useI18n();

const form = useForm({
    name_ar: '',
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    /** Preset (and the select hidden) when a single institution accepts registrations. */
    institution_id: (props.institutions.length === 1 ? props.institutions[0].value : null) as number | null,
    member_type: props.initialMemberType ?? 'student',
    faculty_id: null as number | null,
    department_id: null as number | null,
    level: null as string | null,
    student_id: '',
    employee_id: '',
    phone: '',
    causes: [] as number[],
    skills: [] as string[],
    privacy_consent: false,
    terms: false,
});

/** Fields of each step, used to bring the member back to the step holding a server error. */
const stepFields: readonly (readonly string[])[] = [
    ['name_ar', 'name', 'email', 'password', 'password_confirmation'],
    ['institution_id', 'member_type', 'faculty_id', 'department_id', 'level', 'student_id', 'employee_id', 'phone'],
    ['causes', 'skills', 'privacy_consent', 'terms', 'registration'],
];

const currentStep = ref(0);
const lastStep = stepFields.length - 1;
const attemptedSubmit = ref(false);
const stepHeading = useTemplateRef<HTMLElement>('stepHeading');
const formEl = useTemplateRef<HTMLFormElement>('formEl');

const errors = computed(() => form.errors as Record<string, string | undefined>);

function errorFor(field: string): string | undefined {
    return (
        errors.value[field] ??
        Object.entries(errors.value).find(([key, message]) => key.startsWith(`${field}.`) && message)?.[1]
    );
}

function stepOf(errorKey: string): number {
    const field = errorKey.split('.')[0];

    return stepFields.findIndex((fields) => fields.includes(field));
}

const stepsWithErrors = computed(() => new Set(Object.keys(errors.value).map(stepOf)));

const steps = computed<StepperStep[]>(() =>
    (['account', 'academic', 'interests'] as const).map((key, index) => ({
        title: t(`auth.register.steps.${key}.title`),
        description: t(`auth.register.steps.${key}.description`),
        invalid: stepsWithErrors.value.has(index),
    })),
);

const isStudent = computed(() => form.member_type === 'student');

const memberTypeIcons: Record<string, RadioCardOption['icon']> = {
    student: GraduationCap,
    teacher: Presentation,
    staff: Briefcase,
};

const memberTypeOptions = computed<RadioCardOption[]>(() =>
    props.memberTypes.map((type) => ({
        value: type.value,
        label: type.label,
        description: t(`auth.register.member_types.${type.value}`),
        icon: memberTypeIcons[type.value],
    })),
);

/** The select is only shown when the member has a choice to make. */
const choosesInstitution = computed(() => props.institutions.length > 1);

const institutionOptions = computed(() =>
    props.institutions.map((institution) => ({ value: institution.value, label: institution.label })),
);

const selectedInstitution = computed(
    () => props.institutions.find((institution) => institution.value === form.institution_id) ?? null,
);

/** The institution chosen from the typed e-mail address (its domain belongs to at most one institution). */
const detectedInstitutionId = ref<number | null>(null);

function emailDomain(email: string): string {
    const at = email.lastIndexOf('@');

    return at === -1
        ? ''
        : email
              .slice(at + 1)
              .trim()
              .toLowerCase();
}

watch(
    () => form.email,
    (email) => {
        const domain = emailDomain(email);
        const owner =
            domain === ''
                ? undefined
                : props.institutions.find((institution) => institution.email_domains.includes(domain));

        if (owner && owner.value !== detectedInstitutionId.value) {
            form.institution_id = owner.value;
            form.clearErrors('institution_id');
        }

        detectedInstitutionId.value = owner?.value ?? null;
    },
);

const institutionHint = computed(() =>
    selectedInstitution.value && selectedInstitution.value.value === detectedInstitutionId.value
        ? t('auth.register.fields.institution_detected', { institution: selectedInstitution.value.label })
        : t('auth.register.fields.institution_hint'),
);

const approvalNote = computed(() => {
    if (form.member_type === 'teacher' && selectedInstitution.value?.teachers_require_approval) {
        return t('auth.register.approval.teacher');
    }

    if (form.member_type === 'staff' && selectedInstitution.value?.staff_require_approval) {
        return t('auth.register.approval.staff');
    }

    return null;
});

const facultyOptions = computed(() =>
    props.faculties
        .filter((faculty) => faculty.institution === form.institution_id)
        .map((faculty) => ({ value: faculty.id, label: faculty.name })),
);

/** Shared causes and the local causes of the chosen institution. */
const visibleCauses = computed(() =>
    props.causes.filter((cause) => cause.institution === null || cause.institution === form.institution_id),
);

const departmentOptions = computed(() =>
    (props.faculties.find((faculty) => faculty.id === form.faculty_id)?.departments ?? []).map((department) => ({
        value: department.id,
        label: department.name,
    })),
);

/** Level labels already name their cycle (licence, master, doctorate), so the cycle is not repeated after them. */
const levelOptions = computed(() => props.levels.map((level) => ({ value: level.value, label: level.label })));

/** Hint of the e-mail field: the domains of the chosen institution while it restricts registrations to them. */
const emailHint = computed(() => {
    const institution = selectedInstitution.value;

    if (!institution?.restricted) {
        return t('auth.register.fields.email_hint');
    }

    return t('auth.register.fields.email_domains_hint', {
        institution: institution.label,
        domains: institution.email_domains.map((domain) => `@${domain}`).join(', '),
    });
});

const causesFull = computed(() => form.causes.length >= props.registration.max_causes);

watch(
    () => form.institution_id,
    () => {
        if (!facultyOptions.value.some((option) => option.value === form.faculty_id)) {
            form.faculty_id = null;
        }

        const visibleIds = new Set(visibleCauses.value.map((cause) => cause.id));
        form.causes = form.causes.filter((id) => visibleIds.has(id));
    },
);

watch(
    () => form.faculty_id,
    () => {
        if (!departmentOptions.value.some((option) => option.value === form.department_id)) {
            form.department_id = null;
        }
    },
);

watch(
    () => form.member_type,
    () => form.clearErrors('level', 'student_id', 'employee_id'),
);

function toggleCause(causeId: number): void {
    if (form.causes.includes(causeId)) {
        form.causes = form.causes.filter((id) => id !== causeId);
    } else if (!causesFull.value) {
        form.causes = [...form.causes, causeId];
    }

    form.clearErrors('causes');
}

function causeStyle(cause: Cause): Record<string, string> {
    if (!form.causes.includes(cause.id)) {
        return { borderColor: cause.color };
    }

    return { backgroundColor: cause.color, borderColor: cause.color, color: readableTextColor(cause.color) };
}

/** Light client-side checks before moving on; the server validates everything again. */
function validateStep(step: number): boolean {
    const missing = (value: unknown): boolean =>
        value === null || value === undefined || (typeof value === 'string' && value.trim() === '');

    const required: string[] =
        step === 0
            ? ['name_ar', 'name', 'email', 'password', 'password_confirmation']
            : step === 1
              ? [
                    'institution_id',
                    'member_type',
                    'faculty_id',
                    'department_id',
                    ...(isStudent.value ? ['level', 'student_id'] : []),
                ]
              : [];

    const data = form.data() as Record<string, unknown>;
    const clientErrors: Record<string, string> = {};

    for (const field of required) {
        if (missing(data[field])) {
            clientErrors[field] = t('auth.register.validation.required');
        }
    }

    if (step === 0 && !clientErrors.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
        clientErrors.email = t('auth.register.validation.email');
    }

    if (step === 0 && !clientErrors.password_confirmation && form.password !== form.password_confirmation) {
        clientErrors.password_confirmation = t('auth.register.validation.password_mismatch');
    }

    form.clearErrors(...(stepFields[step] as never[]));

    if (Object.keys(clientErrors).length > 0) {
        form.setError(clientErrors as never);

        return false;
    }

    return true;
}

async function goToStep(step: number): Promise<void> {
    currentStep.value = Math.min(Math.max(step, 0), lastStep);

    await nextTick();
    stepHeading.value?.focus();
}

/** The container of one step: focusFirstInvalid() only looks at the controls of the step on screen. */
function stepContainer(step: number): HTMLElement | null | undefined {
    return formEl.value?.querySelector<HTMLElement>(`[data-step="${step}"]`);
}

function next(): void {
    if (validateStep(currentStep.value)) {
        void goToStep(currentStep.value + 1);
    } else {
        void focusFirstInvalid(stepContainer(currentStep.value));
    }
}

function submit(): void {
    attemptedSubmit.value = true;

    form.transform((data) => ({
        ...data,
        level: data.member_type === 'student' ? data.level : null,
        student_id: data.member_type === 'student' ? data.student_id : null,
        employee_id: data.member_type === 'student' ? null : data.employee_id,
    })).post(routes.register, {
        preserveScroll: true,
        onError: (serverErrors) => {
            const firstStep = Math.min(
                ...Object.keys(serverErrors)
                    .map(stepOf)
                    .filter((index) => index >= 0),
            );

            if (!Number.isFinite(firstStep)) {
                return;
            }

            currentStep.value = firstStep;
            void focusFirstInvalid(stepContainer(firstStep)).then((found) => {
                if (!found) {
                    stepHeading.value?.focus();
                }
            });
        },
    });
}

function onSubmit(): void {
    if (currentStep.value < lastStep) {
        next();
    } else {
        submit();
    }
}
</script>

<template>
    <AuthLayout
        :title="t('auth.register.title')"
        :heading="t('auth.register.heading')"
        :description="registration.open ? t('auth.register.description') : null"
        wide
    >
        <Card v-if="!registration.open" class="flex flex-col gap-4">
            <Alert variant="info" :title="t('auth.register.closed.heading')">{{
                t('auth.register.closed.description')
            }}</Alert>
            <Button :href="routes.login" variant="outline">{{ t('auth.register.login') }}</Button>
        </Card>

        <template v-else>
            <Stepper
                :steps="steps"
                :current="currentStep"
                :label="t('auth.register.progress_label')"
                class="mb-6"
                @select="goToStep"
            />

            <Alert v-if="attemptedSubmit && form.hasErrors" variant="error" class="mb-6">{{
                t('app.error_summary')
            }}</Alert>
            <Alert v-if="errors.registration" variant="error" class="mb-6">{{ errors.registration }}</Alert>

            <Card>
                <form ref="formEl" class="flex flex-col gap-6" novalidate @submit.prevent="onSubmit">
                    <div class="flex flex-col gap-1">
                        <p class="text-sm font-medium text-primary-700 dark:text-primary-300">
                            {{ t('auth.register.step_status', { current: currentStep + 1, total: steps.length }) }}
                        </p>
                        <h2
                            ref="stepHeading"
                            tabindex="-1"
                            class="text-xl font-bold text-ink-900 outline-none dark:text-sand-50"
                        >
                            {{ steps[currentStep].title }}
                        </h2>
                        <p class="text-sm text-ink-600 dark:text-ink-300">{{ steps[currentStep].description }}</p>
                    </div>

                    <!-- Step 1: account -->
                    <div v-show="currentStep === 0" data-step="0" class="grid gap-5 sm:grid-cols-2">
                        <Field
                            v-slot="{ id, describedBy, invalid }"
                            :label="t('auth.register.fields.name_ar')"
                            :hint="t('auth.register.fields.name_ar_hint')"
                            :error="errorFor('name_ar')"
                            required
                        >
                            <Input
                                :id="id"
                                v-model="form.name_ar"
                                name="name_ar"
                                dir="rtl"
                                lang="ar"
                                autocomplete="name"
                                required
                                :invalid="invalid"
                                :aria-describedby="describedBy"
                            />
                        </Field>

                        <Field
                            v-slot="{ id, describedBy, invalid }"
                            :label="t('auth.register.fields.name')"
                            :hint="t('auth.register.fields.name_hint')"
                            :error="errorFor('name')"
                            required
                        >
                            <Input
                                :id="id"
                                v-model="form.name"
                                name="name"
                                dir="ltr"
                                autocomplete="name"
                                autocapitalize="words"
                                required
                                :invalid="invalid"
                                :aria-describedby="describedBy"
                            />
                        </Field>

                        <Field
                            v-slot="{ id, describedBy, invalid }"
                            class="sm:col-span-2"
                            :label="t('auth.fields.email')"
                            :hint="emailHint"
                            :error="errorFor('email')"
                            required
                        >
                            <Input
                                :id="id"
                                v-model="form.email"
                                type="email"
                                name="email"
                                inputmode="email"
                                autocomplete="email"
                                dir="ltr"
                                required
                                :placeholder="t('auth.fields.email_placeholder')"
                                :invalid="invalid"
                                :aria-describedby="describedBy"
                            />
                        </Field>

                        <Field
                            v-slot="{ id, describedBy, invalid }"
                            :label="t('auth.fields.password')"
                            :hint="t('auth.register.fields.password_hint')"
                            :error="errorFor('password')"
                            required
                        >
                            <PasswordInput
                                :id="id"
                                v-model="form.password"
                                name="password"
                                autocomplete="new-password"
                                required
                                :invalid="invalid"
                                :aria-describedby="describedBy"
                            />
                        </Field>

                        <Field
                            v-slot="{ id, describedBy, invalid }"
                            :label="t('auth.fields.password_confirmation')"
                            :error="errorFor('password_confirmation')"
                            required
                        >
                            <PasswordInput
                                :id="id"
                                v-model="form.password_confirmation"
                                name="password_confirmation"
                                autocomplete="new-password"
                                required
                                :invalid="invalid"
                                :aria-describedby="describedBy"
                            />
                        </Field>
                    </div>

                    <!-- Step 2: academic profile -->
                    <div v-show="currentStep === 1" data-step="1" class="flex flex-col gap-5">
                        <Field
                            v-if="choosesInstitution"
                            v-slot="{ id, describedBy, invalid }"
                            :label="t('auth.register.fields.institution')"
                            :hint="institutionHint"
                            :error="errorFor('institution_id')"
                            required
                        >
                            <Select
                                :id="id"
                                v-model="form.institution_id"
                                name="institution_id"
                                :options="institutionOptions"
                                :placeholder="t('auth.register.fields.institution_placeholder')"
                                :invalid="invalid"
                                :described-by="describedBy"
                            />
                        </Field>
                        <FieldError v-else :message="errorFor('institution_id')" />

                        <fieldset class="flex flex-col gap-3">
                            <legend
                                id="member-type-legend"
                                class="mb-1 text-sm font-medium text-ink-900 dark:text-sand-100"
                            >
                                {{ t('auth.register.fields.member_type') }}
                                <span class="text-red-700 dark:text-red-400" aria-hidden="true">*</span>
                                <span class="sr-only">({{ t('app.required') }})</span>
                            </legend>
                            <RadioCards
                                v-model="form.member_type"
                                name="member_type"
                                :options="memberTypeOptions"
                                :label="t('auth.register.fields.member_type')"
                                labelled-by="member-type-legend"
                                :invalid="Boolean(errorFor('member_type'))"
                                :described-by="errorFor('member_type') ? 'member-type-error' : undefined"
                            />
                            <FieldError id="member-type-error" :message="errorFor('member_type')" />
                            <Alert v-if="approvalNote" variant="info">{{ approvalNote }}</Alert>
                        </fieldset>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <Field
                                v-slot="{ id, describedBy, invalid }"
                                :label="t('auth.register.fields.faculty')"
                                :hint="
                                    choosesInstitution && form.institution_id === null
                                        ? t('auth.register.fields.faculty_disabled')
                                        : null
                                "
                                :error="errorFor('faculty_id')"
                                required
                            >
                                <Select
                                    :id="id"
                                    v-model="form.faculty_id"
                                    name="faculty_id"
                                    :options="facultyOptions"
                                    :placeholder="t('auth.register.fields.faculty_placeholder')"
                                    :disabled="form.institution_id === null"
                                    :invalid="invalid"
                                    :described-by="describedBy"
                                />
                            </Field>

                            <Field
                                v-slot="{ id, describedBy, invalid }"
                                :label="t('auth.register.fields.department')"
                                :hint="form.faculty_id === null ? t('auth.register.fields.department_disabled') : null"
                                :error="errorFor('department_id')"
                                required
                            >
                                <Select
                                    :id="id"
                                    v-model="form.department_id"
                                    name="department_id"
                                    :options="departmentOptions"
                                    :placeholder="t('auth.register.fields.department_placeholder')"
                                    :disabled="form.faculty_id === null"
                                    :invalid="invalid"
                                    :described-by="describedBy"
                                />
                            </Field>

                            <template v-if="isStudent">
                                <Field
                                    v-slot="{ id, describedBy, invalid }"
                                    :label="t('auth.register.fields.level')"
                                    :error="errorFor('level')"
                                    required
                                >
                                    <Select
                                        :id="id"
                                        v-model="form.level"
                                        name="level"
                                        :options="levelOptions"
                                        :placeholder="t('auth.register.fields.level_placeholder')"
                                        :invalid="invalid"
                                        :described-by="describedBy"
                                    />
                                </Field>

                                <Field
                                    v-slot="{ id, describedBy, invalid }"
                                    :label="t('auth.register.fields.student_id')"
                                    :hint="t('auth.register.fields.student_id_hint')"
                                    :error="errorFor('student_id')"
                                    required
                                >
                                    <Input
                                        :id="id"
                                        v-model="form.student_id"
                                        name="student_id"
                                        inputmode="numeric"
                                        dir="ltr"
                                        autocomplete="off"
                                        required
                                        :invalid="invalid"
                                        :aria-describedby="describedBy"
                                    />
                                </Field>
                            </template>

                            <Field
                                v-else
                                v-slot="{ id, describedBy, invalid }"
                                :label="t('auth.register.fields.employee_id')"
                                :hint="t('auth.register.fields.employee_id_hint')"
                                :error="errorFor('employee_id')"
                                optional
                            >
                                <Input
                                    :id="id"
                                    v-model="form.employee_id"
                                    name="employee_id"
                                    dir="ltr"
                                    autocomplete="off"
                                    :invalid="invalid"
                                    :aria-describedby="describedBy"
                                />
                            </Field>

                            <Field
                                v-slot="{ id, describedBy, invalid }"
                                :label="t('auth.register.fields.phone')"
                                :hint="t('auth.register.fields.phone_hint')"
                                :error="errorFor('phone')"
                                optional
                            >
                                <Input
                                    :id="id"
                                    v-model="form.phone"
                                    type="tel"
                                    name="phone"
                                    inputmode="tel"
                                    autocomplete="tel-national"
                                    dir="ltr"
                                    :invalid="invalid"
                                    :aria-describedby="describedBy"
                                />
                            </Field>
                        </div>
                    </div>

                    <!-- Step 3: interests and consent -->
                    <div v-show="currentStep === 2" data-step="2" class="flex flex-col gap-6">
                        <fieldset class="flex flex-col gap-3" aria-describedby="causes-hint">
                            <legend class="text-sm font-medium text-ink-900 dark:text-sand-100">
                                {{ t('auth.register.fields.causes') }}
                                <span class="text-xs font-normal text-ink-600 dark:text-ink-300"
                                    >({{ t('app.optional') }})</span
                                >
                            </legend>
                            <p id="causes-hint" class="text-sm text-ink-600 dark:text-ink-300">
                                {{ t('auth.register.fields.causes_hint', { max: registration.max_causes }) }}
                            </p>
                            <ul class="flex flex-wrap gap-2">
                                <li v-for="cause in visibleCauses" :key="cause.id">
                                    <button
                                        type="button"
                                        :aria-pressed="form.causes.includes(cause.id)"
                                        :disabled="causesFull && !form.causes.includes(cause.id)"
                                        :title="cause.description ?? undefined"
                                        :style="causeStyle(cause)"
                                        :class="
                                            cn(
                                                'inline-flex min-h-10 items-center gap-2 rounded-full border-2 px-3 py-1.5 text-start text-sm font-medium transition-colors',
                                                'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600',
                                                'disabled:cursor-not-allowed disabled:opacity-50',
                                                form.causes.includes(cause.id)
                                                    ? ''
                                                    : 'bg-white text-ink-800 hover:bg-sand-100 dark:bg-ink-900 dark:text-sand-100 dark:hover:bg-ink-800',
                                            )
                                        "
                                        @click="toggleCause(cause.id)"
                                    >
                                        <Check
                                            v-if="form.causes.includes(cause.id)"
                                            class="size-4"
                                            :stroke-width="3"
                                            aria-hidden="true"
                                        />
                                        <span
                                            v-else
                                            class="size-2.5 shrink-0 rounded-full"
                                            :style="{ backgroundColor: cause.color }"
                                            aria-hidden="true"
                                        />
                                        <span v-if="cause.sdg_number" class="text-xs font-bold opacity-80">
                                            {{ t('auth.register.sdg', { number: cause.sdg_number }) }}
                                        </span>
                                        <span>{{ cause.short_name || cause.name }}</span>
                                    </button>
                                </li>
                            </ul>
                            <p class="text-xs text-ink-600 dark:text-ink-300" aria-live="polite">
                                {{
                                    t('auth.register.fields.causes_count', {
                                        count: form.causes.length,
                                        max: registration.max_causes,
                                    })
                                }}
                            </p>
                            <FieldError :message="errorFor('causes')" />
                        </fieldset>

                        <Field
                            v-slot="{ id, describedBy, invalid }"
                            :label="t('auth.register.fields.skills')"
                            :hint="t('auth.register.fields.skills_hint', { max: registration.max_skills })"
                            :error="errorFor('skills')"
                            optional
                        >
                            <TagInput
                                :id="id"
                                v-model="form.skills"
                                :max="registration.max_skills"
                                :placeholder="t('auth.register.fields.skills_placeholder')"
                                :suggestions="skillSuggestions"
                                :suggestions-label="t('auth.register.fields.skills_suggestions')"
                                :add-suggestion-label="
                                    (skill: string) => t('auth.register.fields.add_skill', { skill })
                                "
                                :invalid="invalid"
                                :described-by="describedBy"
                            />
                        </Field>

                        <section
                            class="flex flex-col gap-4 rounded-card border border-sand-200 bg-sand-50 p-4 dark:border-ink-700 dark:bg-ink-950"
                            aria-labelledby="consent-heading"
                        >
                            <div class="flex items-start gap-3">
                                <Info
                                    class="mt-0.5 size-5 shrink-0 text-primary-700 dark:text-primary-300"
                                    aria-hidden="true"
                                />
                                <div class="flex flex-col gap-1">
                                    <h3
                                        id="consent-heading"
                                        class="text-sm font-semibold text-ink-900 dark:text-sand-50"
                                    >
                                        {{ t('auth.register.consent.heading') }}
                                    </h3>
                                    <p class="text-sm leading-relaxed text-ink-700 dark:text-ink-200">
                                        {{ t('auth.register.consent.intro') }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <div class="flex items-start gap-3">
                                    <Checkbox
                                        id="privacy_consent"
                                        v-model="form.privacy_consent"
                                        name="privacy_consent"
                                        class="mt-0.5"
                                        :invalid="Boolean(errorFor('privacy_consent'))"
                                        :described-by="
                                            errorFor('privacy_consent') ? 'privacy_consent-error' : undefined
                                        "
                                    />
                                    <label for="privacy_consent" class="text-sm text-ink-800 dark:text-sand-100">
                                        <I18nT keypath="auth.register.consent.privacy" tag="span" scope="global">
                                            <template #link>
                                                <a
                                                    :href="legal.privacy_url"
                                                    target="_blank"
                                                    rel="noopener"
                                                    class="font-semibold text-primary-700 underline underline-offset-4 dark:text-primary-300"
                                                    >{{ t('auth.register.consent.privacy_link')
                                                    }}<span class="sr-only"> {{ t('app.new_tab') }}</span></a
                                                >
                                            </template>
                                        </I18nT>
                                    </label>
                                </div>
                                <FieldError id="privacy_consent-error" :message="errorFor('privacy_consent')" />
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <div class="flex items-start gap-3">
                                    <Checkbox
                                        id="terms"
                                        v-model="form.terms"
                                        name="terms"
                                        class="mt-0.5"
                                        :invalid="Boolean(errorFor('terms'))"
                                        :described-by="errorFor('terms') ? 'terms-error' : undefined"
                                    />
                                    <label for="terms" class="text-sm text-ink-800 dark:text-sand-100">
                                        <I18nT keypath="auth.register.consent.terms" tag="span" scope="global">
                                            <template #link>
                                                <a
                                                    :href="legal.terms_url"
                                                    target="_blank"
                                                    rel="noopener"
                                                    class="font-semibold text-primary-700 underline underline-offset-4 dark:text-primary-300"
                                                    >{{ t('auth.register.consent.terms_link')
                                                    }}<span class="sr-only"> {{ t('app.new_tab') }}</span></a
                                                >
                                            </template>
                                        </I18nT>
                                    </label>
                                </div>
                                <FieldError id="terms-error" :message="errorFor('terms')" />
                            </div>
                        </section>
                    </div>

                    <div
                        class="flex flex-col-reverse gap-3 border-t border-sand-200 pt-5 sm:flex-row sm:items-center sm:justify-between dark:border-ink-800"
                    >
                        <Button v-if="currentStep > 0" variant="outline" @click="goToStep(currentStep - 1)">
                            {{ t('app.back') }}
                        </Button>
                        <span v-else class="hidden sm:block" />

                        <Button v-if="currentStep < lastStep" type="submit">
                            {{ t('app.next') }}
                            <ArrowRight class="size-4" :class="mirrorClass" aria-hidden="true" />
                        </Button>
                        <Button v-else type="submit" :loading="form.processing">{{ t('auth.register.submit') }}</Button>
                    </div>
                </form>
            </Card>

            <p class="mt-8 text-center text-sm text-ink-600 dark:text-ink-300">
                {{ t('auth.register.have_account') }}
                <Link
                    :href="routes.login"
                    class="font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                >
                    {{ t('auth.register.login') }}
                </Link>
            </p>
        </template>
    </AuthLayout>
</template>
