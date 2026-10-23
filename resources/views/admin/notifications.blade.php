<x-landingPage.adminSidebar heading="Notifications" subheading="Stock alerts sent to administrators">

    <div class="ob" style="max-width: 62rem; margin: 0 auto;">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Admin console</div>
                <h1>Notifications</h1>
                <p class="ob-head-sub">Newest first. Opening this page marks them as read; they are also emailed unless email is turned off in Account Settings.</p>
            </div>
        </div>

        @include('admin.partials.ui')

        @include('partials.notification-list')

    </div>

</x-landingPage.adminSidebar>
