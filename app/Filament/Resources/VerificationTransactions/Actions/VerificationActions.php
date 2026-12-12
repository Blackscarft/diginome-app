<?php

namespace App\Filament\Resources\VerificationTransactions\Actions;

use App\Models\VerificationTransaction;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

class VerificationActions
{
    /**
     * @return array<int, Action>
     */
    public static function make(): array
    {
        return [
            self::accept(),
            self::revise(),
            self::cancel(),
        ];
    }

    public static function accept(): Action
    {
        return Action::make('accept')
            ->label('Terima')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (VerificationTransaction $record): bool => $record->canBeProcessed())
            ->modalHeading('Terima Verifikasi')
            ->modalDescription('Masukkan nominal hasil verifikasi. Setelah diterima, transaksi siap diajukan ke tahap approval.')
            ->modalSubmitActionLabel('Terima Verifikasi')
            ->schema([
                TextInput::make('verified_amount')
                    ->label('Nominal Terverifikasi')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(fn (VerificationTransaction $record): float => (float) ($record->expected_amount ?? $record->transactionAmount()))
                    ->required(),

                Textarea::make('verification_note')
                    ->label('Catatan Verifikasi')
                    ->rows(3)
                    ->default(fn (VerificationTransaction $record): ?string => $record->verification_note),
            ])
            ->action(function (VerificationTransaction $record, array $data): void {
                $record->accept(
                    (float) $data['verified_amount'],
                    $data['verification_note'] ?? null,
                );

                Notification::make()
                    ->title('Verifikasi diterima')
                    ->body('Transaksi siap diajukan ke tahap approval.')
                    ->success()
                    ->send();
            });
    }

    public static function revise(): Action
    {
        return Action::make('revise')
            ->label('Revisi')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->visible(fn (VerificationTransaction $record): bool => $record->canBeProcessed())
            ->modalHeading('Revisi Verifikasi')
            ->modalDescription('Berikan catatan revisi agar transaksi dapat diperbaiki dan diajukan kembali.')
            ->modalSubmitActionLabel('Kirim Revisi')
            ->schema([
                Textarea::make('verification_note')
                    ->label('Catatan Revisi')
                    ->rows(3)
                    ->required()
                    ->default(fn (VerificationTransaction $record): ?string => $record->verification_note),
            ])
            ->action(function (VerificationTransaction $record, array $data): void {
                $record->revise($data['verification_note']);

                Notification::make()
                    ->title('Verifikasi dikembalikan untuk revisi')
                    ->warning()
                    ->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('Batalkan')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (VerificationTransaction $record): bool => $record->canBeProcessed())
            ->requiresConfirmation()
            ->modalHeading('Batalkan Verifikasi')
            ->modalDescription('Verifikasi yang dibatalkan tidak dapat diproses kembali.')
            ->modalSubmitActionLabel('Batalkan Verifikasi')
            ->schema([
                Textarea::make('verification_note')
                    ->label('Alasan Pembatalan')
                    ->rows(3)
                    ->required(),
            ])
            ->action(function (VerificationTransaction $record, array $data): void {
                $record->cancel($data['verification_note']);

                Notification::make()
                    ->title('Verifikasi dibatalkan')
                    ->danger()
                    ->send();
            });
    }
}
