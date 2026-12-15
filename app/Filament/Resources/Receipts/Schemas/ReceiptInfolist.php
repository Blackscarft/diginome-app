<?php

namespace App\Filament\Resources\Receipts\Schemas;

use App\Models\BankAccount;
use App\Models\CashAccount;
use App\Models\FintechAccount;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReceiptInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Penerimaan')
                    ->description('Detail utama data penerimaan.')
                    ->columnSpanFull()
                    ->columns(4)
                    ->schema([
                        TextEntry::make('receipt_number')
                            ->label('Nomor Kwitansi')
                            ->badge()
                            ->copyable()
                            ->color('info'),

                        TextEntry::make('settlement_number')
                            ->label('Nomor Settlement')
                            ->badge()
                            ->copyable()
                            ->color('gray'),

                        TextEntry::make('transaction_date')
                            ->label('Tanggal Transaksi')
                            ->date('d M Y')
                            ->color('primary'),

                        TextEntry::make('branch.branch_name')
                            ->label('Cabang')
                            ->placeholder('-'),

                        TextEntry::make('payment_method')
                            ->label('Metode Pembayaran')
                            ->badge()
                            ->formatStateUsing(fn (?string $state) => match ($state) {
                                'cash' => 'Tunai',
                                'transfer' => 'Transfer',
                                'fintech' => 'Fintech',
                                'goods' => 'Barang',
                                default => $state ?? '-',
                            })
                            ->color(fn (?string $state): string => match ($state) {
                                'cash' => 'success',
                                'transfer' => 'info',
                                'fintech' => 'warning',
                                'goods' => 'gray',
                                default => 'gray',
                            }),

                        TextEntry::make('accountable_type')
                            ->label('Jenis Akun')
                            ->formatStateUsing(
                                fn (?string $state) => match ($state) {
                                    BankAccount::class => 'Bank',
                                    CashAccount::class => 'Kas',
                                    FintechAccount::class => 'Fintech',
                                    default => class_basename($state ?? '-'),
                                }
                            )
                            ->placeholder('-'),

                        TextEntry::make('accountable_name')
                            ->label('Nama Akun')
                            ->state(function ($record) {
                                $accountable = $record->accountable;

                                if (! $accountable) {
                                    return '-';
                                }

                                return match (class_basename($accountable)) {
                                    'BankAccount' => $accountable->bank_name . ' - ' . $accountable->account_number,
                                    'CashAccount' => $accountable->cash_account_name,
                                    'FintechAccount' => $accountable->fintech_account_name . ' - ' . $accountable->merchant_id,
                                    default => '-',
                                };
                            })
                            ->placeholder('-'),

                        TextEntry::make('gross_amount')
                            ->label('Jumlah Bruto')
                            ->numeric(decimalPlaces: 2)
                            ->prefix('Rp '),

                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (?string $state) => str($state ?? '-')->replace('_', ' ')->title())
                            ->color(fn (?string $state): string => match ($state) {
                                'draft' => 'gray',
                                'pending_reconciliation' => 'warning',
                                'pending_verification' => 'info',
                                'verified' => 'success',
                                'pending_approval' => 'warning',
                                'approved' => 'success',
                                'matched' => 'success',
                                default => 'gray',
                            }),

                        TextEntry::make('external_receipt_id')
                            ->label('External Receipt ID')
                            ->placeholder('-'),

                        TextEntry::make('external_branch_id')
                            ->label('External Branch ID')
                            ->placeholder('-'),

                        TextEntry::make('external_accountable_id')
                            ->label('External Accountable ID')
                            ->placeholder('-'),
                    ]),

                // Section::make('Rincian Penerimaan')
                //     ->description('Daftar rincian donor dan sumber dana pada penerimaan ini.')
                //     ->columnSpanFull()
                //     ->schema([
                //         RepeatableEntry::make('details')
                //             ->hiddenLabel()
                //             ->placeholder('Belum ada rincian penerimaan.')
                //             ->schema([
                //                 TextEntry::make('fundSource.fund_source_name')
                //                     ->label('Sumber Dana')
                //                     ->badge()
                //                     ->placeholder('-'),

                //                 TextEntry::make('donor_snapshot_name')
                //                     ->label('Nama Donor'),

                //                 TextEntry::make('amount')
                //                     ->label('Jumlah')
                //                     ->numeric(decimalPlaces: 2)
                //                     ->prefix('Rp '),

                //                 TextEntry::make('external_receipt_detail_id')
                //                     ->label('External Detail ID')
                //                     ->placeholder('-'),

                //                 TextEntry::make('external_donor_id')
                //                     ->label('External Donor ID')
                //                     ->placeholder('-'),

                //                 TextEntry::make('external_fund_source_id')
                //                     ->label('External Fund Source ID')
                //                     ->placeholder('-'),
                //             ])
                //             ->columns(3),
                //     ]),
            ]);
    }
}
