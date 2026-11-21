{{-- Upload, replace or remove the signed-in user's profile picture. Used on the profile and Account Settings. --}}
<style>
    .av-form { display: flex; align-items: center; gap: .9rem; flex-wrap: wrap; }
    .av-preview { width: 64px; height: 64px; border-radius: 50%; flex-shrink: 0; background: #7A231D; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: 800; }
    .av-btn { border: 1px solid var(--bl-border-strong); background: #fff; color: var(--bl-text-2); border-radius: 10px; padding: .4rem .8rem; font-size: .82rem; font-weight: 600; display: inline-flex; align-items: center; gap: .4rem; cursor: pointer; margin: 0; }
    .av-btn:hover { background: var(--bl-hover); color: var(--bl-text); }
    .av-hint { color: var(--bl-muted); font-size: .76rem; margin: .3rem 0 0; }
</style>

<div class="av-form">
    <x-avatar :user="$user" class="av-preview" />

    <div>
        <div class="d-flex gap-2 flex-wrap">
            <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" data-avatar-form>
                @csrf
                <label class="av-btn">
                    <i class="ph ph-camera"></i> {{ $user->avatar_path ? 'Change picture' : 'Upload a picture' }}
                    <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp" hidden required>
                </label>
            </form>

            @if ($user->avatar_path)
                <form method="POST" action="{{ route('profile.avatar.destroy') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="av-btn"><i class="ph ph-trash"></i> Remove</button>
                </form>
            @endif
        </div>
        <p class="av-hint">JPG, PNG or WebP, up to 2 MB. Shown beside your name, and to blood banks and administrators.</p>

        @error('avatar')
            <div class="small text-danger mt-1">{{ $message }}</div>
        @enderror
    </div>
</div>

@once
    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        // Choosing a file uploads it straight away.
        document.querySelectorAll('[data-avatar-form] input[type=file]').forEach((input) => {
            input.addEventListener('change', () => { if (input.files.length) input.form.submit(); });
        });
    </script>
    @endpush
@endonce
