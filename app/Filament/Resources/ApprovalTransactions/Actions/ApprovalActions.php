<?php

namespace App\Filament\Resources\ApprovalTransactions\Actions;

use App\Models\ApprovalTransaction;
use App\Models\RejectionReason;
use App\Services\Shared\TransactionApprovalService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class ApprovalActions
{
    /**
     * @return array<int, Action>
     */
    public static function make(): array
    {
        return [
            self::approve(),
            self::reject(),
            self::cancel(),
        ];
    }

    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Setujui')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (ApprovalTransaction $record): bool => $record->canBeProcessed() && self::canDecide($record))
            ->modalHeading('Setujui Transaksi')
            ->modalDescription('Masukkan nominal yang disetujui. Setelah disetujui, transaksi siap masuk tahap posting jurnal.')
            ->modalSubmitActionLabel('Setujui')
            ->schema([
                TextInput::make('approved_amount')
                    ->label('Nominal Disetujui')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(fn (ApprovalTransaction $record): float => (float) ($record->expected_amount ?? $record->transactionAmount()))
                    ->required(),

                Textarea::make('approval_note')
                    ->label('Catatan Persetujuan')
                    ->rows(3)
                    ->default(fn (ApprovalTransaction $record): ?string => $record->approval_note),
            ])
            ->action(function (ApprovalTransaction $record, array $data): void {
                self::run(function () use ($record, $data): void {
                    app(TransactionApprovalService::class)->approve(
                        $record,
                        (float) $data['approved_amount'],
                        $data['approval_note'] ?? null,
                        (int) auth()->id(),
                    );
                }, 'Transaksi disetujui', 'Transaksi siap masuk tahap posting jurnal.');
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Tolak')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (ApprovalTransaction $record): bool => $record->canBeProcessed() && self::canDecide($record))
            ->modalHeading('Tolak Transaksi')
            ->modalDescription('Penolakan wajib memiliki alasan. Transaksi akan dikembalikan ke draft untuk diperbaiki.')
            ->modalSubmitActionLabel('Tolak Transaksi')
            ->schema([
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
                    ->required(),

                Textarea::make('approval_note')
                    ->label('Catatan Tambahan')
                    ->rows(3),
            ])
            ->action(function (ApprovalTransaction $record, array $data): void {
                self::run(function () use ($record, $data): void {
                    app(TransactionApprovalService::class)->reject(
                        $record,
                        self::composeRejectionNote($data['rejection_reason_id'] ?? null, $data['approval_note'] ?? null),
                        (int) auth()->id(),
                    );
                }, 'Persetujuan ditolak', 'Transaksi dikembalikan ke draft untuk diperbaiki.', 'warning');
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('Batalkan')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('gray')
            ->visible(fn (ApprovalTransaction $record): bool => $record->canBeProcessed() && self::canDecide($record))
            ->requiresConfirmation()
            ->modalHeading('Batalkan Persetujuan')
            ->modalDescription('Sesi persetujuan akan dibatalkan dan transaksi kembali ke status terverifikasi.')
            ->modalSubmitActionLabel('Batalkan Persetujuan')
            ->schema([
                Textarea::make('approval_note')
                    ->label('Alasan Pembatalan')
                    ->rows(3)
                    ->required(),
            ])
            ->action(function (ApprovalTransaction $record, array $data): void {
                self::run(function () use ($record, $data): void {
                    app(TransactionApprovalService::class)->cancel(
                        $record,
                        $data['approval_note'] ?? null,
                        (int) auth()->id(),
                    );
                }, 'Persetujuan dibatalkan', 'Transaksi kembali ke status terverifikasi.', 'warning');
            });
    }

    protected static function canDecide(ApprovalTransaction $record): bool
    {
        $transaction = $record->transactionable;
        
        /** @var (\Illuminate\Contracts\Auth\Authenticatable&\Illuminate\Contracts\Auth\Access\Authorizable)|null $user */
        $user = auth()->user();

        return $transaction !== null && (bool) $user?->can('approve', $transaction);
    }

    protected static function composeRejectionNote(mixed $reasonId, ?string $note): string
    {
        $reason = filled($reasonId)
            ? RejectionReason::query()->find($reasonId)
            : null;

        return trim(implode(' — ', array_filter([
            $reason ? '[' . $reason->code . '] ' . $reason->description : null,
            filled($note) ? trim((string) $note) : null,
        ])));
    }

    protected static function run(callable $callback, string $title, string $body, string $type = 'success'): void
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

        $notification = Notification::make()
            ->title($title)
            ->body($body);

        match ($type) {
            'warning' => $notification->warning(),
            'danger' => $notification->danger(),
            default => $notification->success(),
        };

        $notification->send();
    }
}
