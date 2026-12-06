<script setup>
import { CERTIFICATE_LAYOUT as LAYOUT, resolveQrLayout, resolveTextLayout, resolveVisibleElements } from '@/Composables/certificateLayout';
import { loadCertificateDesign } from '@/Composables/certificateDesign';
import { certificateQrDataUrl } from '@/Composables/useCertificateQr';
import { useLang } from '@/Composables/useLang';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    name: { type: String, required: true },
    serial: { type: String, required: true },
    course: { type: String, default: '' },
    verifyUrl: { type: String, default: '' },
    designUrl: { type: String, default: null },
    qr: { type: Object, default: null },
    namePosition: { type: Object, default: null },
    coursePosition: { type: Object, default: null },
    serialPosition: { type: Object, default: null },
    elements: { type: Object, default: null },
    showQr: { type: Boolean, default: true },
});

const { t } = useLang();

/**
 * An uploaded design (PDF) replaces the default template as the background. It is drawn as an
 * image once pdf.js has rendered its first page; the text and the QR code sit on top of it.
 */
const designImage = ref('');
const designFailed = ref(false);
const designLoading = ref(false);

watch(
    () => props.designUrl,
    async (url) => {
        designImage.value = '';
        designFailed.value = false;
        designLoading.value = false;

        if (!url) {
            return;
        }

        designLoading.value = true;

        try {
            designImage.value = (await loadCertificateDesign(url)).dataUrl;
        } catch (error) {
            console.error(error);
            designFailed.value = true;
        } finally {
            designLoading.value = false;
        }
    },
    { immediate: true },
);

/**
 * Never blank the sheet to white while a design PDF is still rendering — that produced a
 * white page with orphaned name/serial text. Keep the default template until the design is ready.
 */
const sheetStyle = computed(() => {
    if (designImage.value) {
        return { backgroundImage: `url(${designImage.value})` };
    }

    return {};
});

/**
 * Which of the name, the course title and the QR code the design shows (all of them by default),
 * and where the name and the course title sit (the built-in place unless the design moved them).
 */
const visible = computed(() => resolveVisibleElements(props.elements));
const nameLayout = computed(() => resolveTextLayout('name', props.namePosition));
const courseLayout = computed(() => resolveTextLayout('course', props.coursePosition));
const serialLayout = computed(() => resolveTextLayout('serial', props.serialPosition));

const boxStyle = (layout) => ({
    left: `${layout.left * 100}%`,
    top: `${layout.top * 100}%`,
    width: `${layout.width * 100}%`,
    height: `${layout.height * 100}%`,
});

const NAME_FULL_SIZE = LAYOUT.name.fontSize * 100;
const NAME_MIN_SCALE = LAYOUT.name.minScale;

const nameBox = ref(null);
const nameText = ref(null);
const nameScale = ref(1);

const nameStyle = computed(() => ({
    ...boxStyle(nameLayout.value),
    fontSize: `${(NAME_FULL_SIZE * nameLayout.value.scale * nameScale.value).toFixed(3)}cqw`,
}));

/**
 * Fit the name to the space between the two ornaments.
 * Text width grows linearly with the font size, so the width the name would need at the full
 * size is read from the current render and the font is scaled to the available width.
 * Works for any script, so long Latin names and Arabic names shrink the same way.
 */
const fitName = async () => {
    await nextTick();

    if (!nameBox.value || !nameText.value || nameBox.value.clientWidth === 0) {
        return;
    }

    const neededAtFullSize = nameText.value.scrollWidth / nameScale.value;
    const scale = Math.min(1, nameBox.value.clientWidth / neededAtFullSize);

    nameScale.value = Math.max(NAME_MIN_SCALE, scale);
};

let observer = null;

onMounted(() => {
    fitName();
    document.fonts?.ready.then(fitName);
});

/**
 * The name box comes and goes when the design switches the name on or off, so the size observer
 * follows whichever element is currently there.
 */
watch(
    nameBox,
    (element) => {
        if (typeof ResizeObserver === 'undefined') {
            return;
        }

        observer ??= new ResizeObserver(fitName);
        observer.disconnect();

        if (element) {
            observer.observe(element);
            fitName();
        }
    },
    { flush: 'post' },
);

onBeforeUnmount(() => observer?.disconnect());

watch(() => props.name, fitName);

/**
 * The QR code opens the public page of the student, so anyone can see how many certificates
 * the academy issued to him.
 */
