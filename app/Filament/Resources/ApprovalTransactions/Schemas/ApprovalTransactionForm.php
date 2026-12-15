<?php

namespace App\Filament\Resources\ApprovalTransactions\Schemas;

use App\Models\ApprovalTransaction;
use App\Models\Receipt;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\MorphToSelect\Type;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ApprovalTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Persetujuan')
                    ->description('Pilih transaksi terverifikasi yang akan diajukan untuk persetujuan.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('approval_method')
                            ->label('Metode Persetujuan')
                            ->options(ApprovalTransaction::methodOptions())
                            ->default('manual')
                            ->required(),

                        MorphToSelect::make('transactionable')
                            ->label('Transaksi')
                            ->types([
                                Type::make(Receipt::class)
                                    ->label('Penerimaan')
                                    ->titleAttribute('receipt_number')
                                    ->modifyOptionsQueryUsing(fn (Builder $query): Builder => $query
                                        ->whereIn('status', [
                                            Receipt::STATUS_VERIFIED,
                                            Receipt::STATUS_PENDING_APPROVAL,
                                        ]))
                                    ->getOptionLabelFromRecordUsing(fn (Receipt $record): string =>
                                            $record->transaction_date->format('d/m/Y') . " · " .
                                            "{$record->receipt_number} · Rp " . number_format($record->gross_amount, 0, ',', '.') .
                                            " · " . (Receipt::statusOptions()[$record->status] ?? $record->status)
                                        )
                                    ->searchColumns(['receipt_number', 'settlement_number']),
                            ])
                            ->searchable()
                            ->preload()
                            ->optionsLimit(10)
                            ->required()
                            ->columnSpanFull(),

                        Textarea::make('approval_note')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
