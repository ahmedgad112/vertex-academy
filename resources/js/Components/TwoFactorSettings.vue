<script setup>
import CodeInput from '@/Components/CodeInput.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import { useLang } from '@/Composables/useLang';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * Turn two-factor authentication (authenticator app codes) on or off.
 */
const { t } = useLang();
const page = usePage();

const state = computed(() => page.props.twoFactor || { enabled: false, pending: false });
const recoveryCodes = computed(() => page.props.flash?.recovery_codes || null);

/** Which password-protected action is open: 'enable' | 'disable' | 'codes' | null */
const asking = ref(null);
const copied = ref(false);

const passwordForm = useForm({ password: '' });
const confirmForm = useForm({ code: '' });

const ask = (action) => {
    asking.value = action;
    passwordForm.reset();
    passwordForm.clearErrors();
};

const runPasswordAction = () => {
    const routes = {
        enable: ['post', 'two-factor.enable'],
        disable: ['delete', 'two-factor.disable'],
        codes: ['post', 'two-factor.recovery-codes'],
    };
    const [method, name] = routes[asking.value];

    passwordForm[method](route(name), {
        preserveScroll: true,
        onSuccess: () => {
            asking.value = null;
            passwordForm.reset();
        },
        onError: () => passwordForm.reset(),
    });
};

const confirm = () => {
    confirmForm.post(route('two-factor.confirm'), {
        preserveScroll: true,
        onSuccess: () => confirmForm.reset(),
        onError: () => confirmForm.reset(),
    });
};

const copy = async (text) => {
    try {
        await navigator.clipboard.writeText(text);
        copied.value = true;
        window.setTimeout(() => (copied.value = false), 1800);
    } catch (error) {
        copied.value = false;
    }
};
</script>

<template>
    <section class="rounded-xl border border-navy/10 bg-white p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal rtl:tracking-normal">{{ t('auth.two_factor.eyebrow') }}</p>
                <h3 class="mt-1 font-display text-xl font-semibold text-navy">{{ t('auth.two_factor.settings_title') }}</h3>
                <p class="mt-1 max-w-xl text-sm text-navy-muted">{{ t('auth.two_factor.settings_lead') }}</p>
            </div>
            <span
                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                :class="state.enabled ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-navy/5 text-navy-muted'"
            >
                <span class="h-2 w-2 rounded-full" :class="state.enabled ? 'bg-emerald-500' : 'bg-navy/30'" />
                {{ state.enabled ? t('auth.two_factor.status_on') : t('auth.two_factor.status_off') }}
            </span>
        </div>

        <!-- Recovery codes, shown once right after they are made -->
        <div v-if="recoveryCodes" class="mt-5 rounded-xl border border-amber-500/40 bg-amber-500/10 p-4">
            <p class="text-sm font-semibold text-navy">{{ t('auth.two_factor.recovery_title') }}</p>
            <p class="mt-1 text-sm text-navy-muted">{{ t('auth.two_factor.recovery_help') }}</p>
            <ul class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm text-navy sm:grid-cols-4" dir="ltr">
                <li v-for="code in recoveryCodes" :key="code" class="rounded-md bg-white/70 px-2 py-1 text-center dark:bg-white/5">{{ code }}</li>
            </ul>
            <button type="button" class="vx-btn vx-btn-sm mt-3" @click="copy(recoveryCodes.join('\n'))">
                {{ copied ? t('auth.two_factor.copied') : t('auth.two_factor.copy_codes') }}
            </button>
        </div>

        <!-- Setup in progress: add the key to the app, then confirm with a code -->
        <div v-if="state.pending" class="mt-6 space-y-5">
            <ol class="list-decimal space-y-2 ps-5 text-sm text-navy-muted">
                <li>{{ t('auth.two_factor.step_install') }}</li>
                <li>{{ t('auth.two_factor.step_add') }}</li>
                <li>{{ t('auth.two_factor.step_confirm') }}</li>
            </ol>

            <div class="rounded-xl border border-navy/10 bg-navy/[0.03] p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-navy-muted rtl:tracking-normal">{{ t('auth.two_factor.setup_key') }}</p>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <code class="select-all break-all font-mono text-base font-semibold tracking-wider text-navy" dir="ltr">{{ state.secret }}</code>
                    <button type="button" class="vx-btn vx-btn-sm" @click="copy(state.secret.replaceAll(' ', ''))">
                        {{ copied ? t('auth.two_factor.copied') : t('auth.two_factor.copy_key') }}
                    </button>
                    <a :href="state.otpauth_url" class="vx-btn vx-btn-sm vx-btn-solid sm:hidden">{{ t('auth.two_factor.open_app') }}</a>
                </div>
            </div>

            <form class="space-y-3" @submit.prevent="confirm">
                <InputLabel :value="t('auth.two_factor.enter_code')" />
                <div class="max-w-sm">
                    <CodeInput v-model="confirmForm.code" :autofocus="false" :invalid="!!confirmForm.errors.code" @complete="confirm" />
                </div>
                <InputError :message="confirmForm.errors.code" />
                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="vx-btn vx-btn-sm vx-btn-solid" :disabled="confirmForm.processing || confirmForm.code.length < 6">
                        {{ t('auth.two_factor.confirm') }}
                    </button>
                    <button type="button" class="vx-btn vx-btn-sm" @click="ask('disable')">{{ t('common.cancel') }}</button>
                </div>
            </form>
        </div>

        <!-- Actions -->
        <div v-if="!asking && !state.pending" class="mt-6 flex flex-wrap gap-3">
            <button v-if="!state.enabled" type="button" class="vx-btn vx-btn-sm vx-btn-solid" @click="ask('enable')">{{ t('auth.two_factor.enable') }}</button>
            <template v-else>
                <button type="button" class="vx-btn vx-btn-sm" @click="ask('codes')">{{ t('auth.two_factor.new_codes') }}</button>
                <button type="button" class="vx-btn vx-btn-sm border-rose-500/40 text-rose-600 hover:bg-rose-500/10 dark:text-rose-300" @click="ask('disable')">{{ t('auth.two_factor.disable') }}</button>
            </template>
            <p v-if="state.enabled" class="w-full text-xs text-navy-muted">{{ t('auth.two_factor.codes_left', { count: state.recovery_codes_left }) }}</p>
        </div>

        <!-- Password check before enabling, disabling or new recovery codes -->
        <form v-if="asking" class="mt-6 max-w-md space-y-3" @submit.prevent="runPasswordAction">
            <InputLabel for="two_factor_password" :value="t('auth.two_factor.password_prompt')" />
            <PasswordInput id="two_factor_password" v-model="passwordForm.password" class="vx-input" autocomplete="current-password" autofocus />
            <InputError :message="passwordForm.errors.password" />
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="vx-btn vx-btn-sm vx-btn-solid" :disabled="passwordForm.processing || !passwordForm.password">
                    {{ asking === 'enable' ? t('auth.two_factor.continue') : asking === 'disable' ? t('auth.two_factor.disable') : t('auth.two_factor.new_codes') }}
                </button>
                <button type="button" class="vx-btn vx-btn-sm" @click="asking = null">{{ t('common.cancel') }}</button>
            </div>
        </form>
    </section>
</template>
