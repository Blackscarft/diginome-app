<?php

namespace App\Filament\Resources\Reconciliations\Schemas;

use App\Filament\Resources\Reconciliations\Tables\ReconciliationMutationsTable;
use App\Filament\Resources\Reconciliations\Tables\ReconciliationTransactionsTable;
use App\Services\ReconciliationMatcher;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TableSelect;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ReconciliationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Rekonsiliasi')
                    ->description('Data utama rekonsiliasi transaksi.')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('reconciliation_number')
                            ->label('Nomor Rekonsiliasi')
                            ->default(fn () => 'REC-' . now()->format('Ymd-His'))
                            ->maxLength(255)
                            ->required()
                            ->unique(ignoreRecord: true),

                        DatePicker::make('period_start')
                            ->label('Periode Awal')
                            ->native(false)
                            ->default(now())
                            ->required(),

                        DatePicker::make('period_end')
                            ->label('Periode Akhir')
                            ->native(false)
                            ->default(now())
                            ->afterOrEqual('period_start')
                            ->required(),

                        DatePicker::make('reconciliation_date')
                            ->label('Tanggal Rekonsiliasi')
                            ->native(false)
                            ->default(now())
                            ->required(),

                        ToggleButtons::make('status')
                            ->label('Status')
                            ->options([
                                'draft' => 'Draft',
                                'completed' => 'Completed',
                            ])
                            ->icons([
                                'draft' => Heroicon::ArchiveBox,
                                'completed' => Heroicon::CheckBadge,
                            ])
                            ->colors([
                                'draft' => 'gray',
                                'completed' => 'success',
                            ])
                            ->inline()
                            ->default('draft')
                            ->required(),

                        Textarea::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull(),
                    ]),

                Section::make('Rincian Pencocokan')
                    ->description('Centang mutasi bank di tabel kiri dan transaksi di tabel kanan. Total kedua sisi harus seimbang sebelum disimpan.')
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Section::make('Mutasi Bank')
                                    ->description('Filter lalu centang satu atau beberapa mutasi bank.')
                                    ->columnSpan(1)
                                    ->schema([
                                        TableSelect::make(ReconciliationMatcher::MUTATIONS)
                                            ->label('Pilih Mutasi Bank')
                                            ->multiple()
                                            ->live()
                                            ->tableConfiguration(ReconciliationMutationsTable::class),
                                    ]),

                                Section::make('Transaksi')
                                    ->description('Filter jenis transaksi (penerimaan, pengeluaran, atau transfer) lalu centang transaksi yang cocok.')
                                    ->columnSpan(1)
                                    ->schema([
                                        TableSelect::make(ReconciliationMatcher::TRANSACTIONS)
                                            ->label('Pilih Transaksi')
                                            ->multiple()
                                            ->live()
                                            ->tableConfiguration(ReconciliationTransactionsTable::class),
                                    ]),
                            ]),

                        Section::make('Ringkasan Pencocokan')
                            ->description('Nominal per baris mengikuti nominal mutasi jika satu transaksi memiliki banyak mutasi, dan mengikuti nominal transaksi jika satu mutasi memiliki banyak transaksi.')
                            ->columns(3)
                            ->columnSpanFull()
                            ->schema([
                                Text::make(function (Get $get): string {
                                    $summary = app(ReconciliationMatcher::class)->summary(self::selectionData($get));

                                    return 'Total Mutasi: Rp ' . number_format($summary['mutation_total'], 0, ',', '.');
                                })
                                    ->badge()
                                    ->color('info'),

                                Text::make(function (Get $get): string {
                                    $summary = app(ReconciliationMatcher::class)->summary(self::selectionData($get));

                                    return 'Total Transaksi: Rp ' . number_format($summary['transaction_total'], 0, ',', '.');
                                })
                                    ->badge()
                                    ->color('warning'),

                                Text::make(function (Get $get): string {
                                    $summary = app(ReconciliationMatcher::class)->summary(self::selectionData($get));

                                    if (! $summary['has_selection']) {
                                        return 'Belum ada pilihan';
                                    }

                                    return $summary['balanced'] ? 'Seimbang' : 'Belum seimbang';
                                })
                                    ->badge()
                                    ->color(function (Get $get): string {
                                        $summary = app(ReconciliationMatcher::class)->summary(self::selectionData($get));

                                        if (! $summary['has_selection']) {
                                            return 'gray';
                                        }

                                        return $summary['balanced'] ? 'success' : 'danger';
                                    }),
                            ]),
                    ]),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected static function selectionData(Get $get): array
    {
        return [
            ReconciliationMatcher::MUTATIONS => $get(ReconciliationMatcher::MUTATIONS),
            ReconciliationMatcher::TRANSACTIONS => $get(ReconciliationMatcher::TRANSACTIONS),
        ];
    }
}
