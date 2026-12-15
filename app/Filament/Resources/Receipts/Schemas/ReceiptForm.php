<?php

namespace App\Filament\Resources\Receipts\Schemas;

use App\Models\BankAccount;
use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\FintechAccount;
use App\Models\FundSource;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ReceiptForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Penerimaan')
                    ->description('Detail utama data penerimaan.')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        DatePicker::make('transaction_date')
                            ->label('Tanggal Transaksi')
                            ->required(),

                        Select::make('branch_id')
                            ->label('Cabang')
                            ->options(
                                fn () => Branch::query()
                                    ->where('is_active', true)
                                    ->orderBy('branch_name')
                                    ->pluck('branch_name', 'id')
                                    ->all()
                            )
                            ->searchable()
                            ->required(),

                        TextInput::make('receipt_number')
                            ->label('Nomor Kwitansi')
                            ->maxLength(255)
                            ->required()
                            ->unique(ignoreRecord: true),

                        TextInput::make('settlement_number')
                            ->label('Nomor Settlement')
                            ->maxLength(255)
                            ->required()
                            ->unique(ignoreRecord: true),

                        ToggleButtons::make('payment_method')
                            ->label('Metode Pembayaran')
                            ->options([
                                'cash' => 'Tunai',
                                'transfer' => 'Transfer',
                                'fintech' => 'Fintech',
                                'goods' => 'Barang',
                            ])
                            ->icons([
                                'cash' => Heroicon::OutlinedBanknotes,
                                'transfer' => Heroicon::OutlinedBuildingLibrary,
                                'fintech' => Heroicon::OutlinedQrCode,
                                'goods' => Heroicon::OutlinedCube,
                            ])
                            ->inline()
                            ->required(),

                        TextInput::make('gross_amount')
                            ->label('Jumlah Bruto')
                            ->numeric()
                            ->prefix('Rp')
                            ->required(),

                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'draft' => 'Draft',
                                'pending_reconciliation' => 'Pending Reconciliation',
                                'pending_verification' => 'Pending Verification',
                                'verified' => 'Verified',
                                'pending_approval' => 'Pending Approval',
                                'approved' => 'Approved',
                                'matched' => 'Matched',
                            ])
                            ->default('draft')
                            ->required(),
                    ]),

                Section::make('Rincian Penerimaan')
                    ->description('Tambahkan satu atau lebih rincian transaksi penerimaan.')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('details')
                            ->relationship()
                            ->label('Rincian')
                            ->addActionLabel('Tambah Rincian')
                            ->defaultItems(1)
                            ->minItems(1)
                            ->columns(4)
                            ->columnSpanFull()
                            ->schema([
                                Select::make('fund_source_id')
                                    ->label('Sumber Dana')
                                    ->options(
                                        fn () => FundSource::query()
                                            ->where('parent_id', '!=', -1)
                                            ->where('is_active', true)
                                            ->orderBy('fund_source_name')
                                            ->pluck('fund_source_name', 'id')
                                            ->all()
                                    )
                                    ->searchable()
                                    ->required()
                                    ->columnSpan(2),

                                TextInput::make('donor_snapshot_name')
                                    ->label('Nama Donor')
                                    ->maxLength(255)
                                    ->required(),

                                TextInput::make('amount')
                                    ->label('Jumlah')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->required(),

                                Section::make('Integrasi External')
                                    ->description('Identifier opsional dari sistem eksternal.')
                                    ->columns(3)
                                    ->columnSpanFull()
                                    ->collapsible()
                                    ->collapsed()
                                    ->schema([
                                        TextInput::make('external_receipt_detail_id')
                                            ->label('External Detail ID')
                                            ->numeric(),

                                        TextInput::make('external_donor_id')
                                            ->label('External Donor ID')
                                            ->numeric(),

                                        TextInput::make('external_fund_source_id')
                                            ->label('External Fund Source ID')
                                            ->numeric(),
                                    ]),
                            ]),
                    ]),

                Section::make('Akun Penerimaan')
                    ->description('Pilih akun yang menerima dana.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        ToggleButtons::make('accountable_type')
                            ->label('Jenis Akun')
                            ->options([
                                BankAccount::class => 'Bank',
                                CashAccount::class => 'Kas',
                                FintechAccount::class => 'Fintech',
                            ])
                            ->icons([
                                BankAccount::class => Heroicon::OutlinedBuildingLibrary,
                                CashAccount::class => Heroicon::OutlinedBanknotes,
                                FintechAccount::class => Heroicon::OutlinedQrCode,
                            ])
                            ->inline()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('accountable_id', null))
                            ->required(),

                        Select::make('accountable_id')
                            ->label('Nama Akun')
                            ->options(function (Get $get): array {
                                return match ($get('accountable_type')) {
                                    BankAccount::class => BankAccount::query()
                                        ->orderBy('bank_name')
                                        ->get()
                                        ->mapWithKeys(fn ($account) => [
                                            $account->id => $account->bank_name
                                                . ' - '
                                                . ($account->account_number ?? '-'),
                                        ])
                                        ->all(),

                                    CashAccount::class => CashAccount::query()
                                        ->orderBy('cash_account_name')
                                        ->pluck('cash_account_name', 'id')
                                        ->all(),

                                    FintechAccount::class => FintechAccount::query()
                                        ->orderBy('fintech_account_name')
                                        ->get()
                                        ->mapWithKeys(fn ($account) => [
                                            $account->id => $account->fintech_account_name
                                                . ' - '
                                                . ($account->merchant_id ?? '-'),
                                        ])
                                        ->all(),

                                    default => [],
                                };
                            })
                            ->searchable()
                            ->live()
                            ->disabled(fn (Get $get) => blank($get('accountable_type')))
                            ->required(),
                    ]),

                Section::make('Integrasi External')
                    ->description('Identifier opsional dari sistem eksternal.')
                    ->columns(3)
                    ->columnSpanFull()
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('external_receipt_id')
                            ->label('External Receipt ID')
                            ->numeric(),

                        TextInput::make('external_branch_id')
                            ->label('External Branch ID')
                            ->numeric(),

                        TextInput::make('external_accountable_id')
                            ->label('External Accountable ID')
                            ->numeric(),
                    ]),
            ]);
    }
}
