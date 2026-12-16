<?php

namespace App\Filament\Pages;

use App\Models\Receipt;
use App\Models\RejectionReason;
use App\Models\VerificationTransaction;
use App\Services\Workflows\ReceiptWorkflowService;
use App\Workflows\TransactionTypeResolver;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Pusat pengerjaan workflow transaksi.
 *
 * Satu halaman untuk semua jenis transaksi; tipe di-resolve lewat whitelist
 * TransactionTypeResolver. Versi ini hanya mendukung Receipt.
 */
class TransactionWorkflow extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static ?string $navigationLabel = 'Workflow Transaksi';

    protected static ?string $title = 'Workflow Transaksi';

    protected static ?string $slug = 'transaction-workflow';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.transaction-workflow';

    public string $type = 'receipt';

    public ?int $recordId = null;

    public ?Receipt $receipt = null;

    public function mount(Request $request, ?string $type = null, ?string $record = null): void
    {
        $type ??= $request->query('type');
        $record ??= $request->query('record');

        if (blank($type) || blank($record)) {
            abort(404);
        }

        try {
            $model = app(TransactionTypeResolver::class)->find($type, $record);
        } catch (InvalidArgumentException|ModelNotFoundException) {
            abort(404);
        }

        if (! $model instanceof Receipt) {
            abort(404);
        }

        abort_unless(auth()->user()?->can('view', $model), 403);

        $this->type = $type;
        $this->recordId = (int) $model->getKey();
        $this->receipt = $model->load([
            'branch',
            'accountable',
            'details.fundSource.fund',
        ]);
    }

    public function getTitle(): string
    {
        return 'Workflow Penerimaan - ' . ($this->receipt?->receipt_number ?? '-');
    }

    protected function getHeaderActions(): array
    {
        $receipt = $this->receipt;

        if (! $receipt) {
            return [];
        }

        $userId = auth()->id();
        $service = app(ReceiptWorkflowService::class);
        $errors = $service->submissionErrors($receipt);
        $activeVerification = $service->activeVerification($receipt);
        $canVerify = (bool) auth()->user()?->can('verify', $receipt);
        $canApprove = (bool) auth()->user()?->can('approve', $receipt);

        return [
            Action::make('submit')
                ->label('Ajukan')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Ajukan transaksi')
                ->modalDescription($errors === []
                    ? 'Transaksi akan diajukan ke tahap berikutnya sesuai metode pembayaran.'
                    : implode(' ', $errors))
                ->modalSubmitActionLabel('Ajukan')
                ->visible(fn (): bool => $receipt->status === Receipt::STATUS_DRAFT
                    && (bool) auth()->user()?->can('submit', $receipt))
                ->disabled(fn (): bool => $errors !== [])
                ->action(function () use ($service, $receipt, $userId): void {
                    if (! $userId) {
                        return;
                    }

                    $this->runTransition(
                        fn () => $service->submit($receipt, $userId),
                        'Transaksi diajukan',
                    );
                }),

            Action::make('startVerification')
                ->label('Buka Verifikasi')
                ->icon('heroicon-o-shield-check')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Mulai verifikasi')
                ->modalDescription('Sesi verifikasi akan dibuka. Jika belum ada, transaksi dipindahkan ke tahap verifikasi.')
                ->modalSubmitActionLabel('Mulai')
                ->visible(fn (): bool => $canVerify
                    && in_array($receipt->status, [Receipt::STATUS_MATCHED, Receipt::STATUS_PENDING_VERIFICATION], true)
                    && $service->activeVerification($receipt) === null)
                ->action(function () use ($service, $receipt, $userId): void {
                    if (! $userId) {
                        return;
                    }

                    $this->runTransition(
                        fn () => $service->startVerification($receipt, $userId),
                        'Verifikasi dibuka',
                    );
                }),

            Action::make('verify')
                ->label('Verifikasi')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->modalHeading('Proses verifikasi')
                ->modalDescription('Isi hasil pemeriksaan. Pilih "Terima" untuk menyelesaikan verifikasi atau "Kembalikan" untuk revisi.')
                ->modalSubmitActionLabel('Simpan')
                ->visible(fn (): bool => $canVerify
                    && $receipt->status === Receipt::STATUS_PENDING_VERIFICATION
                    && $service->activeVerification($receipt) !== null)
                ->schema([
                    Select::make('decision')
                        ->label('Keputusan')
                        ->options([
                            'accept' => 'Terima',
                            'revise' => 'Kembalikan untuk revisi',
                        ])
                        ->default('accept')
                        ->required()
                        ->live(),

                    TextInput::make('verified_amount')
                        ->label('Nominal Terverifikasi')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(fn (): float => (float) ($service->activeVerification($receipt)?->expected_amount ?? $receipt->gross_amount))
                        ->visible(fn (Get $get): bool => $get('decision') !== 'revise'),

                    Textarea::make('note')
                        ->label('Catatan')
                        ->rows(3)
                        ->required(fn (Get $get): bool => $get('decision') === 'revise'),
                ])
                ->action(function (array $data) use ($service, $receipt, $userId): void {
                    if (! $userId) {
                        return;
                    }

                    $verification = $service->activeVerification($receipt);

                    if (! $verification) {
                        Notification::make()
                            ->title('Sesi verifikasi tidak ditemukan')
                            ->warning()
                            ->send();

                        return;
                    }

                    $this->runTransition(function () use ($service, $receipt, $verification, $data, $userId): void {
                        if (($data['decision'] ?? 'accept') === 'revise') {
                            $service->reviseVerification($receipt, $verification, (string) ($data['note'] ?? ''), $userId);

                            return;
                        }

                        $amount = isset($data['verified_amount'])
                            ? (float) $data['verified_amount']
                            : (float) $verification->expected_amount;

                        $service->acceptVerification($receipt, $verification, $amount, $data['note'] ?? null, $userId);
                    }, 'Verifikasi diproses');
                }),

            Action::make('submitApproval')
                ->label('Ajukan Persetujuan')
                ->icon('heroicon-o-check-badge')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Ajukan persetujuan')
                ->modalDescription('Transaksi akan dikirim ke tahap persetujuan.')
                ->modalSubmitActionLabel('Ajukan')
                ->visible(fn (): bool => $receipt->status === Receipt::STATUS_VERIFIED
                    && (bool) auth()->user()?->can('submit', $receipt))
                ->action(function () use ($service, $receipt, $userId): void {
                    if (! $userId) {
                        return;
                    }

                    $this->runTransition(
                        fn () => $service->submitApproval($receipt, $userId),
                        'Transaksi diajukan untuk persetujuan',
                    );
                }),

            Action::make('approval')
                ->label('Persetujuan')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->modalHeading('Proses persetujuan')
                ->modalDescription('Pilih setujui atau tolak. Penolakan wajib menyertakan alasan.')
                ->modalSubmitActionLabel('Simpan')
                ->visible(fn (): bool => $canApprove
                    && $receipt->status === Receipt::STATUS_PENDING_APPROVAL
                    && $service->activeApproval($receipt) !== null)
                ->schema([
                    Select::make('decision')
                        ->label('Keputusan')
                        ->options([
                            'approve' => 'Setujui',
                            'reject' => 'Tolak',
                        ])
                        ->default('approve')
                        ->required()
                        ->live(),

                    TextInput::make('approved_amount')
                        ->label('Nominal Disetujui')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(fn (): float => (float) ($service->activeApproval($receipt)?->expected_amount ?? $receipt->gross_amount))
                        ->visible(fn (Get $get): bool => $get('decision') !== 'reject')
                        ->required(fn (Get $get): bool => $get('decision') !== 'reject'),

                    Select::make('rejection_reason_id')
                        ->label('Alasan Penolakan')
                        ->options(fn (): array => RejectionReason::query()
                            ->where('is_active', true)
                            ->orderBy('code')
                            ->get()
                            ->mapWithKeys(fn (RejectionReason $reason): array => [
                                $reason->id => '[' . $reason->code . '] ' . $reason->description,
                            ])
                            ->all())
                        ->searchable()
                        ->visible(fn (Get $get): bool => $get('decision') === 'reject')
                        ->required(fn (Get $get): bool => $get('decision') === 'reject'),

                    Textarea::make('note')
                        ->label('Catatan')
                        ->rows(3),
                ])
                ->action(function (array $data) use ($service, $receipt, $userId): void {
                    if (! $userId) {
                        return;
                    }

                    $approval = $service->activeApproval($receipt);

                    if (! $approval) {
                        Notification::make()
                            ->title('Sesi persetujuan tidak ditemukan')
                            ->warning()
                            ->send();

                        return;
                    }

                    $note = $data['note'] ?? null;

                    if (($data['decision'] ?? 'approve') === 'reject') {
                        $this->runTransition(
                            fn () => $service->reject(
                                $receipt,
                                $approval,
                                $this->composeRejectionNote($data['rejection_reason_id'] ?? null, $note),
                                $userId,
                            ),
                            'Persetujuan ditolak',
                        );

                        return;
                    }

                    $amount = isset($data['approved_amount'])
                        ? (float) $data['approved_amount']
                        : (float) $approval->expected_amount;

                    $this->runTransition(
                        fn () => $service->approve($receipt, $approval, $amount, $note, $userId),
                        'Transaksi disetujui',
                    );
                }),

            Action::make('back')
                ->label('Kembali')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => $this->receipt
                    ? \App\Filament\Resources\Receipts\ReceiptsResource::getUrl('view', ['record' => $this->receipt->getKey()])
                    : url('/')),
        ];
    }

    protected function getViewData(): array
    {
        $receipt = $this->receipt;
        $service = app(ReceiptWorkflowService::class);

        if (! $receipt) {
            return [
                'receipt' => null,
                'timeline' => [],
                'history' => [],
                'submissionErrors' => [],
                'activeVerification' => null,
                'latestVerification' => null,
                'activeApproval' => null,
                'latestApproval' => null,
                'latestReconciliation' => null,
                'postingAccounts' => null,
                'creatorName' => null,
                'fundNames' => [],
                'donorNames' => [],
            ];
        }

        $creator = $receipt->workflowLogs()
            ->where('action', 'created')
            ->with('performedBy')
            ->first();

        return [
            'receipt' => $receipt,
            'timeline' => $service->timeline($receipt),
            'history' => $service->history($receipt),
            'submissionErrors' => $service->submissionErrors($receipt),
            'activeVerification' => $service->activeVerification($receipt),
            'latestVerification' => $service->latestVerification($receipt),
            'activeApproval' => $service->activeApproval($receipt),
            'latestApproval' => $service->latestApproval($receipt),
            'latestReconciliation' => $service->latestReconciliation($receipt),
            'postingAccounts' => $service->postingAccounts($receipt),
            'creatorName' => $creator?->performedBy?->name,
            'fundNames' => $receipt->fundNames(),
            'donorNames' => $receipt->donorNames(),
        ];
    }

    protected function composeRejectionNote(mixed $reasonId, ?string $note): string
    {
        $reason = filled($reasonId)
            ? RejectionReason::query()->find($reasonId)
            : null;

        return trim(implode(' — ', array_filter([
            $reason ? '[' . $reason->code . '] ' . $reason->description : null,
            filled($note) ? trim((string) $note) : null,
        ])));
    }

    /**
     * Bungkus transisi agar error validasi/otorisasi tampil sebagai notifikasi,
     * bukan error 500.
     */
    protected function runTransition(callable $callback, string $successTitle): void
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('Tidak dapat diproses')
                ->body(collect($exception->errors())->flatten()->implode(' '))
                ->danger()
                ->send();

            return;
        } catch (AuthorizationException $exception) {
            Notification::make()
                ->title('Tidak berwenang')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->receipt?->refresh();

        Notification::make()
            ->title($successTitle)
            ->success()
            ->send();
    }
}
