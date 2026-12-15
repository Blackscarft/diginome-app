<?php

namespace App\Filament\Resources\Receipts\Tables;

use App\Filament\Actions\OpenTransactionWorkflowAction;
use App\Jobs\GenerateReceiptExportJob;
use App\Models\Receipt;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReceiptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('details'))
            ->defaultSort('transaction_date', 'desc')
            ->heading('Daftar Penerimaan')
            ->description('Kelola data penerimaan dan rinciannya.')
            ->columns([
                TextColumn::make('receipt_number')
                    ->label('Nomor Kwitansi')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('transaction_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('branch.branch_name')
                    ->label('Cabang')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('payment_method')
                    ->label('Metode')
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

                TextColumn::make('accountable_name')
                    ->label('Akun')
                    ->state(function (Receipt $record) {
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
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('gross_amount')
                    ->label('Jumlah Bruto')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('details_count')
                    ->label('Rincian')
                    ->badge()
                    ->alignCenter(),

                TextColumn::make('status')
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

                TextColumn::make('settlement_number')
                    ->label('Nomor Settlement')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Action::make('exportReceipts')
                    ->label('Export')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->modalHeading('Export Penerimaan')
                    ->modalDescription('Pilih rentang tanggal transaksi dan data yang akan diexport.')
                    ->modalSubmitActionLabel('Export')
                    ->schema([
                        DatePicker::make('start_date')
                            ->label('Dari Tanggal')
                            ->native(false)
                            ->required(),

                        DatePicker::make('end_date')
                            ->label('Sampai Tanggal')
                            ->native(false)
                            ->required()
                            ->afterOrEqual('start_date'),

                        Select::make('export_type')
                            ->label('Data yang Diexport')
                            ->options([
                                'receipt' => 'Receipt saja',
                                'both' => 'Receipt + Detail (2 file)',
                                'detail' => 'Detail saja',
                            ])
                            ->default('receipt')
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        GenerateReceiptExportJob::dispatch(
                            (int) auth()->id(),
                            $data['start_date'],
                            $data['end_date'],
                            $data['export_type'],
                        );

                        Notification::make()
                            ->title('Export dimulai')
                            ->body('File akan muncul di halaman Riwayat Ekspor setelah proses selesai.')
                            ->info()
                            ->send();
                    }),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label('Cabang')
                    ->relationship('branch', 'branch_name')
                    ->searchable(),

                SelectFilter::make('payment_method')
                    ->label('Metode Pembayaran')
                    ->options([
                        'cash' => 'Tunai',
                        'transfer' => 'Transfer',
                        'fintech' => 'Fintech',
                        'goods' => 'Barang',
                    ]),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'pending_reconciliation' => 'Pending Reconciliation',
                        'pending_verification' => 'Pending Verification',
                        'verified' => 'Verified',
                        'pending_approval' => 'Pending Approval',
                        'approved' => 'Approved',
                        'matched' => 'Matched',
                    ]),

                Filter::make('transaction_date')
                    ->label('Tanggal Transaksi')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Dari tanggal'),

                        DatePicker::make('until')
                            ->label('Sampai tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $q, $date) => $q->whereDate('transaction_date', '>=', $date)
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $q, $date) => $q->whereDate('transaction_date', '<=', $date)
                            );
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                OpenTransactionWorkflowAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
