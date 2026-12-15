<script setup lang="ts">
import AccountPageHeader from '@/Components/Account/AccountPageHeader.vue';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import DeleteUserForm from '@/Pages/Profile/Partials/DeleteUserForm.vue';
import UpdatePasswordForm from '@/Pages/Profile/Partials/UpdatePasswordForm.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    socialProviders?: string[];
    connectedProviders?: string[];
    status?: string;
    email?: string;
    usesSocialLogin?: boolean;
}>();
</script>

<template>
    <Head title="Settings" />
    <AccountLayout>
        <main class="account-page account-profile account-settings">
            <AccountPageHeader title="Settings" description="Manage your profile, sign-in and account." />
            <section class="profile-section account-settings-link">
                <div><h2>Personal profile</h2><p>Update your photo, name and contact details.</p></div>
                <Link href="/profile" class="button">Edit profile</Link>
            </section>
            <section class="profile-section settings-about" aria-labelledby="about-aadi-title">
                <p class="settings-about-kicker">ABOUT AADI</p>
                <h2 id="about-aadi-title">Why Aadi exists</h2>
                <div class="settings-about-grid">
                    <div>
                        <h3>One nearby place for everyday needs</h3>
                        <p>Aadi was created to make it easier to find a place to stay, rent a vehicle or connect with a local skilled provider. It brings spaces, wheels and rakets together so people can search nearby options and compare their choices.</p>
                    </div>
                    <div>
                        <h3>Built with local trust in mind</h3>
                        <p>The platform is designed to help people and providers start a clear conversation, while giving users choices and practical account controls. Aadi is developed and maintained by <strong>Aldrin Jay Delos Reyes</strong>, operating under the developer brand <strong>Drindlr</strong>.</p>
                    </div>
                </div>
                <div class="settings-about-links" aria-label="Aadi information">
                    <Link href="/privacy-policy">Privacy Policy</Link>
                    <Link href="/terms-of-service">Terms of Service</Link>
                    <Link href="/#support">Contact support</Link>
                </div>
            </section>
            <section v-if="socialProviders?.length" class="profile-section" aria-label="Connected sign-in accounts">
                <h2>Social sign-in</h2>
                <p class="settings-description">Connect Google or Facebook to this Aadi account. We’ll ask you to confirm your password first. If you signed up socially, use Forgot password to set one.</p>
                <p v-if="status" role="status" class="account-feedback">{{ status }}</p>
                <div class="settings-social-actions"><template v-for="provider in socialProviders" :key="provider"><span v-if="connectedProviders?.includes(provider)" class="account-status is-connected">{{ provider === 'google' ? 'Google' : 'Facebook' }} connected</span><a v-else :href="`/settings/social/${provider}/connect`" class="button">Connect {{ provider === 'google' ? 'Google' : 'Facebook' }}</a></template></div>
            </section>
            <p v-else-if="status" role="status" class="mb-4 text-sm">{{ status }}</p>
            <section class="profile-section" aria-label="Password">
                <UpdatePasswordForm class="max-w-xl" />
            </section>
            <section class="profile-section" aria-label="Delete account">
                <DeleteUserForm class="max-w-xl" :email="email" :uses-social-login="usesSocialLogin" />
            </section>
        </main>
    </AccountLayout>
</template>

<style scoped>
@media (pointer: coarse) {
    .account-settings :deep(input) { font-size: var(--aadi-type-body); }
}
    .settings-description { color:var(--muted); font-size:var(--aadi-text-body); line-height:1.6; margin:8px 0 0; max-width:70ch; }
    .settings-social-actions { display:flex; align-items:center; flex-wrap:wrap; gap:10px; margin-top:16px; }
    .settings-about-kicker { margin:0 0 8px !important; color:var(--teal); font-size:var(--aadi-type-caption); font-weight:800; letter-spacing:.09em; }
    .settings-about-grid { display:grid; grid-template-columns:1fr 1fr; gap:28px; margin-top:22px; }
    .settings-about-grid h3 { margin:0 0 8px; color:var(--aadi-dark); font-size:var(--aadi-type-body); }
    .settings-about-grid p { margin:0; color:var(--muted); font-size:var(--aadi-type-body); line-height:1.75; }
    .settings-about-links { display:flex; flex-wrap:wrap; gap:8px 24px; margin-top:22px; }
    .settings-about-links a { min-height:44px; display:inline-flex; align-items:center; color:var(--teal); font-size:var(--aadi-type-body); font-weight:700; }
    .settings-about-links a:hover { text-decoration:underline; text-underline-offset:4px; }
@media(max-width:700px) {
    .settings-about-grid { grid-template-columns:1fr; gap:18px; }
}
</style>
