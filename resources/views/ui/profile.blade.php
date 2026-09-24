<x-landingPage.sidebar heading="Donor's Profile" subheading="View and manage your personal information and donation details">

    <div class="card p-4 mb-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div style="width:72px;height:72px;border-radius:50%;background:#EEE1DF;"></div>
                <div>
                    <p class="h5 mb-1">{{ auth()->user()->name ?? 'Donor Name' }}</p>
                    <p class="text-secondary small mb-0"><i class="bi bi-patch-check-fill text-primary"></i> Donor</p>
                    <p class="text-secondary small mb-0">{{ auth()->user()->city ?? 'City not set' }}</p>
                </div>
            </div>
            <div class="text-center">
                <p class="text-secondary small mb-1">Blood Type</p>
                <div class="px-3 py-2" style="background:#FBE1E0; border-radius:10px; font-weight:700; color:#A6322F;">A+</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card p-3">
                <p class="section-title">Personal Information</p>
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary">Full name</dt><dd class="col-7">{{ auth()->user()->name ?? '—' }}</dd>
                    <dt class="col-5 text-secondary">Email</dt><dd class="col-7">{{ auth()->user()->email ?? '—' }}</dd>
                    <dt class="col-5 text-secondary">Phone</dt><dd class="col-7">{{ auth()->user()->phone ?? '—' }}</dd>
                    <dt class="col-5 text-secondary">City</dt><dd class="col-7">{{ auth()->user()->city ?? '—' }}</dd>
                </dl>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card p-3" style="background:#FCF3D9; border:none;">
                <p class="section-title mb-2"><i class="bi bi-lightbulb-fill text-warning"></i> Important Reminders</p>
                <ul class="small mb-0 ps-3">
                    <li>Drink plenty of water before donating</li>
                    <li>Get enough sleep and eat a healthy meal</li>
                    <li>Bring a valid ID during donations</li>
                    <li>You can donate again after 45 days</li>
                </ul>
            </div>
        </div>
    </div>
</x-landingPage.sidebar>