const qrSrc = ref('');

watch(
    () => props.verifyUrl,
    async (url) => {
        qrSrc.value = url ? await certificateQrDataUrl(url) : '';
    },
    { immediate: true },
);

const qrStyle = computed(() => {
    const layout = resolveQrLayout(props.qr);

    return {
        left: `${layout.left * 100}%`,
        top: `${layout.top * 100}%`,
        width: `${layout.size * 100}cqw`,
        height: `${layout.size * 100}cqw`,
    };
});

/**
 * The course title fits on two lines at the full font size; longer titles shrink.
 */
const FULL_COURSE_SIZE_CHARACTERS = LAYOUT.course.fullSizeCharacters;
const FULL_COURSE_SIZE = LAYOUT.course.fontSize * 100;

const courseStyle = computed(() => {
    const length = Array.from(props.course).length;
    const shrink = length > FULL_COURSE_SIZE_CHARACTERS ? FULL_COURSE_SIZE_CHARACTERS / length : 1;

    return {
        ...boxStyle(courseLayout.value),
        fontSize: `${(FULL_COURSE_SIZE * courseLayout.value.scale * shrink).toFixed(3)}cqw`,
    };
});

const FULL_SERIAL_SIZE = LAYOUT.serial.fontSize * 100;

const serialStyle = computed(() => ({
    ...boxStyle(serialLayout.value),
    fontSize: `${(FULL_SERIAL_SIZE * serialLayout.value.scale).toFixed(3)}cqw`,
}));

/** Letter-spacing lives on the inner span so flex/grid centering uses the real glyph box. */
const serialTextStyle = computed(() => ({
    letterSpacing: `${LAYOUT.serial.letterSpacing}em`,
}));
</script>

<template>
    <div class="certificate-sheet" :style="sheetStyle">
        <p v-if="designFailed" class="certificate-design-error">{{ t('certificates.creatifex.design_failed') }}</p>
        <p v-else-if="designLoading" class="certificate-design-loading" aria-live="polite">
            {{ t('student.certificate.loading') }}
        </p>
        <div v-if="visible.name" ref="nameBox" class="certificate-name" :style="nameStyle">
            <span ref="nameText" class="certificate-name-text">{{ name }}</span>
        </div>
        <div v-if="course && visible.course" class="certificate-course" :style="courseStyle">{{ course }}</div>
        <div v-if="visible.serial" class="certificate-serial" :style="serialStyle">
            <span class="certificate-serial-text" :style="serialTextStyle">{{ serial }}</span>
        </div>
        <img v-if="showQr && visible.qr && qrSrc" class="certificate-qr" :src="qrSrc" :style="qrStyle" alt="" />
    </div>
</template>

<style scoped>
.certificate-sheet {
    position: relative;
    width: 100%;
    aspect-ratio: 841.89 / 595.28;
    container-type: inline-size;
    background: url('/images/certificates/attendance-template.jpg') center / 100% 100% no-repeat;
    color: #182446;
    font-family: Georgia, 'Times New Roman', 'Traditional Arabic', Amiri, serif;
    print-color-adjust: exact;
    -webkit-print-color-adjust: exact;
}

.certificate-name {
    position: absolute;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    text-transform: uppercase;
    overflow: hidden;
}

.certificate-name-text {
    white-space: nowrap;
}

.certificate-course {
    position: absolute;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    line-height: 1.2;
    font-weight: 700;
    text-transform: uppercase;
    color: #5e1924;
}

.certificate-qr {
    position: absolute;
    display: block;
}

.certificate-design-error {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2cqw;
    color: #b91c1c;
}

.certificate-design-loading {
    position: absolute;
    inset: auto 0 4% 0;
    z-index: 2;
    margin: 0 auto;
    width: fit-content;
    border-radius: 999px;
    background: rgb(24 36 70 / 0.82);
    color: #f8f5ef;
    font-size: 1.5cqw;
    font-family: system-ui, sans-serif;
    letter-spacing: 0.04em;
    padding: 0.55cqw 1.4cqw;
}

.certificate-serial {
    position: absolute;
    display: grid;
    place-items: center;
    font-weight: 700;
    overflow: hidden;
}

.certificate-serial-text {
    display: block;
    max-width: 100%;
    overflow: hidden;
    text-align: center;
    white-space: nowrap;
}
</style>
