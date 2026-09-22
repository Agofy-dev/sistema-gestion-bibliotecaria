<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-[#373222] leading-tight font-serif">
            {{ __('Perfil') }}
        </h2>
    </x-slot>

    <div class="py-12 bg-[#f7f5f0]">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <x-alert type="success" :message="session('success')" />
            @endif

            @if (session('error'))
                <x-alert type="error" :message="session('error')" />
            @endif

            <div class="p-4 sm:p-8 bg-[#faf6ee] shadow border border-[#e2dcce] sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.show-profile-information')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-[#faf6ee] shadow border border-[#e2dcce] sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-[#faf6ee] shadow border border-[#e2dcce] sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-[#faf6ee] shadow border border-[#e2dcce] sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>