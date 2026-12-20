<!-- update section -->
<section class="update_section_container">
    @if ($update['failed'])
        <div class="alert alert-warning m-0">
            {{ __('Could not check for updates right now. Please check your internet connection and try again later.') }}
        </div>
    @endif

    @if ($update['is_expired'])
        <div class="expire_section_container">
            <div class="w-full">
                <div class="expire_notice_container">
                    <p>{{ __('Your support expired on') }} {{ $update['expired_at'] }}.</p>
                    @if ($update['diff'])
                        <p>{{ $update['diff'] }} {{ __('Ago') }}</p>
                    @endif
                </div>
                <div class="update_heading mt-4">
                    <p>{{ __('Support Expired') }}</p>
                    <p>{{ __('Renew support to get help from the') }} <span class="text-blue">{{ __('Author') }}</span>
                        {{ __('for 6 months.') }}</p>
                </div>
            </div>
        </div>
    @endif

    @if ($update['has_update'])
        <!-- notes -->
        <div class="notes_container">
            <p class="heading text-black">{{ __('Important Notes') }}</p>
            <div class="note">1. {{ __('Do not click "Update Now" if the application is customized. Your changes will be lost.') }}</div>
            <div class="note">2. {{ __('Take a backup of files and database before updating.') }}</div>
        </div>
    @endif

    <!-- update info -->
    <div class="update_info_container">
        @if ($update['has_update'])
            <div class="new_update_container">
                <div class="header">
                    <div class="folder_icon">
                        <img src="{{ asset('assets/icons-admin/market/folder.svg') }}" alt="">
                    </div>
                    <div class="flex flex-col gap-2">
                        <p class="heading text-white">{{ __('New Update Available') }}</p>
                        <button class="btn_version">{{ __('Version') }}: {{ $update['version'] }}</button>
                    </div>
                    @if (Route::has('updater.index'))
                        <a class="common_btn" style="margin-left: auto" href="{{ route('updater.index') }}">
                            <img src="{{ asset('assets/icons-admin/download2.svg') }}" alt="">
                            {{ __('Update Now') }}
                        </a>
                    @endif
                </div>

                <div class="notes">
                    <p class="text-white"><span class="text-yellow">{{ __('Note') }} *</span>
                        {{ __('You will be logged out after the update. Log in again to use the application.') }}</p>
                </div>
            </div>
        @else
            <div class="new_update_container">
                <div class="header">
                    <div class="folder_icon">
                        <img width="75px" src="{{ asset('assets/icons-admin/market/folder-check.svg') }}" alt="">
                    </div>
                    <div class="flex flex-col gap-2">
                        <p class="heading text-white">
                            {{ $update['failed'] ? __('Installed version') : __('Your app is running the latest version') }}
                        </p>
                        <button class="btn_version">{{ __('Version') }}: {{ config('app.version') }}</button>
                    </div>
                </div>
            </div>
        @endif

        <div class="update_summary_container">
            <div class="border-b w-full">
                <p class="heading pb-4 w-full">{{ __('Update Summary') }}</p>
            </div>

            @foreach ($logs as $log)
                <div class="version_container">
                    <p>{{ __('Version') }}: {{ $log['version'] }} ({{ __('Release date') }}: {{ $log['date'] }})</p>
                    <ul>
                        @foreach ($log['notes'] as $note)
                            <li>{{ $note }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</section>
