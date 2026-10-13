<x-landingPage.orgSidebar heading="Blood Stock" subheading="Live inventory, counted automatically from donations and usage">

    @php
        $bloodTypeMeta = [
            'O-'  => ['name' => 'O Negative', 'note' => 'universal donor'],
            'O+'  => ['name' => 'O Positive', 'note' => 'most requested'],
            'A-'  => ['name' => 'A Negative', 'note' => 'rare type'],
            'A+'  => ['name' => 'A Positive', 'note' => 'common type'],
            'B-'  => ['name' => 'B Negative', 'note' => 'rare type'],
            'B+'  => ['name' => 'B Positive', 'note' => 'common type'],
            'AB-' => ['name' => 'AB Negative', 'note' => 'rare type'],
            'AB+' => ['name' => 'AB Positive', 'note' => 'universal recipient'],
        ];

        // Stock is computed server-side — units collected minus units dispatched/expired.
        $maxStock = max(1, collect($bloodTypes)->map(fn($t) => (int) ($stock[$t]->units_available ?? 0))->max());
        $lowStockThreshold = 5;

        $lowTypes = collect($bloodTypes)->filter(fn($t) => (int) ($stock[$t]->units_available ?? 0) < $lowStockThreshold);
    @endphp

    <style>
        .fdo { color: #1C1C1E; }

        /* ===== Banner ===== */
        .fdo-banner { position: relative; overflow: hidden; background: linear-gradient(120deg, #7A231D 0%, #8E2A23 60%, #7A231D 100%); border-radius: 20px; padding: 2.25rem 2.5rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; }
        .fdo-banner::before { content: ''; position: absolute; right: -70px; top: -70px; width: 240px; height: 240px; border-radius: 50%; background: rgba(255,255,255,.07); }
        .fdo-banner::after { content: ''; position: absolute; right: 90px; bottom: -110px; width: 180px; height: 180px; border-radius: 50%; background: rgba(255,255,255,.05); }
        .fdo-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .78rem; letter-spacing: .06em; text-transform: uppercase; display: flex; align-items: center; gap: .4rem; position: relative; z-index: 1; }
        .fdo-banner h1 { color: #fff; font-weight: 800; font-size: 2rem; margin: .3rem 0 .5rem; letter-spacing: -0.015em; position: relative; z-index: 1; }
        .fdo-banner p { color: rgba(255,255,255,.78); font-size: .88rem; margin: 0; max-width: 34rem; position: relative; z-index: 1; }
        .fdo-banner-actions { display: flex; gap: .6rem; position: relative; z-index: 1; }
        .fdo-btn-ghost { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25); color: #fff; border-radius: 10px; padding: .65rem 1.2rem; font-weight: 700; font-size: .84rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; }
        .fdo-btn-ghost:hover { background: rgba(255,255,255,.24); color: #fff; }
        .fdo-btn-white { background: #fff; border: 0; color: #7A231D; border-radius: 10px; padding: .65rem 1.2rem; font-weight: 700; font-size: .84rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; }
        .fdo-btn-white:hover { background: #FDEDEF; color: #7A231D; }

        /* ===== Alerts ===== */
        .fdo-alert { border-radius: 12px; padding: .85rem 1.1rem; font-size: .88rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .55rem; }
        .fdo-alert-danger { background: #FBE3E1; color: #7A231D; }
        .fdo-alert-warning { background: #FEF3D6; color: #92700F; }
        .fdo-alert-success { background: #DFF3E6; color: #2F7B4C; }

        /* ===== KPI cards ===== */
        .fdo-kpi { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.15rem 1.25rem; height: 100%; display: flex; align-items: flex-start; gap: .9rem; transition: box-shadow .15s ease, transform .15s ease; position: relative; overflow: hidden; }
        .fdo-kpi:hover { box-shadow: 0 10px 24px rgba(28,28,30,.07); transform: translateY(-2px); }
        .fdo-kpi .ic { width: 46px; height: 46px; border-radius: 12px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; color: #fff; }
        .fdo-kpi .num { font-weight: 800; font-size: 1.5rem; line-height: 1.1; letter-spacing: -0.01em; }
        .fdo-kpi .lbl { font-weight: 700; font-size: .82rem; }
        .fdo-kpi .sub { color: #9A968F; font-size: .74rem; margin-top: .1rem; }

        /* ===== Panels ===== */
        .fdo-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.35rem 1.5rem; }
        .fdo-panel-title { font-weight: 700; font-size: .95rem; display: flex; align-items: center; gap: .45rem; margin-bottom: 1rem; }
        .fdo-panel-title i { color: #A6322F; }
        .fdo-panel-sub { color: #9A968F; font-size: .76rem; font-weight: 500; }
        .fdo-section-link { font-size: .8rem; font-weight: 700; color: #7A231D; text-decoration: none; white-space: nowrap; }
        .fdo-section-link:hover { color: #611B16; text-decoration: underline; }

        /* ===== Stock rows (read-only — computed automatically) ===== */
        .fdo-stock-row { display: flex; align-items: center; gap: .8rem; padding: .7rem 0; border-bottom: 1px solid #F5F2EF; }
        .fdo-stock-row:last-child { border-bottom: 0; }
        .fdo-stock-bt { width: 48px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; height: 34px; border-radius: 8px; background: linear-gradient(135deg, #C85A54, #A6322F); color: #fff; font-weight: 800; font-size: .85rem; }
        .fdo-stock-row.low .fdo-stock-bt { background: linear-gradient(135deg, #E8B23A, #C98A0F); }
        .fdo-stock-info { width: 130px; flex-shrink: 0; }
        .fdo-stock-info .name { font-weight: 700; font-size: .86rem; }
        .fdo-stock-info .cap { color: #9A968F; font-size: .72rem; }
        .fdo-stock-bar { flex: 1; height: 10px; background: #F1EDE9; border-radius: 999px; overflow: hidden; min-width: 60px; }
        .fdo-stock-bar .fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #C85A54, #A6322F); transition: width .4s ease; }
        .fdo-stock-row.low .fdo-stock-bar .fill { background: linear-gradient(90deg, #E8B23A, #C98A0F); }
        .fdo-stock-num { width: 46px; text-align: right; font-weight: 800; font-size: .95rem; flex-shrink: 0; }
        .fdo-stock-num.low { color: #A6322F; }
        .fdo-stock-pill { flex-shrink: 0; }

        /* ===== Buttons / inputs ===== */
        .fdo-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .6rem 1.2rem; font-weight: 700; font-size: .85rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; }
        .fdo-btn-primary:hover { background: #611B16; color: #fff; }
        .fdo-btn-outline-sm { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 8px; font-size: .76rem; font-weight: 600; padding: .4rem .9rem; white-space: nowrap; text-decoration: none; display: inline-flex; align-items: center; gap: .3rem; }
        .fdo-btn-outline-sm:hover { background: #7A231D; color: #fff; }
        .fdo-input, .fdo-select { border: 1px solid #E4E1DC; border-radius: 10px; font-size: .88rem; padding: .6rem .85rem; }
        .fdo-input:focus, .fdo-select:focus { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
        .fdo-label { font-size: .72rem; font-weight: 700; color: #4A4744; margin-bottom: .3rem; }

        /* ===== Badges ===== */
        .fdo-badge { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fdo-badge-low { background: #FEF3D6; color: #92700F; }
        .fdo-badge-ok { background: #DFF3E6; color: #2F7B4C; }
        .fdo-badge-in { background: #DFF3E6; color: #2F7B4C; }
        .fdo-badge-out { background: #FBE3E1; color: #A6322F; }

        /* ===== Table ===== */
        .fdo-table-wrap { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; overflow: hidden; }
        .fdo-table { width: 100%; margin-bottom: 0; font-size: .88rem; }
        .fdo-table thead th { background: #FAF8F6; color: #9A968F; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; padding: .8rem 1rem; border-bottom: 1px solid #F1EDE9; white-space: nowrap; }
        .fdo-table tbody td { padding: .8rem 1rem; border-bottom: 1px solid #F5F2EF; vertical-align: middle; }
        .fdo-table tbody tr:last-child td { border-bottom: 0; }
        .fdo-table tbody tr { transition: background .12s ease; }
        .fdo-table tbody tr:hover { background: #FAF8F6; }

        /* ===== Intake / Dispatch forms ===== */
        .fdo-log-form { background: #FAF8F6; border: 1px solid #F1EDE9; border-radius: 12px; padding: 1rem 1.1rem; }
        .quick-add { display: flex; gap: .5rem; flex-wrap: wrap; }
        .quick-add .chip-btn { border: 1px solid #E4E1DC; background: #fff; border-radius: 8px; font-weight: 800; font-size: .8rem; color: #A6322F; padding: .45rem .8rem; }
        .quick-add .chip-btn:hover { background: linear-gradient(135deg, #C85A54, #A6322F); color: #fff; border-color: transparent; }
        .fdo-stock-tabs { display: flex; gap: .4rem; margin-bottom: 1rem; background: #FAF8F6; border: 1px solid #F1EDE9; border-radius: 12px; padding: .35rem; }
        .fdo-stock-tab { flex: 1; border: 0; background: transparent; border-radius: 9px; padding: .55rem .7rem; font-weight: 700; font-size: .8rem; color: #9A968F; display: inline-flex; align-items: center; justify-content: center; gap: .35rem; cursor: pointer; }
        .fdo-stock-tab.active { background: #fff; color: #7A231D; box-shadow: 0 1px 4px rgba(28,28,30,.06); }
        .fdo-stock-pane { display: none; }
        .fdo-stock-pane.active { display: block; }
        .fdo-btn-dispatch { background: #2C5FA3; border: 0; color: #fff; border-radius: 10px; padding: .6rem 1.2rem; font-weight: 700; font-size: .85rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; }
        .fdo-btn-dispatch:hover { background: #234d86; color: #fff; }

        /* ===== Clickable KPI + slide-over ===== */
        .fdo-kpi-btn { width: 100%; text-align: left; border: 0; padding: 0; background: transparent; cursor: pointer; }
        .fdo-kpi-btn .fdo-kpi { width: 100%; }
        .fdo-kpi-btn:focus-visible .fdo-kpi { outline: 2px solid #2C5FA3; outline-offset: 2px; }
        .fdo-kpi-btn[aria-disabled="true"] { cursor: default; }
        .fdo-kpi-btn:not([aria-disabled="true"]) .fdo-kpi:hover { box-shadow: 0 10px 24px rgba(44,95,163,.14); }
        .fdo-kpi .hint { color: #2C5FA3; font-size: .7rem; font-weight: 700; margin-top: .25rem; }

        .fdo-drawer-backdrop { position: fixed; inset: 0; background: rgba(28,28,30,.42); z-index: 1040; opacity: 0; pointer-events: none; transition: opacity .2s ease; }
        .fdo-drawer-backdrop.open { opacity: 1; pointer-events: auto; }
        .fdo-drawer { position: fixed; top: 0; right: 0; height: 100%; width: min(440px, 100%); background: #fff; z-index: 1050; box-shadow: -12px 0 40px rgba(28,28,30,.18); transform: translateX(100%); transition: transform .25s ease; display: flex; flex-direction: column; }
        .fdo-drawer.open { transform: translateX(0); }
        .fdo-drawer-head { padding: 1.25rem 1.35rem; border-bottom: 1px solid #F1EDE9; display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
        .fdo-drawer-head h2 { font-size: 1.05rem; font-weight: 800; margin: 0 0 .2rem; }
        .fdo-drawer-close { border: 0; background: #FAF8F6; width: 34px; height: 34px; border-radius: 8px; color: #4A4744; display: inline-flex; align-items: center; justify-content: center; }
        .fdo-drawer-close:hover { background: #F1EDE9; }
        .fdo-drawer-body { padding: 1rem 1.15rem 1.5rem; overflow-y: auto; flex: 1; }
        .fdo-expire-item { border: 1px solid #F1EDE9; border-radius: 12px; padding: .9rem 1rem; margin-bottom: .75rem; background: #FAF8F6; }
        .fdo-expire-item:last-child { margin-bottom: 0; }
        .fdo-expire-meta { display: flex; align-items: center; gap: .65rem; margin-bottom: .7rem; }
        .fdo-expire-meta .info { flex: 1; min-width: 0; }
        .fdo-expire-meta .title { font-weight: 700; font-size: .88rem; }
        .fdo-expire-meta .sub { color: #9A968F; font-size: .74rem; }
        .fdo-expire-actions { display: flex; gap: .45rem; flex-wrap: wrap; }
        .fdo-btn-xs { border-radius: 8px; font-size: .72rem; font-weight: 700; padding: .4rem .7rem; display: inline-flex; align-items: center; gap: .3rem; border: 0; }
        .fdo-btn-xs-discard { background: #FBE3E1; color: #A6322F; }
        .fdo-btn-xs-discard:hover { background: #f4cfcb; color: #7A231D; }
        .fdo-btn-xs-priority { background: #DCE8F8; color: #2C5FA3; }
        .fdo-btn-xs-priority:hover { background: #c8daf3; color: #234d86; }
        .fdo-badge-expire { background: #FEF3D6; color: #92700F; }

        @media (max-width: 575.98px) {
            .fdo-banner { padding: 1.75rem 1.5rem; }
            .fdo-stock-info { display: none; }
        }
    </style>

    <div class="fdo">

        <!-- ===== Page banner ===== -->
        <div class="fdo-banner">
            <div>
                <div class="eyebrow"><i class="bi bi-droplet-half"></i> Blood Bank &middot; Live Inventory &middot; {{ now()->format('l, F j') }}</div>
                <h1>Blood Stock Levels</h1>
                <p>Counts update automatically as donations are logged and units are dispatched or expire — no manual tallies needed.</p>
            </div>
            <div class="fdo-banner-actions">
                <a href="#stock-actions" class="fdo-btn-ghost" data-stock-tab="intake"><i class="bi bi-box-arrow-in-down"></i> Record Intake</a>
                <a href="#stock-actions" class="fdo-btn-ghost" data-stock-tab="dispatch"><i class="bi bi-box-arrow-up"></i> Log Dispatch</a>
                <a href="#movements" class="fdo-btn-white"><i class="bi bi-journal-text"></i> Movements</a>
            </div>
        </div>

        @if (session('success'))
            <div class="fdo-alert fdo-alert-success"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="fdo-alert fdo-alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="fdo-alert fdo-alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($lowTypes->isNotEmpty())
            <div class="fdo-alert fdo-alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>
                    <b>{{ $lowTypes->map(fn($t) => $t)->join(', ') }}</b>
                    {{ $lowTypes->count() > 1 ? 'are' : 'is' }} below {{ $lowStockThreshold }} units —
                    stock is counted automatically, so logging new donations or a drive will replenish these counts.
                </span>
            </div>
        @endif

        @if (($stats['expiringSoon'] ?? 0) > 0)
            <div class="fdo-alert fdo-alert-warning">
                <i class="bi bi-clock-history"></i>
                {{ $stats['expiringSoon'] }} unit{{ $stats['expiringSoon'] > 1 ? 's' : '' }} expire within 7 days — prioritize them for open requests.
            </div>
        @endif

        <!-- ===== KPI cards ===== -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="fdo-kpi">
                    <div class="ic" style="background: linear-gradient(135deg,#C85A54,#A6322F);"><i class="bi bi-droplet-half"></i></div>
                    <div>
                        <div class="num">{{ $stats['totalStock'] }}</div>
                        <div class="lbl">Total Units</div>
                        <div class="sub">auto-counted, all types</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="fdo-kpi">
                    <div class="ic" style="background: linear-gradient(135deg,#E8B23A,#C98A0F);"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div>
                        <div class="num">{{ $lowTypes->count() }}</div>
                        <div class="lbl">Low Stock Types</div>
                        <div class="sub">under {{ $lowStockThreshold }} units</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <button
                    type="button"
                    class="fdo-kpi-btn"
                    id="openExpiringPanel"
                    aria-controls="expiringDrawer"
                    title="View units expiring within 7 days"
                >
                    <div class="fdo-kpi">
                        <div class="ic" style="background: linear-gradient(135deg,#5B8DD9,#2C5FA3);"><i class="bi bi-clock-history"></i></div>
                        <div>
                            <div class="num">{{ $stats['expiringSoon'] ?? 0 }}</div>
                            <div class="lbl">Expiring Soon</div>
                            <div class="sub">within 7 days</div>
                            <div class="hint">Click to review <i class="bi bi-arrow-right-short"></i></div>
                        </div>
                    </div>
                </button>
            </div>
            <div class="col-6 col-md-3">
                <div class="fdo-kpi">
                    <div class="ic" style="background: linear-gradient(135deg,#6FBF8B,#2F7B4C);"><i class="bi bi-graph-up-arrow"></i></div>
                    <div>
                        <div class="num">+{{ $stats['unitsThisWeek'] }}</div>
                        <div class="lbl">Units This Week</div>
                        <div class="sub">donations collected</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== Stock levels + Intake ===== -->
        <div class="row g-4 mb-4">

            <!-- Stock levels (read-only — computed) -->
            <div class="col-lg-7" id="levels">
                <div class="fdo-panel h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <p class="fdo-panel-title mb-0"><i class="bi bi-box-seam"></i> Current Stock <span class="fdo-panel-sub ms-1">— computed from donations &minus; usage</span></p>
                        <span class="fdo-panel-sub">auto-updated</span>
                    </div>

                    @foreach ($bloodTypes as $type)
                        @php
                            $units = (int) ($stock[$type]->units_available ?? 0);
                            $isLow = $units < $lowStockThreshold;
                            $pct = round($units / $maxStock * 100);
                            $meta = $bloodTypeMeta[$type] ?? ['name' => $type, 'note' => ''];
                        @endphp
                        <div class="fdo-stock-row {{ $isLow ? 'low' : '' }}">
                            <span class="fdo-stock-bt">{{ $type }}</span>
                            <div class="fdo-stock-info">
                                <div class="name">{{ $meta['name'] }}</div>
                                <div class="cap">{{ $meta['note'] }}</div>
                            </div>
                            <div class="fdo-stock-bar"><div class="fill" style="width: {{ $pct }}%;"></div></div>
                            <span class="fdo-stock-num {{ $isLow ? 'low' : '' }}">{{ $units }}</span>
                            <span class="fdo-badge {{ $isLow ? 'fdo-badge-low' : 'fdo-badge-ok' }} fdo-stock-pill">
                                @if ($isLow)
                                    <i class="bi bi-exclamation-triangle-fill"></i> Low
                                @else
                                    <i class="bi bi-check-circle-fill"></i> OK
                                @endif
                            </span>
                        </div>
                    @endforeach

                    <p class="fdo-panel-sub mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>
                        Units available = donations logged &minus; units dispatched to requests &minus; expired units.
                        Counts refresh automatically — no manual entry.
                    </p>
                </div>
            </div>

            <!-- Intake / Dispatch actions -->
            <div class="col-lg-5" id="stock-actions">
                <div class="fdo-panel h-100">
                    @php $activeStockTab = session('stock_tab', old('_stock_tab', 'intake')); @endphp

                    <div class="fdo-stock-tabs" role="tablist">
                        <button type="button" class="fdo-stock-tab {{ $activeStockTab === 'intake' ? 'active' : '' }}" data-stock-tab="intake" role="tab" aria-selected="{{ $activeStockTab === 'intake' ? 'true' : 'false' }}">
                            <i class="bi bi-box-arrow-in-down"></i> Record Intake
                        </button>
                        <button type="button" class="fdo-stock-tab {{ $activeStockTab === 'dispatch' ? 'active' : '' }}" data-stock-tab="dispatch" role="tab" aria-selected="{{ $activeStockTab === 'dispatch' ? 'true' : 'false' }}">
                            <i class="bi bi-box-arrow-up"></i> Log Dispatch
                        </button>
                    </div>

                    <div class="fdo-stock-pane {{ $activeStockTab === 'intake' ? 'active' : '' }}" id="pane-intake" data-pane="intake">
                        <p class="fdo-panel-title"><i class="bi bi-box-arrow-in-down"></i> Record Stock Intake <span class="fdo-panel-sub ms-1">— the count updates itself</span></p>

                        <div class="fdo-log-form mb-4">
                            <p class="fdo-panel-title" style="font-size:.8rem;margin-bottom:.6rem;"><i class="bi bi-lightning-charge-fill"></i> Quick add — one unit per type</p>
                            <div class="quick-add">
                                @foreach ($bloodTypes as $type)
                                    <form method="POST" action="{{ route('organization.stock.intake') }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="blood_type" value="{{ $type }}">
                                        <input type="hidden" name="units" value="1">
                                        <button type="submit" class="chip-btn">{{ $type }}</button>
                                    </form>
                                @endforeach
                            </div>
                        </div>

                        <form method="POST" action="{{ route('organization.stock.intake') }}">
                            @csrf
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="fdo-label">Blood Type</label>
                                    <select name="blood_type" class="fdo-select form-select" required>
                                        @foreach ($bloodTypes as $type)
                                            <option value="{{ $type }}" @selected(old('blood_type') === $type)>{{ $type }} — {{ $bloodTypeMeta[$type]['name'] ?? $type }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="fdo-label">Units</label>
                                    <input type="number" name="units" min="1" value="{{ old('units', 1) }}" class="fdo-input form-control" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="fdo-label">Source</label>
                                <select name="source" id="stockIntakeSource" class="fdo-select form-select" required>
                                    <option value="walk_in" @selected(old('source', 'walk_in') === 'walk_in')>Walk-in donor</option>
                                    <option value="drive" @selected(old('source') === 'drive')>Donation drive / registered donor</option>
                                    <option value="transfer" @selected(old('source') === 'transfer')>Transfer from partner bank</option>
                                </select>
                            </div>

                            <div id="walkInSourceFields" class="mb-3" data-source-fields="walk_in">
                                <label class="fdo-label">Walk-in Donor Name</label>
                                <input type="text" name="walk_in_name" value="{{ old('walk_in_name') }}" class="fdo-input form-control" placeholder="e.g. Maria Santos">
                                <div class="form-text" style="font-size:.74rem;">Use this when the donor is not registered in the system.</div>
                            </div>

                            <div id="driveSourceFields" class="mb-3 position-relative" data-source-fields="drive">
                                <label class="fdo-label">Registered Donor / Requester</label>
                                <input type="text" id="intakeDonorSearchInput" class="fdo-input form-control" placeholder="Search by name or email..." autocomplete="off">
                                <input type="hidden" name="reference_id" id="intakeDonorIdField" value="{{ old('source') === 'drive' ? old('reference_id') : '' }}">
                                <div id="intakeDonorResults" class="list-group position-absolute w-100" style="z-index: 10; display:none;"></div>
                                <div id="intakeDonorSelected" class="small text-success mt-1" style="display:none;"></div>
                                <div class="form-text" style="font-size:.74rem;">Select an existing database record; the selected ID is saved as the intake reference.</div>
                            </div>

                            <div id="transferSourceFields" class="mb-3" data-source-fields="transfer">
                                <label class="fdo-label">Transfer Reference ID</label>
                                <input type="number" name="reference_id" value="{{ old('source') === 'transfer' ? old('reference_id') : '' }}" class="fdo-input form-control" placeholder="Optional partner transfer reference">
                            </div>

                            <div class="mb-3">
                                <label class="fdo-label">Expiry Date</label>
                                <input type="date" name="expires_at" value="{{ old('expires_at') }}" class="fdo-input form-control" required>
                            </div>
                            <button type="submit" class="fdo-btn-primary w-100 justify-content-center"><i class="bi bi-plus-lg"></i> Log Intake — Stock Updates Automatically</button>
                        </form>
                    </div>

                    <div class="fdo-stock-pane {{ $activeStockTab === 'dispatch' ? 'active' : '' }}" id="pane-dispatch" data-pane="dispatch">
                        <p class="fdo-panel-title"><i class="bi bi-box-arrow-up"></i> Log Dispatch / Usage <span class="fdo-panel-sub ms-1">— FIFO from oldest batch</span></p>
                        <p class="fdo-panel-sub mb-3">Units are deducted from the oldest non-expired batch first, then logged as DISPATCH or DISCARD.</p>

                        <form method="POST" action="{{ route('organization.stock.dispatch') }}">
                            @csrf
                            <input type="hidden" name="_stock_tab" value="dispatch">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="fdo-label">Blood Type</label>
                                    <select name="blood_type" class="fdo-select form-select" required>
                                        @foreach ($bloodTypes as $type)
                                            <option value="{{ $type }}" @selected(old('blood_type') === $type)>
                                                {{ $type }} — {{ (int) ($stock[$type]->units_available ?? 0) }} available
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="fdo-label">Units to Dispatch</label>
                                    <input type="number" name="units" min="1" value="{{ old('units', 1) }}" class="fdo-input form-control" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="fdo-label">Reason</label>
                                <select name="reason" class="fdo-select form-select" required>
                                    <option value="hospital_order" @selected(old('reason') === 'hospital_order')>Hospital Order</option>
                                    <option value="expired_discarded" @selected(old('reason') === 'expired_discarded')>Expired / Discarded</option>
                                    <option value="transfer" @selected(old('reason') === 'transfer')>Transfer</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="fdo-label">Reference Request ID</label>
                                <input type="number" name="request_id" value="{{ old('request_id') }}" class="fdo-input form-control" placeholder="Optional blood request ID">
                            </div>
                            <button type="submit" class="fdo-btn-dispatch w-100 justify-content-center"><i class="bi bi-send-check"></i> Log Dispatch / Usage</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @push('scripts')
        <script>
            (function () {
                const tabs = document.querySelectorAll('[data-stock-tab]');
                const panes = document.querySelectorAll('.fdo-stock-pane');

                function activateTab(name) {
                    tabs.forEach((tab) => {
                        if (tab.tagName === 'BUTTON') {
                            tab.classList.toggle('active', tab.getAttribute('data-stock-tab') === name);
                            tab.setAttribute('aria-selected', tab.getAttribute('data-stock-tab') === name ? 'true' : 'false');
                        }
                    });
                    panes.forEach((pane) => {
                        pane.classList.toggle('active', pane.getAttribute('data-pane') === name);
                    });
                }

                tabs.forEach((el) => {
                    el.addEventListener('click', (e) => {
                        const name = el.getAttribute('data-stock-tab');
                        if (!name) return;
                        if (el.tagName === 'BUTTON') e.preventDefault();
                        activateTab(name);
                    });
                });

                const sourceSelect = document.getElementById('stockIntakeSource');
                const sourceGroups = document.querySelectorAll('[data-source-fields]');
                const donorSearchInput = document.getElementById('intakeDonorSearchInput');
                const donorIdField = document.getElementById('intakeDonorIdField');
                const donorResults = document.getElementById('intakeDonorResults');
                const donorSelected = document.getElementById('intakeDonorSelected');
                let donorSearchDebounce;

                function setGroupEnabled(group, enabled) {
                    group.classList.toggle('d-none', !enabled);
                    group.querySelectorAll('input, select, textarea, button').forEach((field) => {
                        field.disabled = !enabled;
                    });
                }

                function syncSourceFields() {
                    if (!sourceSelect) return;

                    sourceGroups.forEach((group) => {
                        setGroupEnabled(group, group.getAttribute('data-source-fields') === sourceSelect.value);
                    });

                    if (sourceSelect.value !== 'drive') {
                        donorResults.style.display = 'none';
                        donorSelected.style.display = 'none';
                        donorSearchInput.value = '';
                        donorIdField.value = '';
                    }
                }

                if (sourceSelect) {
                    sourceSelect.addEventListener('change', syncSourceFields);
                    syncSourceFields();
                }

                if (donorSearchInput && donorIdField && donorResults && donorSelected) {
                    donorSearchInput.addEventListener('input', function () {
                        donorIdField.value = '';
                        donorSelected.style.display = 'none';
                        clearTimeout(donorSearchDebounce);

                        const q = donorSearchInput.value.trim();
                        if (q.length < 2) {
                            donorResults.style.display = 'none';
                            return;
                        }

                        donorSearchDebounce = setTimeout(() => {
                            fetch(`{{ route('organization.donors.search') }}?q=${encodeURIComponent(q)}`)
                                .then(res => res.json())
                                .then(records => {
                                    donorResults.innerHTML = '';
                                    if (records.length === 0) {
                                        donorResults.style.display = 'none';
                                        return;
                                    }

                                    records.forEach(record => {
                                        const item = document.createElement('button');
                                        item.type = 'button';
                                        item.className = 'list-group-item list-group-item-action';
                                        item.textContent = `${record.name} — ${record.email}`;
                                        item.addEventListener('click', () => {
                                            donorIdField.value = record.id;
                                            donorSearchInput.value = record.name;
                                            donorSelected.textContent = `Selected: ${record.name}`;
                                            donorSelected.style.display = 'block';
                                            donorResults.style.display = 'none';
                                        });
                                        donorResults.appendChild(item);
                                    });

                                    donorResults.style.display = 'block';
                                });
                        }, 300);
                    });

                    document.addEventListener('click', (e) => {
                        if (!donorResults.contains(e.target) && e.target !== donorSearchInput) {
                            donorResults.style.display = 'none';
                        }
                    });
                }

                const openExpiringBtn = document.getElementById('openExpiringPanel');
                const closeExpiringBtn = document.getElementById('closeExpiringPanel');
                const expiringDrawer = document.getElementById('expiringDrawer');
                const expiringBackdrop = document.getElementById('expiringBackdrop');

                function openExpiringPanel() {
                    if (!expiringDrawer || !expiringBackdrop) return;
                    expiringBackdrop.hidden = false;
                    requestAnimationFrame(() => {
                        expiringDrawer.classList.add('open');
                        expiringBackdrop.classList.add('open');
                        expiringDrawer.setAttribute('aria-hidden', 'false');
                    });
                    document.body.style.overflow = 'hidden';
                }

                function closeExpiringPanel() {
                    if (!expiringDrawer || !expiringBackdrop) return;
                    expiringDrawer.classList.remove('open');
                    expiringBackdrop.classList.remove('open');
                    expiringDrawer.setAttribute('aria-hidden', 'true');
                    document.body.style.overflow = '';
                    setTimeout(() => { expiringBackdrop.hidden = true; }, 220);
                }

                if (openExpiringBtn) {
                    openExpiringBtn.addEventListener('click', openExpiringPanel);
                }
                if (closeExpiringBtn) closeExpiringBtn.addEventListener('click', closeExpiringPanel);
                if (expiringBackdrop) expiringBackdrop.addEventListener('click', closeExpiringPanel);
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && expiringDrawer?.classList.contains('open')) {
                        closeExpiringPanel();
                    }
                });

                @if (session('open_expiring_panel'))
                    openExpiringPanel();
                @endif
            })();
        </script>
        @endpush

        <!-- ===== Recent movements ===== -->
        <div id="movements" class="mb-2">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <p class="fdo-panel-title mb-0"><i class="bi bi-journal-text"></i> Recent Stock Movements <span class="fdo-panel-sub ms-1">— every unit in and out, auto-logged</span></p>
                <span class="fdo-panel-sub">{{ $movements->total() }} recorded</span>
            </div>
            <div class="fdo-table-wrap">
                <div class="table-responsive">
                    <table class="fdo-table">
                        <thead>
                            <tr>
                                <th class="ps-3">Type</th>
                                <th>Change</th>
                                <th>Reason</th>
                                <th>Reference</th>
                                <th>By</th>
                                <th class="pe-3">When</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($movements as $mv)
                                <tr>
                                    <td class="ps-3"><span class="fdo-stock-bt" style="width:38px;height:30px;font-size:.75rem;">{{ $mv->blood_type }}</span></td>
                                    <td>
                                        <span class="fdo-badge {{ $mv->change > 0 ? 'fdo-badge-in' : 'fdo-badge-out' }}">
                                            <i class="bi bi-arrow-{{ $mv->change > 0 ? 'up' : 'down' }}-short"></i>
                                            {{ $mv->change > 0 ? '+' : '' }}{{ $mv->change }}
                                        </span>
                                    </td>
                                    <td>{{ $mv->reason }}</td>
                                    <td class="text-secondary small">{{ $mv->reference ?? '—' }}</td>
                                    <td class="small">{{ $mv->actor?->name ?? 'System' }}</td>
                                    <td class="pe-3 text-secondary small">{{ $mv->created_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-secondary py-4">No stock movements yet — counts appear here automatically as donations and dispatches occur.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-2">{{ $movements->links() }}</div>
        </div>

        <!-- ===== Expiring soon slide-over ===== -->
        <div class="fdo-drawer-backdrop" id="expiringBackdrop" hidden></div>
        <aside class="fdo-drawer" id="expiringDrawer" aria-hidden="true" aria-labelledby="expiringDrawerTitle" role="dialog">
            <div class="fdo-drawer-head">
                <div>
                    <h2 id="expiringDrawerTitle"><i class="bi bi-clock-history me-1" style="color:#2C5FA3;"></i> Expiring Within 7 Days</h2>
                    <p class="fdo-panel-sub mb-0">{{ $expiringUnits->count() }} unit{{ $expiringUnits->count() === 1 ? '' : 's' }} · nearest expiry first</p>
                </div>
                <button type="button" class="fdo-drawer-close" id="closeExpiringPanel" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="fdo-drawer-body">
                @forelse ($expiringUnits as $unit)
                    @php
                        $daysLeft = (int) floor(now()->startOfDay()->diffInDays($unit->expires_at->copy()->startOfDay(), false));
                        $daysLabel = $daysLeft < 0
                            ? 'Expired ' . abs($daysLeft) . (abs($daysLeft) === 1 ? ' day ago' : ' days ago')
                            : ($daysLeft === 0 ? 'Expires today' : ($daysLeft === 1 ? '1 day left' : "{$daysLeft} days left"));
                        $sourceLabel = str_replace('_', ' ', $unit->source);
                    @endphp
                    <div class="fdo-expire-item">
                        <div class="fdo-expire-meta">
                            <span class="fdo-stock-bt" style="width:42px;height:32px;font-size:.78rem;">{{ $unit->blood_type }}</span>
                            <div class="info">
                                <div class="title">Unit #{{ $unit->id }} · {{ $unit->expires_at->format('M j, Y') }}</div>
                                <div class="sub">
                                    {{ ucfirst($sourceLabel) }}
                                    @if ($unit->donor)
                                        · {{ $unit->donor->name }}
                                    @endif
                                    · logged {{ $unit->created_at->diffForHumans() }}
                                </div>
                            </div>
                            <span class="fdo-badge fdo-badge-expire">{{ $daysLabel }}</span>
                        </div>
                        <div class="fdo-expire-actions">
                            <form method="POST" action="{{ route('organization.stock.unit-action', $unit) }}" onsubmit="return confirm('Discard unit #{{ $unit->id }} ({{ $unit->blood_type }})?');">
                                @csrf
                                <input type="hidden" name="action" value="discard">
                                <button type="submit" class="fdo-btn-xs fdo-btn-xs-discard"><i class="bi bi-trash3"></i> Discarded</button>
                            </form>
                            <form method="POST" action="{{ route('organization.stock.unit-action', $unit) }}" onsubmit="return confirm('Priority dispatch unit #{{ $unit->id }} ({{ $unit->blood_type }})?');">
                                @csrf
                                <input type="hidden" name="action" value="priority_dispatch">
                                <button type="submit" class="fdo-btn-xs fdo-btn-xs-priority"><i class="bi bi-lightning-charge-fill"></i> Priority Dispatch</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-secondary py-5">
                        <i class="bi bi-check-circle" style="font-size:1.6rem;color:#2F7B4C;"></i>
                        <p class="mt-2 mb-0" style="font-size:.9rem;font-weight:600;">No units expiring in the next 7 days.</p>
                    </div>
                @endforelse
            </div>
        </aside>

    </div>

</x-landingPage.orgSidebar>