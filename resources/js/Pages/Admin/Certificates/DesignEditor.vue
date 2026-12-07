<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import CertificateSheet from '@/Components/CertificateSheet.vue';
import AppButton from '@/Components/AppButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { useAdminLinks } from '@/Composables/useAdminLinks';
import { CERTIFICATE_LAYOUT, resolveTextLayout } from '@/Composables/certificateLayout';
import { certificateQrDataUrl } from '@/Composables/useCertificateQr';
import { useLang } from '@/Composables/useLang';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/** Maps editor element ids to certificateLayout.js text keys. */
const TEXT_LAYOUT_KEYS = {
    student_name: 'name',
    course_title: 'course',
    serial: 'serial',
};

const props = defineProps({
    design: Object,
    defaults: Object,
    sampleVerifyUrl: String,
    limits: Object,
});

const page = usePage();
const { links } = useAdminLinks();
const { t } = useLang();

/**
 * The three things an admin can place on the design. Each one has a left, top and size field
 * (`qr_x`, `student_name_size`, ...) and an on/off switch (`show_qr`, ...). The size is the width
 * of the element as a share of the page width.
 */
const ELEMENTS = ['student_name', 'course_title', 'serial', 'qr'];
const SWITCHES = {
    student_name: 'show_student_name',
    course_title: 'show_course_title',
    serial: 'show_serial',
    qr: 'show_qr',
};
/** Form/API still use student_name; locale keys use learner_name after the learners rename. */
const ELEMENT_LABEL_KEYS = {
    student_name: 'learner_name',
    course_title: 'course_title',
    serial: 'serial',
    qr: 'qr',
};

const form = useForm({
    qr_x: props.design.qr.x,
    qr_y: props.design.qr.y,
    qr_size: props.design.qr.size,
    student_name_x: props.design.student_name.x,
    student_name_y: props.design.student_name.y,
    student_name_size: props.design.student_name.size,
    course_title_x: props.design.course_title.x,
    course_title_y: props.design.course_title.y,
    course_title_size: props.design.course_title.size,
    serial_x: props.design.serial.x,
    serial_y: props.design.serial.y,
    serial_size: props.design.serial.size,
    serial_text: props.design.serial_text || '',
    show_student_name: props.design.elements.student_name,
    show_course_title: props.design.elements.course_title,
    show_serial: props.design.elements.serial,
    show_qr: props.design.elements.qr,
});

const stage = ref(null);
const qrSrc = ref('');
const dragging = ref(false);
const selected = ref('student_name');

onMounted(async () => {
    qrSrc.value = await certificateQrDataUrl(props.sampleVerifyUrl);
});

const round = (value) => Math.round(value * 100) / 100;
const clamp = (value, min, max) => Math.min(Math.max(value, min), Math.max(min, max));
const show = (value) => Number(value).toFixed(1);

const labelOf = (element) => {
    const key = ELEMENT_LABEL_KEYS[element] ?? element;
    const primary = t(`certificates.creatifex.editor.element.${key}`);
    if (primary !== `certificates.creatifex.editor.element.${key}`) {
        return primary;
    }

    // Fall back if an older build still requests student_name / serial aliases.
    const fallback = t(`certificates.creatifex.editor.element.${element}`);

    return fallback !== `certificates.creatifex.editor.element.${element}` ? fallback : key;
};
const keyOf = (element, field) => `${element}_${field}`;
const isShown = (element) => form[SWITCHES[element]];

const xKey = computed(() => keyOf(selected.value, 'x'));
const yKey = computed(() => keyOf(selected.value, 'y'));
const sizeKey = computed(() => keyOf(selected.value, 'size'));
const selectedLimits = computed(() => props.limits[selected.value]);

/**
 * Keep a whole element on the page. The size is a share of the page width, so its height as a
 * share of the page height is larger by the element's height ratio (the page aspect for the square
 * QR code).
 */
