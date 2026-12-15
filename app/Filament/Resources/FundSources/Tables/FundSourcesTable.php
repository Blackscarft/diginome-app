<?php

namespace App\Filament\Resources\FundSources\Tables;

use App\Exports\FundSourcesTemplateExport;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Table;

use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;

use Filament\Actions\ExportAction;
use App\Filament\Exports\FundSourceExporter;
use App\Imports\FundSourcesImport;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Maatwebsite\Excel\Facades\Excel; 

use Filament\Actions\Imports\Models\Import;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class FundSourcesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('account'))
            ->heading('Daftar Sumber Dana')
            ->description('Kelola data sumber dana atau campaign.') 
            ->columns([
                TextColumn::make('parent.fund_source_name')
                    ->label('Induk (Parent)')
                    ->default('- Root -'),

                TextColumn::make('fund.fund_name')
                    ->label('Jenis Sumber')
                    ->badge(),

                TextColumn::make('account_label')
                    ->label('Akun COA')
                    ->placeholder('-')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('account', fn (Builder $accountQuery): Builder => $accountQuery
                            ->where('account_code', 'like', "%{$search}%")
                            ->orWhere('account_name', 'like', "%{$search}%")))
                    ->toggleable(),

                TextColumn::make('fund_source_code')
                    ->label('Kode')
                    ->badge()
                    ->color('info')
                    ->searchable(),

                TextColumn::make('external_source_id')
                    ->label('ID External')
                    ->placeholder('-'),
                TextColumn::make('fund_source_name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->placeholder('-'),
                TextColumn::make('is_restricted')
                    ->label('Jenis Sumber')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Terikat' : 'Tidak Terikat')
                    ->colors([
                        'success' => true,
                        'danger' => false,
                    ]),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Aktif' : 'Tidak Aktif')
                    ->colors([
                        'success' => true,
                        'danger' => false,
                    ]),
                TextColumn::make('initial_balance')
                    ->label('Saldo Initial')
                    ->money('idr')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Action::make('ImportFundSources')
                    ->label('Import')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('info')
                    ->modalDescription(
                        'Upload file Excel (.xlsx) data sumber dana.'
                    )
                    ->extraModalFooterActions([
                        Action::make('downloadTemplate')
                            ->label('Download Template')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->action(fn () => Excel::download(
                                new FundSourcesTemplateExport, 
                                'template_import_sumber_dana.xlsx'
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
                                ->directory('imports/fund-sources')
                                ->getUploadedFileNameForStorageUsing(
                                    fn ($file) => 'Fund_Sources_' . now()->format('Ymd_His') . '_' . $file->getClientOriginalName()
                                )
                                ->required()
                                ->maxSize(1024), // 1 MB
                    ])
                    ->action(function (array $data): void {
                        $storedFilePath = $data['file_excel'];
                        $importRecord = Import::create([
                            'user_id' => Auth::id(),
                            'importer' => FundSourcesImport::class,
                            'file_name' => basename($storedFilePath),
                            'file_path' => $storedFilePath,
                            'total_rows' => 0,
                            'successful_rows' => 0,
                            'processed_rows' => 0
                        ]);
                        Excel::queueImport(
                            new FundSourcesImport($importRecord->id, Auth::id()), 
                            $storedFilePath, 
                            'local'
                        );
                        Notification::make()
                            ->title('Import Dimulai di Background')
                            ->body('File Anda sedang diproses di antrean server. Anda dapat melanjutkan pekerjaan lain.')
                            ->info()
                            ->send();
                    }),
                ExportAction::make('ExportFundSources')
                            ->label('Export')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->color('success')
                            ->exporter(FundSourceExporter::class),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
