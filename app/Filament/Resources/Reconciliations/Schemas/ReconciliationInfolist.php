<?php

namespace App\Filament\Resources\Reconciliations\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReconciliationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Rekonsiliasi')
                    ->description('Data utama rekonsiliasi transaksi historis.')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('reconciliation_number')
                            ->label('Nomor Rekonsiliasi')
                            ->badge()
                            ->copyable()
                            ->color('info'),

                        TextEntry::make('reconciliation_date')
                            ->label('Tanggal Rekonsiliasi')
                            ->date('d M Y')
                            ->color('primary'),

                        TextEntry::make('period_start')
                            ->label('Periode Awal')
                            ->date('d M Y'),

                        TextEntry::make('period_end')
                            ->label('Periode Akhir')
                            ->date('d M Y'),

                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (?string $state) => str($state ?? '-')->replace('_', ' ')->title())
                            ->color(fn (?string $state): string => match ($state) {
                                'draft' => 'gray',
                                'in_progress' => 'warning',
                                'completed' => 'success',
                                'cancelled' => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('total_transactions')
                            ->label('Total Transaksi')
                            ->numeric(),

                        TextEntry::make('total_amount')
                            ->label('Total Nominal')
                            ->numeric(decimalPlaces: 2)
                            ->prefix('Rp '),

                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),

                Section::make('Rincian Pencocokan')
                    ->description('Daftar pasangan mutasi bank dengan transaksi.')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('matches')
                            ->hiddenLabel()
                            ->placeholder('Belum ada rincian pencocokan.')
                            ->columns(3)
                            ->schema([
                                TextEntry::make('accountTransaction.description')
                                    ->label('Mutasi Bank')
                                    ->placeholder('-'),

                                TextEntry::make('transaction_label')
                                    ->label('Transaksi')
                                    ->badge()
                                    ->color('info'),

                                TextEntry::make('matched_amount')
                                    ->label('Nominal Cocok')
                                    ->numeric(decimalPlaces: 2)
                                    ->prefix('Rp '),

                                TextEntry::make('matching_type')
                                    ->label('Tipe Pencocokan')
                                    ->badge(),

                                TextEntry::make('matching_method')
                                    ->label('Metode Pencocokan')
                                    ->badge(),

                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->formatStateUsing(fn (?string $state) => str($state ?? '-')->replace('_', ' ')->title())
                                    ->color(fn (?string $state): string => match ($state) {
                                        'pending' => 'warning',
                                        'confirmed' => 'success',
                                        'cancelled' => 'danger',
                                        default => 'gray',
                                    }),

                                TextEntry::make('matchedBy.name')
                                    ->label('Dicocokkan Oleh')
                                    ->placeholder('-'),

                                TextEntry::make('matched_at')
                                    ->label('Waktu Pencocokan')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('-'),

                                TextEntry::make('cancel_reason')
                                    ->label('Alasan Pembatalan')
                                    ->placeholder('-'),
                            ]),
                    ]),

                Section::make('Riwayat Log')
                    ->description('Jejak perubahan status rekonsiliasi.')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('logs')
                            ->hiddenLabel()
                            ->placeholder('Belum ada log.')
                            ->columns(3)
                            ->schema([
                                TextEntry::make('action')
                                    ->label('Aksi')
                                    ->badge(),

                                TextEntry::make('old_state')
                                    ->label('Status Lama')
                                    ->placeholder('-'),

                                TextEntry::make('new_state')
                                    ->label('Status Baru')
                                    ->placeholder('-'),

                                TextEntry::make('performedBy.name')
                                    ->label('Dilakukan Oleh')
                                    ->placeholder('-'),

                                TextEntry::make('performed_by_type')
                                    ->label('Tipe Pelaku')
                                    ->badge(),

                                TextEntry::make('performed_at')
                                    ->label('Waktu')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('-'),

                                TextEntry::make('notes')
                                    ->label('Catatan')
                                    ->placeholder('-')
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}
