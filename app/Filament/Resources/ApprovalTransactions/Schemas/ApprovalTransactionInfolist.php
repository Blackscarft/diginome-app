<?php

namespace App\Filament\Resources\ApprovalTransactions\Schemas;

use App\Models\ApprovalTransaction;
use App\Models\Receipt;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ApprovalTransactionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Persetujuan')
                    ->description('Detail proses persetujuan transaksi.')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('approval_number')
                            ->label('Nomor Persetujuan')
                            ->badge()
                            ->copyable()
                            ->color('info'),

                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => ApprovalTransaction::statusOptions()[$state] ?? '-')
                            ->color(fn (?string $state): string => match ($state) {
                                ApprovalTransaction::STATUS_APPROVED => 'success',
                                ApprovalTransaction::STATUS_REJECTED => 'danger',
                                ApprovalTransaction::STATUS_CANCELLED => 'warning',
                                default => 'gray',
                            }),

                        TextEntry::make('approval_method')
                            ->label('Metode')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => ApprovalTransaction::methodOptions()[$state] ?? '-'),

                        TextEntry::make('created_at')
                            ->label('Diajukan Pada')
                            ->dateTime('d M Y H:i'),

                        TextEntry::make('expected_amount')
                            ->label('Nominal Transaksi')
                            ->numeric(decimalPlaces: 2)
                            ->prefix('Rp '),

                        TextEntry::make('approved_amount')
                            ->label('Nominal Disetujui')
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

                        TextEntry::make('approvedBy.name')
                            ->label('Diputuskan Oleh')
                            ->placeholder('-'),

                        TextEntry::make('approved_at')
                            ->label('Waktu Keputusan')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),

                        TextEntry::make('approval_note')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->placeholder('-'),
                    ]),

                Section::make('Transaksi')
                    ->description('Transaksi yang sedang diajukan untuk persetujuan.')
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
                                Receipt::class => 'Penerimaan',
                                default => class_basename($state ?? '-'),
                            })
                            ->badge(),

                        TextEntry::make('transaction_amount')
                            ->label('Nominal')
                            ->state(fn (ApprovalTransaction $record): float => $record->transactionAmount())
                            ->numeric(decimalPlaces: 2)
                            ->prefix('Rp '),
                    ]),
            ]);
    }
}
