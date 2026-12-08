<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>


<template>
    <GuestLayout>

        <Head title="Log in" />

        <div class="mb-8 text-center">
            <h1 class="text-3xl font-bold tracking-tight text-gray-900">
                AXON
            </h1>

            <p class="mt-2 text-sm text-gray-500">
                Sales Dashboard
            </p>
        </div>

        <div v-if="status" class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-700">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <!-- Email -->
            <div>
                <InputLabel for="email" value="Email" class="text-sm font-medium text-gray-700" />

                <TextInput id="email" type="email"
                    class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-gray-500 focus:ring-gray-500"
                    v-model="form.email" required autofocus autocomplete="username" placeholder="Masukkan email" />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <!-- Password -->
            <div>
                <InputLabel for="password" value="Password" class="text-sm font-medium text-gray-700" />

                <TextInput id="password" type="password"
                    class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-gray-500 focus:ring-gray-500"
                    v-model="form.password" required autocomplete="current-password" placeholder="Masukkan password" />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <!-- Remember + Forgot Password -->
            <div class="flex items-center justify-between">
                <label class="flex items-center">
                    <Checkbox name="remember" v-model:checked="form.remember" />

                    <span class="ms-2 text-sm text-gray-600">
                        Remember me
                    </span>
                </label>

                <Link v-if="canResetPassword" :href="route('password.request')"
                    class="text-sm font-medium text-gray-600 hover:text-gray-900">
                    Forgot password?
                </Link>
            </div>

            <!-- Login Button -->
            <PrimaryButton
                class="w-full justify-center rounded-lg bg-gray-900 py-3 text-sm font-semibold hover:bg-gray-800 focus:bg-gray-800 active:bg-gray-900"
                :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                Log in
            </PrimaryButton>
        </form>

        <div class="mt-8 border-t border-gray-100 pt-6 text-center">
            <p class="text-xs text-gray-400">
                AXON Sales Dashboard
            </p>
        </div>
    </GuestLayout>
</template>
```