const keepOnPage = (element) => {
    const limits = props.limits[element];
    const size = round(clamp(Number(form[keyOf(element, 'size')]) || 0, limits.min, limits.max));

    form[keyOf(element, 'size')] = size;
    form[keyOf(element, 'x')] = round(clamp(Number(form[keyOf(element, 'x')]) || 0, 0, 100 - size));
    form[keyOf(element, 'y')] = round(clamp(Number(form[keyOf(element, 'y')]) || 0, 0, 100 - size * limits.heightRatio));
};

let drag = null;

/**
 * Dragging follows the pointer on the whole window, so it keeps working when the pointer leaves
 * the element or the page while the button is held. A drag either moves the element or, from its
 * corner handle, changes its size.
 */
const moveDrag = (event) => {
    if (!drag) {
        return;
    }

    const dx = ((event.clientX - drag.x) / drag.rect.width) * 100;
    const dy = ((event.clientY - drag.y) / drag.rect.height) * 100;

    if (drag.mode === 'move') {
        form[keyOf(drag.element, 'x')] = drag.startX + dx;
        form[keyOf(drag.element, 'y')] = drag.startY + dy;
        keepOnPage(drag.element);

        return;
    }

    const limits = props.limits[drag.element];
    const largest = Math.min(
        limits.max,
        100 - form[keyOf(drag.element, 'x')],
        (100 - form[keyOf(drag.element, 'y')]) / limits.heightRatio,
    );

    form[keyOf(drag.element, 'size')] = round(clamp(drag.startSize + dx, limits.min, largest));
};

const endDrag = () => {
    drag = null;
    dragging.value = false;

    window.removeEventListener('pointermove', moveDrag);
    window.removeEventListener('pointerup', endDrag);
    window.removeEventListener('pointercancel', endDrag);
};

/**
 * Select an element without scrolling the page or stretching the stage. Pointer selection must
 * use focus({ preventScroll: true }) — a normal focus on the bottom serial handle jumps the canvas.
 */
const selectElement = (element, focusTarget = null) => {
    selected.value = element;

    if (focusTarget && typeof focusTarget.focus === 'function') {
        focusTarget.focus({ preventScroll: true });
    }
};

const startDrag = (event, element, mode) => {
    event.preventDefault();
    event.stopPropagation();

    selectElement(element, event.currentTarget);
    drag = {
        mode,
        element,
        x: event.clientX,
        y: event.clientY,
        startX: form[keyOf(element, 'x')],
        startY: form[keyOf(element, 'y')],
        startSize: form[keyOf(element, 'size')],
        rect: stage.value.getBoundingClientRect(),
    };
    dragging.value = true;

    window.addEventListener('pointermove', moveDrag);
    window.addEventListener('pointerup', endDrag);
    window.addEventListener('pointercancel', endDrag);
};

onBeforeUnmount(endDrag);

const nudge = (event, element) => {
    const step = event.shiftKey ? 1 : 0.2;
    const moves = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] };
    const move = moves[event.key];

    if (!move) {
        return;
    }

    event.preventDefault();
    form[keyOf(element, 'x')] = Number(form[keyOf(element, 'x')]) + move[0];
    form[keyOf(element, 'y')] = Number(form[keyOf(element, 'y')]) + move[1];
    keepOnPage(element);
};

const resetToDefault = () => {
    const defaults = props.defaults[selected.value];

    form[xKey.value] = defaults.x;
    form[yKey.value] = defaults.y;
    form[sizeKey.value] = defaults.size;
    keepOnPage(selected.value);
};

const save = () => {
    ELEMENTS.forEach(keepOnPage);

    form.patch(route('admin.certificates.designs.layout.update', props.design.id), {
        preserveScroll: true,
        onSuccess: () => form.defaults(),
    });
};

const positionOf = (element) => ({
    x: Number(form[keyOf(element, 'x')]) || 0,
    y: Number(form[keyOf(element, 'y')]) || 0,
    size: Number(form[keyOf(element, 'size')]) || 0,
});

/**
 * Drag handles must use the same box math as CertificateSheet / PDF, or the gold frame drifts
 * away from the rendered text (especially near the bottom for the serial number).
 */
