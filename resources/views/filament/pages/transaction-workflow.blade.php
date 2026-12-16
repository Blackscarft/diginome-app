<x-filament-panels::page>
    @if (! $receipt)
        <x-filament::section>
            <div class="twf-empty">Transaksi tidak ditemukan.</div>
        </x-filament::section>
    @else
        @php
            $statusOptions = \App\Models\Receipt::statusOptions();
            $methodOptions = \App\Models\Receipt::paymentMethodOptions();
            $statusColor = match ($receipt->status) {
                'draft' => 'gray',
                'pending_reconciliation' => 'warning',
                'matched', 'verified', 'approved' => 'success',
                'pending_verification', 'pending_approval' => 'info',
                default => 'gray',
            };

            $infoItems = [
                ['label' => 'Nomor Settlement', 'value' => $receipt->settlement_number ?: '-'],
                ['label' => 'Cabang', 'value' => $receipt->branch?->branch_name ?? '-'],
                ['label' => 'Donatur', 'value' => $donorNames ? implode(', ', $donorNames) : '-'],
                ['label' => 'Metode Pembayaran', 'value' => $methodOptions[$receipt->payment_method] ?? $receipt->payment_method ?? '-'],
                ['label' => 'Rekening Kas/Bank', 'value' => $receipt->accountableName()],
                [
                    'label' => 'Akun Kas/Bank (COA)',
                    'value' => $postingAccounts['cash_bank']['code']
                        ? $postingAccounts['cash_bank']['code'] . ' - ' . $postingAccounts['cash_bank']['name']
                        : '-',
                    'hint' => $postingAccounts['cash_bank']['code']
                        ? null
                        : 'Belum dipetakan pada master rekening kas/bank.',
                ],
                ['label' => 'Fund', 'value' => $fundNames ? implode(', ', $fundNames) : '-'],
                ['label' => 'Program', 'value' => '-', 'hint' => 'Data penerimaan belum terhubung ke program.'],
                ['label' => 'Dibuat Oleh', 'value' => $creatorName ?? '-'],
                ['label' => 'Dibuat Pada', 'value' => $receipt->created_at?->format('d M Y H:i') ?? '-'],
            ];
        @endphp

        <div class="twf">
            <style>
                .twf {
                    display: flex;
                    flex-direction: column;
                    gap: 1.5rem;
                }

                /* Ringkasan transaksi */
                .twf-summary {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: flex-start;
                    justify-content: space-between;
                    gap: 1rem;
                    margin-bottom: 1.5rem;
                    padding: 1.25rem 1.5rem;
                    border: 1px solid var(--gray-200);
                    border-radius: 0.9rem;
                    background: linear-gradient(135deg, var(--primary-50), var(--gray-50));
                }

                .dark .twf-summary {
                    border-color: rgba(255, 255, 255, 0.1);
                    background: linear-gradient(135deg, rgba(245, 158, 11, 0.08), rgba(255, 255, 255, 0.02));
                }

                .twf-summary-label {
                    font-size: 0.7rem;
                    font-weight: 600;
                    letter-spacing: 0.08em;
                    text-transform: uppercase;
                    color: var(--gray-500);
                }

                .twf-summary-amount {
                    margin-top: 0.15rem;
                    font-size: 1.65rem;
                    font-weight: 700;
                    line-height: 1.2;
                    color: var(--gray-950);
                }

                .dark .twf-summary-amount {
                    color: #fff;
                }

                .twf-summary-meta {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    gap: 0.5rem;
                    margin-top: 0.4rem;
                    font-size: 0.8rem;
                    color: var(--gray-600);
                }

                .dark .twf-summary-meta {
                    color: var(--gray-400);
                }

                .twf-dot-separator {
                    width: 3px;
                    height: 3px;
                    border-radius: 9999px;
                    background: var(--gray-400);
                }

                .twf-summary-badges {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 0.5rem;
                    padding-top: 0.25rem;
                }

                /* Grid informasi */
                .twf-info-grid {
                    display: grid;
                    grid-template-columns: 1fr;
                    gap: 1rem 2rem;
                }

                @media (min-width: 640px) {
                    .twf-info-grid {
                        grid-template-columns: repeat(2, minmax(0, 1fr));
                    }
                }

                @media (min-width: 1024px) {
                    .twf-info-grid {
                        grid-template-columns: repeat(3, minmax(0, 1fr));
                    }
                }

                .twf-info-item {
                    padding-bottom: 0.75rem;
                    border-bottom: 1px solid var(--gray-100);
                }

                .dark .twf-info-item {
                    border-bottom-color: rgba(255, 255, 255, 0.06);
                }

                .twf-info-label,
                .twf-ref-label {
                    font-size: 0.7rem;
                    font-weight: 600;
                    letter-spacing: 0.06em;
                    text-transform: uppercase;
                    color: var(--gray-500);
                }

                .twf-info-value,
                .twf-ref-value {
                    margin-top: 0.3rem;
                    font-size: 0.875rem;
                    font-weight: 600;
                    color: var(--gray-950);
                    word-break: break-word;
                }

                .dark .twf-info-value,
                .dark .twf-ref-value {
                    color: var(--gray-100);
                }

                .twf-info-hint,
                .twf-ref-note {
                    margin-top: 0.2rem;
                    font-size: 0.75rem;
                    color: var(--gray-400);
                }

                /* Timeline workflow */
                .twf-timeline {
                    margin: 0;
                    padding: 0;
                    list-style: none;
                }

                .twf-step {
                    display: flex;
                    gap: 1rem;
                }

                .twf-step-rail {
                    display: flex;
                    flex: none;
                    flex-direction: column;
                    align-items: center;
                    width: 2rem;
                }

                .twf-bullet {
                    display: inline-flex;
                    flex: none;
                    align-items: center;
                    justify-content: center;
                    width: 2rem;
                    height: 2rem;
                    border-radius: 9999px;
                    color: #fff;
                    box-shadow: 0 0 0 4px var(--gray-100);
                }

                .dark .twf-bullet {
                    box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.06);
                }

                .twf-bullet--done {
                    background: var(--success-500);
                }

                .twf-bullet--in_progress {
                    background: var(--info-500);
                }

                .twf-bullet--returned,
                .twf-bullet--skipped {
                    background: var(--warning-500);
                }

                .twf-bullet--rejected,
                .twf-bullet--cancelled {
                    background: var(--danger-500);
                }

                .twf-bullet--pending,
                .twf-bullet--unavailable {
                    background: var(--gray-200);
                    color: var(--gray-500);
                }

                .dark .twf-bullet--pending,
                .dark .twf-bullet--unavailable {
                    background: rgba(255, 255, 255, 0.1);
                    color: var(--gray-400);
                }

                .twf-bullet-icon {
                    width: 1rem;
                    height: 1rem;
                }

                .twf-step-line {
                    width: 2px;
                    flex: 1 1 auto;
                    margin-top: 0.35rem;
                    border-radius: 9999px;
                    background: var(--gray-200);
                }

                .dark .twf-step-line {
                    background: rgba(255, 255, 255, 0.1);
                }

                .twf-step-body {
                    flex: 1 1 auto;
                    min-width: 0;
                    padding-bottom: 1.5rem;
                }

                .twf-step:last-child .twf-step-body {
                    padding-bottom: 0;
                }

                .twf-step-head {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    gap: 0.5rem 0.6rem;
                    padding-top: 0.25rem;
                }

                .twf-step-title {
                    font-size: 0.9rem;
                    font-weight: 600;
                    color: var(--gray-950);
                }

                .dark .twf-step-title {
                    color: #fff;
                }

                .twf-step-index {
                    font-size: 0.68rem;
                    font-weight: 600;
                    letter-spacing: 0.05em;
                    text-transform: uppercase;
                    color: var(--gray-400);
                }

                .twf-step-desc {
                    margin: 0.3rem 0 0;
                    font-size: 0.85rem;
                    line-height: 1.45;
                    color: var(--gray-500);
                }

                .dark .twf-step-desc {
                    color: var(--gray-400);
                }

                /* Riwayat aktivitas */
                .twf-history {
                    margin: 0;
                    padding: 0;
                    list-style: none;
                }

                .twf-history-item {
                    display: flex;
                    gap: 0.9rem;
                }

                .twf-history-rail {
                    display: flex;
                    flex: none;
                    flex-direction: column;
                    align-items: center;
                    width: 0.75rem;
                    padding-top: 0.35rem;
                }

                .twf-history-dot {
                    width: 0.65rem;
                    height: 0.65rem;
                    flex: none;
                    border-radius: 9999px;
                    box-shadow: 0 0 0 4px var(--gray-100);
                }

                .dark .twf-history-dot {
                    box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.06);
                }

                .twf-dot--success {
                    background: var(--success-500);
                }

                .twf-dot--info {
                    background: var(--info-500);
                }

                .twf-dot--warning {
                    background: var(--warning-500);
                }

                .twf-dot--danger {
                    background: var(--danger-500);
                }

                .twf-dot--gray {
                    background: var(--gray-400);
                }

                .twf-history-line {
                    width: 2px;
                    flex: 1 1 auto;
                    margin-top: 0.3rem;
                    border-radius: 9999px;
                    background: var(--gray-200);
                }

                .dark .twf-history-line {
                    background: rgba(255, 255, 255, 0.1);
                }

                .twf-history-body {
                    flex: 1 1 auto;
                    min-width: 0;
                    padding-bottom: 1.35rem;
                }

                .twf-history-item:last-child .twf-history-body {
                    padding-bottom: 0;
                }

                .twf-history-head {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    justify-content: space-between;
                    gap: 0.35rem 0.75rem;
                }

                .twf-history-title-wrap {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    gap: 0.5rem;
                }

                .twf-history-title {
                    font-size: 0.875rem;
                    font-weight: 600;
                    color: var(--gray-950);
                }

                .dark .twf-history-title {
                    color: #fff;
                }

                .twf-history-time {
                    font-size: 0.72rem;
                    color: var(--gray-400);
                    white-space: nowrap;
                }

                .twf-history-desc {
                    margin: 0.3rem 0 0;
                    font-size: 0.83rem;
                    line-height: 1.45;
                    color: var(--gray-500);
                }

                .dark .twf-history-desc {
                    color: var(--gray-400);
                }

                .twf-history-actor {
                    display: inline-flex;
                    align-items: center;
                    gap: 0.35rem;
                    margin-top: 0.35rem;
                    font-size: 0.72rem;
                    color: var(--gray-400);
                }

                .twf-icon {
                    width: 0.9rem;
                    height: 0.9rem;
                }

                /* Referensi proses */
                .twf-ref-grid {
                    display: grid;
                    grid-template-columns: 1fr;
                    gap: 1rem;
                }

                @media (min-width: 640px) {
                    .twf-ref-grid {
                        grid-template-columns: repeat(2, minmax(0, 1fr));
                    }
                }

                /* Akun posting jurnal */
                .twf-posting-list {
                    display: flex;
                    flex-direction: column;
                }

                .twf-posting-head {
                    display: none;
                }

                .twf-posting-row {
                    display: grid;
                    grid-template-columns: 1fr;
                    gap: 0.4rem;
                    padding: 0.85rem 0;
                    border-bottom: 1px solid var(--gray-100);
                }

                .dark .twf-posting-row {
                    border-bottom-color: rgba(255, 255, 255, 0.06);
                }

                .twf-posting-row:last-child {
                    border-bottom: 0;
                }

                @media (min-width: 768px) {
                    .twf-posting-head {
                        display: grid;
                        grid-template-columns: 5.5rem 1.2fr 1.4fr 9rem;
                        gap: 1rem;
                        padding-bottom: 0.5rem;
                        border-bottom: 1px solid var(--gray-100);
                        font-size: 0.68rem;
                        font-weight: 600;
                        letter-spacing: 0.06em;
                        text-transform: uppercase;
                        color: var(--gray-500);
                    }

                    .dark .twf-posting-head {
                        border-bottom-color: rgba(255, 255, 255, 0.06);
                    }

                    .twf-posting-row {
                        grid-template-columns: 5.5rem 1.2fr 1.4fr 9rem;
                        align-items: center;
                        gap: 1rem;
                    }
                }

                .twf-posting-source {
                    font-size: 0.85rem;
                    font-weight: 600;
                    color: var(--gray-950);
                }

                .dark .twf-posting-source {
                    color: var(--gray-100);
                }

                .twf-posting-code {
                    display: inline-block;
                    margin-right: 0.4rem;
                    padding: 0.05rem 0.4rem;
                    border-radius: 0.35rem;
                    background: var(--gray-100);
                    font-size: 0.75rem;
                    font-weight: 600;
                    color: var(--gray-700);
                }

                .dark .twf-posting-code {
                    background: rgba(255, 255, 255, 0.1);
                    color: var(--gray-200);
                }

                .twf-posting-account {
                    font-size: 0.85rem;
                    color: var(--gray-600);
                }

                .dark .twf-posting-account {
                    color: var(--gray-400);
                }

                .twf-posting-missing {
                    font-size: 0.8rem;
                    font-weight: 600;
                    color: var(--danger-600);
                }

                .dark .twf-posting-missing {
                    color: var(--danger-400);
                }

                .twf-posting-amount {
                    font-size: 0.85rem;
                    font-weight: 600;
                    color: var(--gray-950);
                }

                .dark .twf-posting-amount {
                    color: var(--gray-100);
                }

                @media (min-width: 768px) {
                    .twf-posting-amount {
                        text-align: right;
                    }
                }

                .twf-posting-alert {
                    margin-bottom: 1rem;
                }

                /* Alert & empty state */
                .twf-alert {
                    padding: 1rem 1.25rem;
                    border: 1px solid var(--warning-200);
                    border-radius: 0.75rem;
                    background: var(--warning-50);
                    color: var(--warning-800);
                    font-size: 0.85rem;
                }

                .dark .twf-alert {
                    border-color: rgba(245, 158, 11, 0.3);
                    background: rgba(245, 158, 11, 0.08);
                    color: #fcd34d;
                }

                .twf-alert-title {
                    font-weight: 600;
                }

                .twf-alert-list {
                    margin: 0.5rem 0 0;
                    padding-left: 1.1rem;
                    list-style: disc;
                }

                .twf-empty {
                    font-size: 0.85rem;
                    color: var(--gray-500);
                }
            </style>

            @if ($receipt->status === 'draft' && $submissionErrors !== [])
                <div class="twf-alert">
                    <div class="twf-alert-title">Transaksi belum lengkap untuk diajukan:</div>
                    <ul class="twf-alert-list">
                        @foreach ($submissionErrors as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- A. Informasi transaksi --}}
            <x-filament::section heading="Informasi Transaksi" description="Data utama penerimaan.">
                <div class="twf-summary">
                    <div>
                        <div class="twf-summary-label">Nominal Penerimaan</div>
                        <div class="twf-summary-amount">
                            Rp {{ number_format((float) $receipt->gross_amount, 0, ',', '.') }}
                        </div>
                        <div class="twf-summary-meta">
                            <span>{{ $receipt->receipt_number ?? '-' }}</span>
                            <span class="twf-dot-separator"></span>
                            <span>{{ $receipt->transaction_date?->format('d M Y') ?? '-' }}</span>
                            @if ($receipt->branch)
                                <span class="twf-dot-separator"></span>
                                <span>{{ $receipt->branch->branch_name }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="twf-summary-badges">
                        <x-filament::badge :color="$statusColor">
                            {{ $statusOptions[$receipt->status] ?? $receipt->status }}
                        </x-filament::badge>
                        <x-filament::badge color="gray">
                            {{ $methodOptions[$receipt->payment_method] ?? $receipt->payment_method ?? '-' }}
                        </x-filament::badge>
                    </div>
                </div>

                <div class="twf-info-grid">
                    @foreach ($infoItems as $item)
                        <div class="twf-info-item">
                            <div class="twf-info-label">{{ $item['label'] }}</div>
                            <div class="twf-info-value">{{ $item['value'] }}</div>
                            @if (! empty($item['hint']))
                                <div class="twf-info-hint">{{ $item['hint'] }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-filament::section>

            {{-- A2. Akun untuk posting jurnal --}}
            <x-filament::section
                heading="Akun untuk Posting Jurnal"
                description="Pemetaan akun COA yang akan dipakai saat jurnal penerimaan diposting."
            >
                @if (! $postingAccounts['is_complete'])
                    <div class="twf-alert twf-posting-alert">
                        <div class="twf-alert-title">Pemetaan akun belum lengkap:</div>
                        <ul class="twf-alert-list">
                            @foreach ($postingAccounts['missing'] as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="twf-posting-list">
                    <div class="twf-posting-head">
                        <span>Posisi</span>
                        <span>Sumber</span>
                        <span>Akun COA</span>
                        <span>Nominal</span>
                    </div>

                    @foreach (array_merge([$postingAccounts['cash_bank']], $postingAccounts['fund_sources']) as $entry)
                        <div class="twf-posting-row">
                            <div>
                                <x-filament::badge :color="$entry['role'] === 'Debit' ? 'success' : 'info'">
                                    {{ $entry['role'] }}
                                </x-filament::badge>
                            </div>

                            <div>
                                <div class="twf-posting-source">{{ $entry['source'] }}</div>
                                <div class="twf-info-hint">{{ $entry['source_name'] }}</div>
                            </div>

                            <div>
                                @if ($entry['code'])
                                    <span class="twf-posting-code">{{ $entry['code'] }}</span>
                                    <span class="twf-posting-account">{{ $entry['name'] }}</span>
                                @else
                                    <span class="twf-posting-missing">Belum dipetakan</span>
                                @endif
                            </div>

                            <div class="twf-posting-amount">
                                Rp {{ number_format((float) $entry['amount'], 0, ',', '.') }}
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="twf-ref-note">
                    Jurnal penerimaan: debit akun kas/bank, kredit akun sumber dana. Posting otomatis belum aktif sampai modul jurnal tersedia.
                </div>
            </x-filament::section>

            {{-- B. Timeline workflow --}}
            <x-filament::section heading="Timeline Workflow" description="Status aktual berdasarkan data transaksi.">
                <ol class="twf-timeline">
                    @foreach ($timeline as $stage)
                        <li class="twf-step">
                            <div class="twf-step-rail">
                                <span class="twf-bullet twf-bullet--{{ $stage['state'] }}">
                                    @if ($stage['state'] === 'done')
                                        <x-filament::icon icon="heroicon-m-check" class="twf-bullet-icon" />
                                    @elseif ($stage['state'] === 'in_progress')
                                        <x-filament::icon icon="heroicon-m-clock" class="twf-bullet-icon" />
                                    @elseif ($stage['state'] === 'returned')
                                        <x-filament::icon icon="heroicon-m-arrow-uturn-left" class="twf-bullet-icon" />
                                    @elseif ($stage['state'] === 'skipped')
                                        <x-filament::icon icon="heroicon-m-forward" class="twf-bullet-icon" />
                                    @elseif (in_array($stage['state'], ['rejected', 'cancelled'], true))
                                        <x-filament::icon icon="heroicon-m-x-mark" class="twf-bullet-icon" />
                                    @else
                                        <x-filament::icon icon="heroicon-m-minus" class="twf-bullet-icon" />
                                    @endif
                                </span>
                                @if (! $loop->last)
                                    <span class="twf-step-line"></span>
                                @endif
                            </div>

                            <div class="twf-step-body">
                                <div class="twf-step-head">
                                    <span class="twf-step-title">{{ $stage['label'] }}</span>
                                    <span class="twf-step-index">Tahap {{ $loop->iteration }}</span>
                                    <x-filament::badge :color="$stage['color']">{{ $stage['state_label'] }}</x-filament::badge>
                                </div>
                                <p class="twf-step-desc">{{ $stage['description'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-filament::section>

            {{-- Referensi proses --}}
            @if ($latestReconciliation || $latestVerification || $latestApproval)
                <x-filament::section heading="Referensi Proses" description="Data rekonsiliasi, verifikasi, dan persetujuan terakhir.">
                    <div class="twf-ref-grid">
                        <div>
                            <div class="twf-ref-label">Rekonsiliasi Terakhir</div>
                            @if ($latestReconciliation)
                                <div class="twf-ref-value">
                                    {{ $latestReconciliation->reconciliation_number }}
                                    &middot; {{ $latestReconciliation->reconciliation_date?->format('d M Y') ?? '-' }}
                                </div>
                            @else
                                <div class="twf-ref-note">Belum ada rekonsiliasi.</div>
                            @endif
                        </div>
                        <div>
                            <div class="twf-ref-label">Verifikasi Terakhir</div>
                            @if ($latestVerification)
                                <div class="twf-ref-value">
                                    {{ $latestVerification->verification_number }}
                                    &middot; {{ $latestVerification->status_label }}
                                </div>
                                @if ($latestVerification->verification_note)
                                    <div class="twf-ref-note">{{ $latestVerification->verification_note }}</div>
                                @endif
                            @else
                                <div class="twf-ref-note">Belum ada verifikasi.</div>
                            @endif
                        </div>
                        <div>
                            <div class="twf-ref-label">Persetujuan Terakhir</div>
                            @if ($latestApproval)
                                <div class="twf-ref-value">
                                    {{ $latestApproval->approval_number }}
                                    &middot; {{ $latestApproval->status_label }}
                                </div>
                                @if ($latestApproval->approval_note)
                                    <div class="twf-ref-note">{{ $latestApproval->approval_note }}</div>
                                @endif
                            @else
                                <div class="twf-ref-note">Belum ada proses persetujuan.</div>
                            @endif
                        </div>
                    </div>
                </x-filament::section>
            @endif

            {{-- C. Riwayat aktivitas --}}
            <x-filament::section heading="Riwayat Aktivitas" description="Gabungan log workflow, rekonsiliasi, verifikasi, dan persetujuan.">
                @if ($history === [])
                    <div class="twf-empty">Belum ada riwayat aktivitas.</div>
                @else
                    <ol class="twf-history">
                        @foreach ($history as $entry)
                            @php
                                $sourceLabel = match ($entry['source']) {
                                    'reconciliation' => 'Rekonsiliasi',
                                    'verification' => 'Verifikasi',
                                    'approval' => 'Persetujuan',
                                    default => 'Workflow',
                                };
                            @endphp

                            <li class="twf-history-item">
                                <div class="twf-history-rail">
                                    <span class="twf-history-dot twf-dot--{{ $entry['color'] }}"></span>
                                    @if (! $loop->last)
                                        <span class="twf-history-line"></span>
                                    @endif
                                </div>

                                <div class="twf-history-body">
                                    <div class="twf-history-head">
                                        <div class="twf-history-title-wrap">
                                            <span class="twf-history-title">{{ $entry['title'] }}</span>
                                            <x-filament::badge :color="$entry['color']">{{ $sourceLabel }}</x-filament::badge>
                                        </div>
                                        <time class="twf-history-time">{{ $entry['at']?->format('d M Y H:i') }}</time>
                                    </div>

                                    @if ($entry['description'])
                                        <p class="twf-history-desc">{{ $entry['description'] }}</p>
                                    @endif

                                    <div class="twf-history-actor">
                                        <x-filament::icon icon="heroicon-m-user-circle" class="twf-icon" />
                                        <span>{{ $entry['actor'] }}</span>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>
