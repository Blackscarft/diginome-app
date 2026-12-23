<?php

namespace App\Filament\Resources\ExternalAccountMappings\Tables;

use App\Exports\ExternalAccountMappingsTemplateExport;
use App\Filament\Exports\ExternalAccountMappingExporter;
use App\Imports\ExternalAccountMappingsSheetImport;
use App\Models\BankAccount;
use App\Models\CashAccount;
use App\Models\ExternalAccountMapping;
use App\Models\FintechAccount;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Imports\Models\Import;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class ExternalAccountMappingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('accountable'))
            ->heading('Daftar Mapping Akun External')
            ->description('Petakan akun dari sistem eksternal ke akun internal Digimone.')
            ->defaultSort('provider')
            ->columns([
                TextColumn::make('provider')
                    ->label('Provider')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('accountable_type_label')
                    ->label('Jenis Akun Internal')
                    ->badge()
                    ->color(fn (ExternalAccountMapping $record): string => match ($record->accountable_type) {
                        BankAccount::class => 'info',
                        CashAccount::class => 'success',
                        FintechAccount::class => 'warning',
                        default => 'gray',
                    })
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query
                        ->orderBy('accountable_type', $direction)),

                TextColumn::make('accountable_label')
                    ->label('Akun Internal')
                    ->searchable(query: fn (Builder $query, string $search): Builder => self::searchAccountable($query, $search))
                    ->wrap(),

                TextColumn::make('external_account_id')
                    ->label('ID Akun External')
                    ->badge()
                    ->copyable()
                    ->copyMessage('ID akun external berhasil disalin')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'success' => true,
                        'danger' => false,
                    ])
                    ->formatStateUsing(fn ($state): string => $state ? 'Aktif' : 'Tidak Aktif')
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Terakhir Diubah')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Action::make('ImportExternalAccountMappings')
                    ->label('Import')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('info')
                    ->modalDescription(
                        'Upload file Excel (.xlsx) data mapping akun external.'
                    )
                    ->extraModalFooterActions([
                        Action::make('downloadTemplate')
                            ->label('Download Template')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->action(fn () => Excel::download(
                                new ExternalAccountMappingsTemplateExport,
                                'template_import_mapping_akun_external.xlsx'
                            )),
                    ])
                    ->schema([
                        FileUpload::make('file_excel')
                            ->label('Pilih file Excel (.xlsx)')
                            ->required()
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                            ])
                            ->storeFiles(true)
                            ->directory('imports/external-account-mappings')
                            ->getUploadedFileNameForStorageUsing(
                                fn ($file) => 'External_Account_Mappings_' . now()->format('Ymd_His') . '_' . $file->getClientOriginalName()
                            )
                            ->required()
                            ->maxSize(1024), // 1 MB
                    ])
                    ->action(function (array $data): void {
                        $storedFilePath = $data['file_excel'];
                        $importRecord = Import::create([
                            'user_id' => Auth::id(),
                            'importer' => ExternalAccountMappingsSheetImport::class,
                            'file_name' => basename($storedFilePath),
                            'file_path' => $storedFilePath,
                            'total_rows' => 0,
                            'successful_rows' => 0,
                            'processed_rows' => 0,
                        ]);
                        Excel::queueImport(
                            new ExternalAccountMappingsSheetImport($importRecord->id, Auth::id()),
                            $storedFilePath,
                            'local'
                        );
                        Notification::make()
                            ->title('Import Dimulai di Background')
                            ->body('File Anda sedang diproses di antrean server. Anda dapat melanjutkan pekerjaan lain.')
                            ->info()
                            ->send();
                    }),
                ExportAction::make('ExportExternalAccountMappings')
                    ->label('Export')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->exporter(ExternalAccountMappingExporter::class),
            ])
            ->filters([
                SelectFilter::make('provider')
                    ->label('Provider')
                    ->options(fn (): array => ExternalAccountMapping::query()
                        ->whereNotNull('provider')
                        ->distinct()
                        ->orderBy('provider')
                        ->pluck('provider', 'provider')
                        ->all()),

                SelectFilter::make('accountable_type')
                    ->label('Jenis Akun Internal')
                    ->options([
                        BankAccount::class => 'Bank',
                        CashAccount::class => 'Kas',
                        FintechAccount::class => 'Fintech',
                    ]),

                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('Semua Status')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada mapping akun external')
            ->emptyStateDescription('Tambahkan mapping agar ID akun dari sistem eksternal dapat diterjemahkan ke akun internal.');
    }

    protected static function searchAccountable(Builder $query, string $search): Builder
    {
        return $query->whereHasMorph(
            'accountable',
            [BankAccount::class, CashAccount::class, FintechAccount::class],
            function (Builder $accountQuery, string $type) use ($search): void {
                if ($type === BankAccount::class) {
                    $accountQuery->where(function (Builder $bankQuery) use ($search): void {
                        $bankQuery->where('bank_name', 'like', "%{$search}%")
                            ->orWhere('account_number', 'like', "%{$search}%");
                    });
                } elseif ($type === CashAccount::class) {
                    $accountQuery->where('cash_account_name', 'like', "%{$search}%");
                } elseif ($type === FintechAccount::class) {
                    $accountQuery->where(function (Builder $fintechQuery) use ($search): void {
                        $fintechQuery->where('fintech_account_name', 'like', "%{$search}%")
                            ->orWhere('merchant_id', 'like', "%{$search}%");
                    });
                }
            },
        );
    }
}