const boxOf = (element) => {
    if (element === 'qr') {
        const size = Number(form.qr_size) || 0;
        const heightRatio = props.limits?.qr?.heightRatio ?? CERTIFICATE_LAYOUT.qr.size;

        return {
            left: `${Number(form.qr_x) || 0}%`,
            top: `${Number(form.qr_y) || 0}%`,
            width: `${size}%`,
            height: `${size * heightRatio}%`,
        };
    }

    const layout = resolveTextLayout(TEXT_LAYOUT_KEYS[element], positionOf(element));

    return {
        left: `${layout.left * 100}%`,
        top: `${layout.top * 100}%`,
        width: `${layout.width * 100}%`,
        height: `${layout.height * 100}%`,
    };
};

const namePosition = computed(() => positionOf('student_name'));
const coursePosition = computed(() => positionOf('course_title'));
const serialPosition = computed(() => positionOf('serial'));
const previewSerial = computed(() => {
    const custom = String(form.serial_text || '').trim();

    return custom !== '' ? custom : 'VIA-2026-0001';
});

/** Sample copy shown inside each drag handle — never a raw i18n/element key. */
const previewTextOf = (element) => {
    if (element === 'student_name') {
        return 'SAMPLE LEARNER';
    }

    if (element === 'course_title') {
        return 'COURSE TITLE SAMPLE';
    }

    if (element === 'serial') {
        return previewSerial.value;
    }

    return '';
};

const previewTextStyle = (element) => {
    const layout = resolveTextLayout(TEXT_LAYOUT_KEYS[element], positionOf(element));
    const base = CERTIFICATE_LAYOUT[TEXT_LAYOUT_KEYS[element]];
    const fontSize = (base.fontSize ?? 0.016) * 100 * layout.scale;

    return {
        fontSize: `${fontSize.toFixed(3)}cqw`,
        color: element === 'course_title' ? CERTIFICATE_LAYOUT.course.color : CERTIFICATE_LAYOUT.color,
    };
};

/**
 * Letter-spacing on an anonymous flex text node shifts glyphs right and clips them inside
 * overflow:hidden (serial only — name/course have no tracking). Keep it on an inner span.
 */
const previewLetterStyle = (element) => {
    if (element !== 'serial') {
        return undefined;
    }

    return { letterSpacing: `${CERTIFICATE_LAYOUT.serial.letterSpacing}em` };
};

/**
 * Text is drawn inside the drag handles so each gold frame shows the right sample.
 * The sheet only provides the background design; QR is drawn on the handle.
 */
const sheetElements = computed(() => ({
    student_name: false,
    course_title: false,
    serial: false,
    qr: false,
}));

const fieldClass = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-navy focus:ring-navy';
</script>

