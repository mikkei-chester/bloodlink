<x-landingPage.adminSidebar heading="Organizations" subheading="Verification queue and platform stats">

    @php
        $statMeta = [
            'pending'           => ['label' => 'Pending', 'icon' => 'bi-hourglass-split', 'gradient' => 'linear-gradient(135deg,#E8B23A,#C98A0F)'],
            'approved'          => ['label' => 'Verified', 'icon' => 'bi-patch-check-fill', 'gradient' => 'linear-gradient(135deg,#6FBF8B,#2F7B4C)'],
            'total_requests'    => ['label' => 'Total Requests', 'icon' => 'bi-droplet-fill', 'gradient' => 'linear-gradient(135deg,#C85A54,#A6322F)'],
            'awaiting_priority' => ['label' => 'Awaiting Priority Review', 'icon' => 'bi-file-earmark-text', 'gradient' => 'linear-gradient(135deg,#5B8DD9,#2C5FA3)'],
        ];
    @endphp

    <style>
        .fddo { color: #1C1C1E; }

        /* Banner */
        .fddo-banner { position: relative; overflow: hidden; background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; margin-bottom: 1.5rem; }
        .fddo-banner::after { content: ''; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.06); }
        .fddo-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fddo-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fddo-banner p { color: rgba(255,255,255,.82); max-width: 36rem; margin: 0; }

        /* Success alert */
        .fddo-alert { background: #DFF3E6; color: #2F7B4C; border-radius: 12px; padding: .85rem 1.1rem; font-size: .88rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .5rem; }

        /* Stat cards */
        .fddo-stat { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.15rem; display: flex; align-items: center; gap: .8rem; height: 100%; transition: box-shadow .15s ease, transform .15s ease; }
        .fddo-stat:hover { box-shadow: 0 8px 20px rgba(28,28,30,.06); transform: translateY(-1px); }
        .fddo-stat .ic { width: 46px; height: 46px; border-radius: 12px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; color: #fff; }
        .fddo-stat .num { font-weight: 800; font-size: 1.35rem; line-height: 1.1; }
        .fddo-stat .lbl { color: #6B6862; font-size: .76rem; }

        /* Queue header */
        .fddo-panel-title { font-weight: 700; font-size: .95rem; display: flex; align-items: center; gap: .4rem; margin-bottom: 0; }
        .fddo-panel-title i { color: #A6322F; }
        .fddo-badge { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fddo-badge-pending { background: #FEF3D6; color: #92700F; }
        .fddo-badge-approved { background: #DFF3E6; color: #2F7B4C; }
        .fddo-badge-rejected { background: #FBE3E1; color: #A6322F; }

        /* Queue rows */
        .fddo-item { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.15rem; display: flex; align-items: center; justify-content: space-between; gap: .9rem; margin-bottom: .75rem; transition: box-shadow .15s ease, transform .15s ease; }
        .fddo-item:hover { box-shadow: 0 8px 20px rgba(28,28,30,.06); transform: translateY(-1px); }
        .fddo-item .ic { width: 44px; height: 44px; border-radius: 10px; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .fddo-item .body { flex: 1; min-width: 0; }
        .fddo-item .name { font-weight: 700; font-size: .9rem; }
        .fddo-item .meta { color: #6B6862; font-size: .78rem; margin-top: .15rem; }
        .fddo-item .meta a { color: #7A231D; font-weight: 600; text-decoration: none; }
        .fddo-item .meta a:hover { text-decoration: underline; }

        /* Action buttons */
        .fddo-actions { display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }
        .fddo-btn-approve { background: #2F7B4C; border: 0; color: #fff; border-radius: 8px; font-size: .78rem; font-weight: 700; padding: .4rem .95rem; display: inline-flex; align-items: center; gap: .35rem; }
        .fddo-btn-approve:hover { background: #276A41; color: #fff; }
        .fddo-btn-reject { background: #fff; border: 1px solid #A6322F; color: #A6322F; border-radius: 8px; font-size: .78rem; font-weight: 700; padding: .4rem .95rem; display: inline-flex; align-items: center; gap: .35rem; }
        .fddo-btn-reject:hover { background: #A6322F; color: #fff; }

        @media (max-width: 575.98px) {
            .fddo-item { flex-wrap: wrap; }
            .fddo-actions { width: 100%; justify-content: flex-end; }
        }
    </style>

    <div class="fddo">

        <!-- Banner -->
        <div class="fddo-banner">
            <div class="eyebrow"><i class="bi bi-hospital"></i> ORGANIZATIONS</div>
            <h1>Organizations</h1>
            <p>Review, approve, or reject organization registrations waiting in the verification queue.</p>
        </div>

        @if (session('success'))
            <div class="fddo-alert"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
        @endif

        <!-- Stat cards -->
        <div class="row g-3 mb-4">
            @foreach ($statMeta as $key => $meta)
                <div class="col-6 col-md-3">
                    <div class="fddo-stat">
                        <div class="ic" style="background: {{ $meta['gradient'] }};"><i class="bi {{ $meta['icon'] }}"></i></div>
                        <div>
                            <div class="num">{{ $stats[$key] }}</div>
                            <div class="lbl">{{ $meta['label'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Verification queue -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="fddo-panel-title"><i class="bi bi-list-check"></i> Verification Queue</p>
            <span class="fddo-badge fddo-badge-pending"><i class="bi bi-hourglass-split"></i> {{ $stats['pending'] }} pending</span>
        </div>

        @forelse ($organizations as $org)
            <div class="fddo-item">
                <div class="d-flex align-items-center gap-3" style="min-width:0;">
                    <div class="ic"><i class="bi bi-building"></i></div>
                    <div class="body">
                        <div class="name">{{ $org->org_name }}</div>
                        <div class="meta text-capitalize">
                            {{ str_replace('_', ' ', $org->org_type) }}
                            &middot; Submitted by {{ $org->user->name }}
                            &middot; {{ $org->created_at->diffForHumans() }}
                            @if ($org->document_path)
                                &middot; <a href="{{ route('admin.organizations.document', $org) }}" target="_blank"><i class="bi bi-paperclip"></i> view document</a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="fddo-actions">
                    @if ($org->verification_status === 'pending')
                        <form method="POST" action="{{ route('admin.organizations.approve', $org) }}">
                            @csrf
                            <button type="submit" class="fddo-btn-approve"><i class="bi bi-check-lg"></i> Approve</button>
                        </form>
                        <form method="POST" action="{{ route('admin.organizations.reject', $org) }}">
                            @csrf
                            <button type="submit" class="fddo-btn-reject"><i class="bi bi-x-lg"></i> Reject</button>
                        </form>
                    @elseif ($org->verification_status === 'approved')
                        <span class="fddo-badge fddo-badge-approved"><i class="bi bi-check-circle-fill"></i> Approved</span>
                    @else
                        <span class="fddo-badge fddo-badge-rejected"><i class="bi bi-x-circle-fill"></i> Rejected</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="fddo-item"><p class="text-secondary small mb-0">No organizations have registered yet.</p></div>
        @endforelse

    </div>

</x-landingPage.adminSidebar>