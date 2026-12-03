<x-app-layout title="Profil">
    <h1 class="page-title mb-6">Profil <span class="page-title-accent">saya</span></h1>

    <div class="">
        <div class="max-w-3xl space-y-6">
            <div class="card card-body">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="card card-body">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="card card-body">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
