<script setup>
defineProps({
    appName: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <div class="min-h-screen bg-slate-950">
        <div class="mx-auto flex min-h-screen max-w-5xl flex-col justify-center px-6 py-16">
            <div class="max-w-3xl space-y-6">
                <p class="text-sm font-semibold uppercase tracking-[0.3em] text-emerald-400">Vue stack ready</p>
                <h1 class="text-4xl font-semibold tracking-tight text-white sm:text-6xl">
                    {{ appName }} is now running on Laravel, Inertia, and Vue.
                </h1>
                <p class="text-lg leading-8 text-slate-300">
                    The frontend is now rendered through Inertia.js with Vue 3 and Vite, giving you a modern SPA-like
                    workflow while keeping Laravel routing and controllers on the server.
                </p>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                        <h2 class="font-medium text-white">Laravel routes</h2>
                        <p class="mt-2 text-sm text-slate-300">Keep your backend flow and middleware exactly where they belong.</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                        <h2 class="font-medium text-white">Vue components</h2>
                        <p class="mt-2 text-sm text-slate-300">Build pages and UI state with Vue single-file components.</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                        <h2 class="font-medium text-white">Inertia bridge</h2>
                        <p class="mt-2 text-sm text-slate-300">Pass props from Laravel straight into Vue without a separate API first.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
