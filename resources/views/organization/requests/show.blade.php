<x-layouts.organization heading="Blood Request Details" subheading="View complete information about this blood request">

    @php
        $statusBadges = [
            'open'           => ['class' => 'fdo-badge-open', 'icon' => 'bi-inbox', 'label' => 'Open'],
            'awaiting_stock' => ['class' => 'fdo-badge-awaiting', 'icon' => 'bi-box-seam', 'label' => 'Awaiting Stock'],
            'fulfilled'      => ['class' => 'fdo-badge-fulfilled', 'icon' => 'bi-check-circle-fill', 'label' => 'Fulfilled'],
            'expired'        => ['class' => 'fdo-badge-expired', 'icon' => 'bi-clock-history', 'label' => 'Expired'],
            'cancelled'      => ['class' => 'fdo-badge-expired', 'icon' => 'bi-x-circle', 'label' => 'Cancelled'],
        ];

        $dispatchConfirm = $receivedElsewhereAt
            ? 'This requester has received '.$bloodRequest->blood_type_needed.' blood on another request. Release only if they confirmed they still need these bags. Continue?'
            : null;

        $urgencyColors = ['low' => '#2F7B4C', 'medium' => '#E0A030', 'critical' => '#A6322F'];
        $status = $bloodRequest->status;
        $badge = $statusBadges[$status] ?? ['class' => '', 'icon' => '', 'label' => ucfirst($status)];

        $effectiveUrgency = $bloodRequest->effective_urgency;
        $suggestedPriority = $bloodRequest->suggestedPriority();

        $daysLeft = $bloodRequest->expires_at
            ? (int) floor(now()->localDate()->diffInDays($bloodRequest->expires_at->copy()->startOfDay(), false))
            : null;
    @endphp

    <style>
        .fdo { color: var(--bl-text); }

        /* Back link */
        .fdo-back { display: inline-flex; align-items: center; gap: .4rem; color: #7A231D; font-weight: 600; font-size: .88rem; margin-bottom: 1.25rem; text-decoration: none; }
        .fdo-back:hover { color: #611B16; }

        /* Alerts */
        .fdo-alert { border-radius: 12px; padding: .85rem 1.1rem; font-size: .88rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .55rem; }
        .fdo-alert-success { background: #DFF3E6; color: #2F7B4C; }
        .fdo-alert-danger { background: #FBE3E1; color: #A6322F; }
        .fdo-alert-warning { background: #FEF3D6; color: #92700F; }

        /* Main panel */
        .fdo-panel { background: #fff; border: 1px solid var(--bl-border); border-radius: 16px; padding: 1.75rem 2rem; margin-bottom: 1.5rem; }
        .fdo-panel-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--bl-border); }
        .fdo-panel-title { font-size: 1.5rem; font-weight: 800; color: var(--bl-text); margin: 0; }

        /* Badges */
        .fdo-badge-open { background: #FEF3D6; color: #92700F; border: 1px solid #FADB93; padding: .35rem .75rem; border-radius: 8px; font-size: .78rem; font-weight: 700; display: inline-flex; align-items: center; gap: .35rem; }
        .fdo-badge-awaiting { background: #E4F2FD; color: #2C5FA3; border: 1px solid #B3D8F7; padding: .35rem .75rem; border-radius: 8px; font-size: .78rem; font-weight: 700; display: inline-flex; align-items: center; gap: .35rem; }
        .fdo-badge-fulfilled { background: #DFF3E6; color: #276A40; border: 1px solid #A6D9B7; padding: .35rem .75rem; border-radius: 8px; font-size: .78rem; font-weight: 700; display: inline-flex; align-items: center; gap: .35rem; }
        .fdo-badge-expired { background: var(--bl-neutral); color: var(--bl-muted); border: 1px solid #D9D3CC; padding: .35rem .75rem; border-radius: 8px; font-size: .78rem; font-weight: 700; display: inline-flex; align-items: center; gap: .35rem; }

        /* Info grid */
        .fdo-info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem; }
        .fdo-info-item { display: flex; flex-direction: column; gap: .4rem; }
        .fdo-info-label { font-size: .74rem; font-weight: 700; color: var(--bl-muted); text-transform: uppercase; letter-spacing: .05em; }
        .fdo-info-value { font-size: 1rem; font-weight: 700; color: var(--bl-text); }
        .fdo-urgency-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: .35rem; }

        /* Buttons */
        .fdo-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .65rem 1.3rem; font-weight: 700; font-size: .85rem; display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; }
        .fdo-btn-primary:hover { background: #611B16; color: #fff; }
        .fdo-btn-outline { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 10px; padding: .65rem 1.3rem; font-weight: 700; font-size: .85rem; display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; }
        .fdo-btn-outline:hover { background: #7A231D; color: #fff; }
        .fdo-btn-secondary { background: #2F6DB5; border: 0; color: #fff; border-radius: 10px; padding: .65rem 1.3rem; font-weight: 700; font-size: .85rem; display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; }
        .fdo-btn-secondary:hover { background: #255A96; color: #fff; }
        .fdo-actions { display: flex; gap: .75rem; flex-wrap: wrap; margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--bl-border); }

        /* Section */
        .fdo-section { margin-top: 1.5rem; }
        .fdo-section-title { font-size: 1rem; font-weight: 800; color: var(--bl-text); margin-bottom: 1rem; }
        .fdo-bag { display: inline-block; background: var(--bl-neutral); color: var(--bl-text-2); font-size: .78rem; font-weight: 600; padding: .25rem .6rem; border-radius: 999px; font-variant-numeric: tabular-nums; text-decoration: none; }
        a.fdo-bag:hover { background: var(--bl-hover); color: var(--bl-text); text-decoration: underline; }
        .fdo-text { font-size: .88rem; color: var(--bl-text-2); line-height: 1.6; }
        .fdo-stock-compare { background: #F9F7F5; border: 1px solid var(--bl-border); border-radius: 10px; padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; }
        .fdo-stock-item { display: flex; flex-direction: column; }
        .fdo-stock-label { font-size: .72rem; font-weight: 700; color: var(--bl-muted); text-transform: uppercase; letter-spacing: .05em; margin-bottom: .3rem; }
        .fdo-stock-value { font-size: 1.35rem; font-weight: 800; color: var(--bl-text); }
        .fdo-stock-arrow { font-size: 1.5rem; color: #B8B3AC; }

        /* Donations table */
        .fdo-table { width: 100%; border-collapse: collapse; margin-top: .75rem; }
        .fdo-table thead th { text-align: left; font-size: .74rem; font-weight: 700; color: var(--bl-muted); text-transform: uppercase; letter-spacing: .05em; padding: .65rem .85rem; border-bottom: 2px solid var(--bl-border); }
        .fdo-table tbody td { font-size: .88rem; color: var(--bl-text-2); padding: .85rem .85rem; border-bottom: 1px solid var(--bl-neutral); }
        .fdo-empty { text-align: center; padding: 2rem; color: #B8B3AC; font-size: .88rem; }
    </style>

    <a href="{{ route('organization.requests.index') }}" class="fdo-back">
        <i class="ph ph-arrow-left"></i> Back to Requests List
    </a>

    @if (session('success'))
        <div class="fdo-alert fdo-alert-success">
            <i class="ph-fill ph-check-circle"></i>
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="fdo-alert fdo-alert-danger">
            <i class="ph-fill ph-warning"></i>
            {{ session('error') }}
        </div>
    @endif

    @if ($receivedElsewhereAt)
        <div class="fdo-alert fdo-alert-warning" role="note">
            <i class="ph-fill ph-warning"></i>
            <span>This requester has received {{ $bloodRequest->blood_type_needed }} blood on another request since sending this one ({{ $receivedElsewhereAt->toDisplay()->format('M j, Y') }}). Confirm they still need it before releasing.</span>
        </div>
    @endif

    <div class="fdo-panel">
        <div class="fdo-panel-header">
            <h2 class="fdo-panel-title">Request #{{ $bloodRequest->id }}</h2>
            <span class="{{ $badge['class'] }}">
                <i class="{{ \App\Support\Icons::classes($badge['icon']) }}"></i>
                {{ $badge['label'] }}
            </span>
        </div>

        <div class="fdo-info-grid">
            <div class="fdo-info-item">
                <span class="fdo-info-label">Blood Type Needed</span>
                <span class="fdo-info-value">{{ $bloodRequest->blood_type_needed }}</span>
            </div>

            <div class="fdo-info-item">
                <span class="fdo-info-label">Units Needed</span>
                <span class="fdo-info-value">{{ $bloodRequest->units_needed }} {{ Str::plural('unit', $bloodRequest->units_needed) }}</span>
            </div>

            <div class="fdo-info-item">
                <span class="fdo-info-label">Priority</span>
                <span class="fdo-info-value">
                    <span class="fdo-urgency-dot" style="background: {{ $urgencyColors[$effectiveUrgency] ?? '#B8B3AC' }};"></span>
                    @if($effectiveUrgency)
                        {{ ucfirst($effectiveUrgency) }}
                        <i class="ph-fill ph-check-circle" style="color: #2F7B4C; font-size: .82rem;" title="Priority set by your staff"></i>
                    @else
                        Not set <span style="font-weight:400; color:var(--bl-muted);">(suggested {{ ucfirst($suggestedPriority) }})</span>
                    @endif
                </span>
            </div>

            <div class="fdo-info-item">
                <span class="fdo-info-label">Requester</span>
                <span class="fdo-info-value">{{ $bloodRequest->requester->name ?? 'Deleted account' }}</span>
            </div>

            <div class="fdo-info-item">
                <span class="fdo-info-label">Contact</span>
                <span class="fdo-info-value">{{ $bloodRequest->requester->email ?? '—' }}</span>
            </div>

            <div class="fdo-info-item">
                <span class="fdo-info-label">Requested On</span>
                <span class="fdo-info-value">{{ $bloodRequest->created_at->toDisplay()->format('M d, Y') }}</span>
            </div>

            @if($bloodRequest->expires_at)
                <div class="fdo-info-item">
                    <span class="fdo-info-label">Expires On</span>
                    <span class="fdo-info-value" style="color: {{ $daysLeft < 0 ? '#A6322F' : ($daysLeft <= 2 ? '#E0A030' : '#2F7B4C') }};">
                        {{ $bloodRequest->expires_at->format('M d, Y') }}
                        @if($daysLeft !== null)
                            ({{ $daysLeft >= 0 ? $daysLeft . ' days left' : abs($daysLeft) . ' days overdue' }})
                        @endif
                    </span>
                </div>
            @endif
        </div>

        @if($bloodRequest->notes)
            <div class="fdo-section">
                <h3 class="fdo-section-title">Reason for Request</h3>
                <p class="fdo-text">{{ $bloodRequest->notes }}</p>
            </div>
        @endif

        @if($status === 'open' || $status === 'awaiting_stock')
            <div class="fdo-section">
                <h3 class="fdo-section-title">Current Stock Availability</h3>
                <div class="fdo-stock-compare">
                    <div class="fdo-stock-item">
                        <span class="fdo-stock-label">Requested</span>
                        <span class="fdo-stock-value">{{ $bloodRequest->units_needed }}</span>
                    </div>
                    <span class="fdo-stock-arrow"><i class="ph ph-arrow-right"></i></span>
                    <div class="fdo-stock-item">
                        <span class="fdo-stock-label">Available in Stock</span>
                        <span class="fdo-stock-value" style="color: {{ ($currentStock->units_available ?? 0) >= $bloodRequest->units_needed ? '#2F7B4C' : '#A6322F' }};">
                            {{ $currentStock->units_available ?? 0 }}
                        </span>
                    </div>
                </div>
                @if(($currentStock->units_available ?? 0) < $bloodRequest->units_needed)
                    <div class="fdo-alert fdo-alert-warning" style="margin-top: 1rem; margin-bottom: 0;">
                        <i class="ph-fill ph-warning"></i>
                        Insufficient stock to fulfill this request. Need {{ $bloodRequest->units_needed - ($currentStock->units_available ?? 0) }} more units.
                    </div>
                @endif
            </div>
        @endif

        @if(! empty($nearby))
            <div class="fdo-section">
                <h3 class="fdo-section-title">Nearby Facilities With {{ $bloodRequest->blood_type_needed }} In Stock</h3>
                <p style="color:var(--bl-muted); font-size:.85rem; margin-top:-.5rem;">You are waiting for stock. These verified facilities have the type now, so you can refer the requester or arrange a transfer. Drive times are estimates.</p>
                @foreach($nearby as $f)
                    <div class="d-flex align-items-center gap-3 py-2" style="border-top:1px solid var(--bl-border);">
                        <div class="me-auto">
                            <div style="font-weight:700;">{{ $f['name'] }}</div>
                            <div style="color:var(--bl-muted); font-size:.82rem;">
                                {{ collect([$f['city'], $f['bags'] . ' bag' . ($f['bags'] === 1 ? '' : 's') . ' in stock', $f['distance'] ? $f['distance'] . ' · about ' . $f['drive'] . ' by car' : null])->filter()->join(' · ') }}
                            </div>
                        </div>
                        @if($f['phone'])
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $f['phone']) }}" class="fdo-btn-secondary"><i class="ph ph-phone"></i> {{ $f['phone'] }}</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if($issuedBags->isNotEmpty())
            <div class="fdo-section">
                <h3 class="fdo-section-title">Bags Issued ({{ $issuedBags->count() }})</h3>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($issuedBags as $bag)
                        <a href="{{ route('organization.stock.trace', ['unit' => $bag->id]) }}" class="fdo-bag" title="Trace this bag: {{ $bag->volume_ml }} mL, {{ str_replace('_', ' ', $bag->source) }}">{{ $bag->unit_number }} &middot; {{ $bag->blood_type }}</a>
                    @endforeach
                </div>
            </div>
        @endif

        @if($bloodRequest->document_path)
            <div class="fdo-section">
                <h3 class="fdo-section-title">Supporting Document</h3>
                <a href="{{ route('organization.requests.document', $bloodRequest) }}" class="fdo-btn-secondary" target="_blank">
                    <i class="ph ph-file-pdf"></i> View Document
                </a>
            </div>
        @endif

        <div class="fdo-actions">
            @if($status === 'open' && !$bloodRequest->priority_confirmed)
                <form method="POST" action="{{ route('organization.requests.priority', $bloodRequest) }}" class="d-flex gap-2 align-items-center">
                    @csrf
                    <select name="confirmed_urgency" class="form-select" style="width:auto;" aria-label="Priority to set">
                        @foreach (['low', 'medium', 'critical'] as $level)
                            <option value="{{ $level }}" @selected($suggestedPriority === $level)>{{ ucfirst($level) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="fdo-btn-primary">
                        <i class="ph ph-check-circle"></i> Set Priority
                    </button>
                </form>
            @endif

            @if($status === 'open' && $bloodRequest->priority_confirmed)
                <form method="POST" action="{{ route('organization.requests.dispatch', $bloodRequest) }}" @if ($dispatchConfirm) data-confirm="{{ $dispatchConfirm }}" @endif>
                    @csrf
                    <button type="submit" class="fdo-btn-primary">
                        <i class="ph ph-tray-arrow-up"></i> Dispatch Units
                    </button>
                </form>
            @endif

            @if($status === 'awaiting_stock')
                <form method="POST" action="{{ route('organization.requests.dispatch', $bloodRequest) }}" @if ($dispatchConfirm) data-confirm="{{ $dispatchConfirm }}" @endif>
                    @csrf
                    <button type="submit" class="fdo-btn-primary" {{ ($currentStock->units_available ?? 0) < $bloodRequest->units_needed ? 'disabled' : '' }}>
                        <i class="ph ph-arrow-clockwise"></i> Retry Dispatch
                    </button>
                </form>
            @endif

            @if(($status === 'open' || $status === 'awaiting_stock') && $daysLeft !== null && $daysLeft < 0)
                <form method="POST" action="{{ route('organization.requests.expire', $bloodRequest) }}">
                    @csrf
                    <button type="submit" class="fdo-btn-outline">
                        <i class="ph ph-x-circle"></i> Mark as Expired
                    </button>
                </form>
            @endif
        </div>
    </div>

    @php
        $donorsWhoDonated = $bloodRequest->donations->pluck('donor_id')->all();
        $responseBadges = [
            'interested' => ['class' => 'fdo-badge-open', 'label' => 'Offered to help'],
            'confirmed' => ['class' => 'fdo-badge-fulfilled', 'label' => 'Confirmed'],
            'declined' => ['class' => 'fdo-badge-expired', 'label' => 'Declined'],
        ];
    @endphp

    <div class="fdo-panel">
        <h3 class="fdo-section-title">Donors Who Offered to Help ({{ $bloodRequest->responses->count() }})</h3>

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @if ($bloodRequest->responses->isEmpty())
            <p class="fdo-text mb-0">No donor has responded to this request yet.</p>
        @else
            <table class="fdo-table">
                <thead>
                    <tr>
                        <th>Donor</th>
                        <th>Blood Type</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bloodRequest->responses as $response)
                        @php
                            $profile = $response->donor?->donorProfile;
                            $hasDonated = $response->donor_id !== null && in_array($response->donor_id, $donorsWhoDonated);
                            $badge = $responseBadges[$response->status];
                        @endphp
                        <tr>
                            <td>
                                {{ $response->donor->name ?? 'Deleted account' }}
                                @if ($profile?->verification_status === 'approved')
                                    <i class="ph-fill ph-seal-check text-success" title="Verified donor"></i>
                                @endif
                                <div class="small text-secondary">{{ $response->donor->city ?? '' }}</div>
                            </td>
                            <td>{{ $profile->blood_type ?? 'Unknown' }}</td>
                            <td>
                                @if ($hasDonated)
                                    <span class="fdo-badge-fulfilled"><i class="ph ph-drop"></i> Donated</span>
                                @else
                                    <span class="{{ $badge['class'] }}">{{ $badge['label'] }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($hasDonated)
                                    <span class="small text-secondary">Donation recorded</span>
                                @elseif ($response->donor_id === null)
                                    <span class="small text-secondary">Account deleted</span>
                                @elseif ($response->status === 'confirmed')
                                    <form method="POST" action="{{ route('organization.requests.responses.donation', [$bloodRequest, $response]) }}" class="d-flex flex-wrap gap-2 align-items-center">
                                        @csrf
                                        <select name="blood_type" class="form-select form-select-sm" style="width:auto;" aria-label="Blood type donated">
                                            @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $type)
                                                <option value="{{ $type }}" @selected($type === ($profile->blood_type ?? $bloodRequest->blood_type_needed))>{{ $type }}</option>
                                            @endforeach
                                        </select>
                                        <span class="small text-secondary">1 bag</span>
                                        <button type="submit" class="fdo-btn-primary" style="padding:.4rem .8rem;"><i class="ph ph-drop-half"></i> Record donation</button>
                                    </form>
                                    <form method="POST" action="{{ route('organization.requests.responses.update', [$bloodRequest, $response]) }}" class="mt-2">
                                        @csrf
                                        <input type="hidden" name="status" value="declined">
                                        <button type="submit" class="btn btn-sm btn-link text-secondary p-0">Decline instead</button>
                                    </form>
                                @else
                                    <div class="d-flex gap-2">
                                        @if ($response->status !== 'confirmed')
                                            <form method="POST" action="{{ route('organization.requests.responses.update', [$bloodRequest, $response]) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="confirmed">
                                                <button type="submit" class="fdo-btn-primary" style="padding:.4rem .8rem;"><i class="ph ph-check"></i> Confirm</button>
                                            </form>
                                        @endif
                                        @if ($response->status !== 'declined')
                                            <form method="POST" action="{{ route('organization.requests.responses.update', [$bloodRequest, $response]) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="declined">
                                                <button type="submit" class="fdo-btn-outline" style="padding:.4rem .8rem;"><i class="ph ph-x"></i> Decline</button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if($bloodRequest->donations->count() > 0)
        <div class="fdo-panel">
            <h3 class="fdo-section-title">Donations Made for This Request ({{ $bloodRequest->donations->count() }})</h3>
            <table class="fdo-table">
                <thead>
                    <tr>
                        <th>Donor</th>
                        <th>Blood Type</th>
                        <th>Units</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bloodRequest->donations as $donation)
                        <tr>
                            <td>{{ $donation->donor->name ?? 'Deleted account' }}</td>
                            <td>{{ $donation->blood_type ?? '—' }}</td>
                            <td>{{ $donation->units }} unit{{ $donation->units === 1 ? '' : 's' }}</td>
                            <td>{{ $donation->donation_date->format('M d, Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

</x-layouts.organization>