<template>
    <Head :title="`${design.name} · ${t('certificates.creatifex.editor.title')}`" />

    <PortalLayout portal="admin" :title="t('portal.admin')" :links="links">
        <template #header>
            <div class="text-start">
                <Link :href="route('admin.certificates.index')" class="text-xs font-semibold uppercase tracking-[0.2em] text-gold-muted rtl:tracking-normal">
                    <span aria-hidden="true" class="inline-block rtl:rotate-180">←</span>
                    {{ t('certificates.creatifex.editor.back') }}
                </Link>
                <h2 class="mt-1 font-display text-3xl font-semibold text-navy">{{ t('certificates.creatifex.editor.title') }}</h2>
                <p class="mt-1 text-sm text-navy-muted">{{ design.name }}</p>
            </div>
        </template>

        <div class="space-y-6 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="page.props.flash?.success" class="max-w-5xl rounded-xl border border-teal/30 bg-teal-mist px-4 py-3 text-sm text-teal-dark">
                {{ page.props.flash.success }}
            </div>

            <p class="max-w-5xl text-start text-sm text-navy-muted">{{ t('certificates.creatifex.editor.hint') }}</p>

            <!--
              items-start: the sidebar grows when serial is selected (extra text field). Default
              grid stretch would make the stage taller than the certificate image, so every %
              handle (QR, serial, …) slides down relative to the artwork.
            -->
            <div class="grid max-w-6xl items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <div
                    ref="stage"
                    class="relative w-full select-none overflow-hidden rounded-xl shadow-md ring-1 ring-navy/10 [container-type:inline-size] [overflow-anchor:none]"
                    dir="ltr"
                >
                    <CertificateSheet
                        name="SAMPLE LEARNER"
                        :serial="previewSerial"
                        course="COURSE TITLE SAMPLE"
                        :design-url="design.url"
                        :elements="sheetElements"
                        :name-position="namePosition"
                        :course-position="coursePosition"
                        :serial-position="serialPosition"
                        :show-qr="false"
                    />

                    <div
                        v-for="element in ELEMENTS"
                        :key="element"
                        class="absolute touch-none outline outline-offset-2 outline-gold"
                        :class="[
                            selected === element ? 'z-30 outline-2' : element === 'qr' ? 'z-20 outline-1 outline-dashed' : 'z-10 outline-1 outline-dashed',
                            dragging && selected === element ? 'cursor-grabbing' : 'cursor-grab',
                            isShown(element) ? '' : 'opacity-40',
                            element !== 'qr' && selected === element ? 'bg-gold/10' : '',
                        ]"
                        :style="boxOf(element)"
                        tabindex="0"
                        role="slider"
                        :aria-label="t('certificates.creatifex.editor.position_of', { element: labelOf(element) })"
                        @pointerdown="startDrag($event, element, 'move')"
                        @focus="selectElement(element)"
                        @keydown="nudge($event, element)"
                    >
                        <img v-if="element === 'qr' && qrSrc" :src="qrSrc" alt="" draggable="false" class="pointer-events-none block h-full w-full" />

                        <div
                            v-else-if="isShown(element)"
                            class="pointer-events-none grid h-full w-full place-items-center overflow-hidden px-1 font-serif font-bold uppercase leading-none"
                            dir="ltr"
                            :style="previewTextStyle(element)"
                        >
                            <span class="block max-w-full overflow-hidden text-center whitespace-nowrap" :style="previewLetterStyle(element)">
                                {{ previewTextOf(element) }}
                            </span>
                        </div>

                        <span
                            v-if="selected === element || !isShown(element)"
                            class="pointer-events-none absolute left-0 top-0 z-10 -translate-y-full whitespace-nowrap bg-navy px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-gold"
                        >
                            {{ labelOf(element) }}<template v-if="!isShown(element)"> · {{ t('certificates.creatifex.editor.hidden') }}</template>
                        </span>

                        <span
                            class="absolute -bottom-2 -right-2 h-3.5 w-3.5 cursor-nwse-resize border-2 border-white bg-gold shadow"
                            role="presentation"
                            :title="t('certificates.creatifex.editor.resize', { element: labelOf(element) })"
                            @pointerdown="startDrag($event, element, 'resize')"
                        ></span>
                    </div>
                </div>

                <form class="space-y-5 self-start border border-navy/10 bg-white p-5" @submit.prevent="save">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gold-muted">{{ t('certificates.creatifex.editor.elements') }}</p>

                        <ul class="mt-2 space-y-2">
                            <li
                                v-for="element in ELEMENTS"
                                :key="element"
                                class="flex items-center justify-between gap-3 border px-3 py-2"
                                :class="selected === element ? 'border-gold bg-gold/10' : 'border-navy/10'"
                            >
                                <button type="button" class="min-w-0 flex-1 text-start text-sm font-semibold text-navy" @click="selectElement(element)">
                                    {{ labelOf(element) }}
                                </button>

                                <span class="text-[10px] font-semibold uppercase tracking-wider" :class="isShown(element) ? 'text-teal' : 'text-gray-400'">
                                    {{ isShown(element) ? t('certificates.creatifex.editor.on') : t('certificates.creatifex.editor.off') }}
                                </span>

                                <button
                                    type="button"
                                    role="switch"
                                    dir="ltr"
                                    :aria-checked="isShown(element)"
                                    :aria-label="t('certificates.creatifex.editor.show_element', { element: labelOf(element) })"
                                    class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-gold focus-visible:ring-offset-2"
                                    :class="isShown(element) ? 'bg-navy' : 'bg-navy/10 ring-1 ring-inset ring-navy/30'"
                                    @click="form[SWITCHES[element]] = !form[SWITCHES[element]]"
                                >
                                    <span
                                        class="inline-block h-5 w-5 rounded-full shadow transition-transform"
                                        :class="isShown(element) ? 'translate-x-[1.375rem] bg-gold' : 'translate-x-0.5 bg-gold/40'"
                                    ></span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="space-y-4 border-t border-navy/10 pt-4">
                        <p class="truncate text-sm font-semibold text-navy">{{ labelOf(selected) }}</p>

                        <div v-if="selected === 'serial'" class="text-sm">
                            <InputLabel for="serial_text" :value="t('certificates.creatifex.editor.serial_text')" />
                            <input
                                id="serial_text"
                                v-model="form.serial_text"
                                type="text"
                                maxlength="120"
                                dir="ltr"
                                :class="fieldClass"
                                :placeholder="t('certificates.creatifex.editor.serial_text_ph')"
                            />
                            <p class="mt-1 text-xs text-navy-muted">{{ t('certificates.creatifex.editor.serial_text_hint') }}</p>
                            <InputError class="mt-1" :message="form.errors.serial_text" />
                        </div>

                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <InputLabel for="element_x" :value="t('certificates.creatifex.editor.left')" />
                                <input
                                    id="element_x"
                                    v-model.number="form[xKey]"
                                    type="number"
                                    step="any"
                                    min="0"
                                    max="100"
                                    :class="fieldClass"
                                    @change="keepOnPage(selected)"
                                />
                                <InputError class="mt-1" :message="form.errors[xKey]" />
                            </div>
                            <div>
                                <InputLabel for="element_y" :value="t('certificates.creatifex.editor.top')" />
                                <input
                                    id="element_y"
                                    v-model.number="form[yKey]"
                                    type="number"
                                    step="any"
                                    min="0"
                                    max="100"
                                    :class="fieldClass"
                                    @change="keepOnPage(selected)"
                                />
                                <InputError class="mt-1" :message="form.errors[yKey]" />
                            </div>
                        </div>

                        <div>
                            <InputLabel for="element_size" :value="t('certificates.creatifex.editor.size')" />
                            <div class="mt-1 flex items-center gap-3">
                                <input
                                    id="element_size"
                                    v-model.number="form[sizeKey]"
                                    type="range"
                                    :min="selectedLimits.min"
                                    :max="selectedLimits.max"
                                    step="any"
                                    class="w-full accent-navy"
                                    @input="keepOnPage(selected)"
                                />
                                <span class="w-12 text-end text-sm font-semibold text-navy">{{ show(form[sizeKey]) }}</span>
                            </div>
                            <InputError class="mt-1" :message="form.errors[sizeKey]" />
                        </div>

                        <p class="text-xs text-gray-600" dir="ltr">
                            X {{ show(form[xKey]) }}% · Y {{ show(form[yKey]) }}% · {{ show(form[sizeKey]) }}%
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 border-t border-navy/10 pt-4">
                        <AppButton type="submit" :disabled="form.processing || !form.isDirty">
                            {{ form.processing ? t('certificates.creatifex.editor.saving') : t('certificates.creatifex.editor.save') }}
                        </AppButton>
                        <button
                            type="button"
                            class="rounded-sm border border-navy/20 px-4 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-navy"
                            @click="resetToDefault"
                        >
                            {{ t('certificates.creatifex.editor.reset') }}
                        </button>
                    </div>

                    <p class="text-xs" :class="form.isDirty ? 'text-gold-muted' : 'text-teal'">
                        {{ form.isDirty ? t('certificates.creatifex.editor.unsaved') : t('certificates.creatifex.editor.saved') }}
                    </p>
                </form>
            </div>
        </div>
    </PortalLayout>
</template>
