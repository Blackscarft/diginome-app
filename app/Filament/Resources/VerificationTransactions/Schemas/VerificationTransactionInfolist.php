<?php

namespace App\Filament\Resources\VerificationTransactions\Schemas;

use App\Models\VerificationTransaction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VerificationTransactionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Verifikasi')
                    ->description('Detail proses verifikasi transaksi.')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('verification_number')
                            ->label('Nomor Verifikasi')
                            ->badge()
                            ->copyable()
                            ->color('info'),

                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => VerificationTransaction::statusOptions()[$state] ?? '-')
                            ->color(fn (?string $state): string => match ($state) {
                                VerificationTransaction::STATUS_ACCEPTED => 'success',
                                VerificationTransaction::STATUS_REVISION => 'warning',
                                VerificationTransaction::STATUS_CANCELLED => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('verification_method')
                            ->label('Metode')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => VerificationTransaction::methodOptions()[$state] ?? '-'),

                        TextEntry::make('created_at')
                            ->label('Diajukan Pada')
                            ->dateTime('d M Y H:i'),

                        TextEntry::make('expected_amount')
                            ->label('Nominal Transaksi')
                            ->numeric(decimalPlaces: 2)
                            ->prefix('Rp '),

                        TextEntry::make('verified_amount')
                            ->label('Nominal Terverifikasi')
                            ->numeric(decimalPlaces: 2)
                            ->prefix('Rp ')
                            ->placeholder('-'),

                        TextEntry::make('difference_amount')
                            ->label('Selisih')
                            ->numeric(decimalPlaces: 2)
                            ->prefix('Rp ')
                            ->placeholder('-')
                            ->color(fn ($state): string => match (true) {
                                $state === null => 'gray',
                                (float) $state === 0.0 => 'success',
                                default => 'danger',
                            }),

                        TextEntry::make('verifiedBy.name')
                            ->label('Diverifikasi Oleh')
                            ->placeholder('-'),

                        TextEntry::make('verified_at')
                            ->label('Waktu Verifikasi')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),

                        TextEntry::make('verification_note')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->placeholder('-'),
                    ]),

                Section::make('Transaksi')
                    ->description('Transaksi yang sedang diverifikasi.')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('transaction_label')
                            ->label('Transaksi')
                            ->badge()
                            ->color('primary'),

                        TextEntry::make('transactionable_type')
                            ->label('Jenis Transaksi')
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                \App\Models\Receipt::class => 'Penerimaan',
                                \App\Models\AccountTransaction::class => 'Mutasi / Pengeluaran',
                                default => class_basename($state ?? '-'),
                            })
                            ->badge(),

                        TextEntry::make('transaction_amount')
                            ->label('Nominal')
                            ->state(fn (VerificationTransaction $record): float => $record->transactionAmount())
                            ->numeric(decimalPlaces: 2)
                            ->prefix('Rp '),
                    ]),
            ]);
    }
}
