{{-- One-time token: the server acts on this form once, however often it is sent (App\Support\SubmitOnce). --}}
<input type="hidden" name="{{ \App\Support\SubmitOnce::FIELD }}" value="{{ \Illuminate\Support\Str::uuid() }}">
