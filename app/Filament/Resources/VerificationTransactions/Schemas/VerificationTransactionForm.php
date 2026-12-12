<?php

namespace App\Filament\Resources\VerificationTransactions\Schemas;

use App\Models\AccountTransaction;
use App\Models\Receipt;
use App\Models\VerificationTransaction;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\MorphToSelect\Type;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VerificationTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Verifikasi')
                    ->description('Pilih transaksi yang akan diverifikasi dan lengkapi informasi verifikasi.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('verification_number')
                            ->label('Nomor Verifikasi')
                            ->default(fn (): string => 'VER-' . now()->format('Ymd-His'))
                            ->maxLength(255)
                            ->required()
                            ->unique(ignoreRecord: true),

                        Select::make('verification_method')
                            ->label('Metode Verifikasi')
                            ->options(VerificationTransaction::methodOptions())
                            ->default('manual')
                            ->required(),

                        MorphToSelect::make('transactionable')
                            ->label('Transaksi')
                            ->types([
                                Type::make(Receipt::class)
                                    ->label('Penerimaan')
                                    ->titleAttribute('receipt_number')
                                    ->getOptionLabelFromRecordUsing(fn (Receipt $record): string =>
                                            $record->transaction_date->format('d/m/Y') . " · " .
                                            "{$record->receipt_number} · Rp " . number_format($record->gross_amount, 0, ',', '.') .
                                            " · " . $record->status
                                        )
                                    ->searchColumns(['receipt_number', 'settlement_number']),

                                Type::make(AccountTransaction::class)
                                    ->label('Mutasi / Pengeluaran')
                                    ->titleAttribute('description')
                                    ->searchColumns(['description', 'reference']),
                            ])
                            ->searchable()
                            ->preload()
                            ->optionsLimit(10)
                            ->required()
                            ->columnSpanFull(),

                        TextInput::make('expected_amount')
                            ->label('Nominal Transaksi')
                            ->numeric()
                            ->prefix('Rp')
                            ->readOnly()
                            ->placeholder('Otomatis dari transaksi yang dipilih'),

                        Textarea::make('verification_note')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
