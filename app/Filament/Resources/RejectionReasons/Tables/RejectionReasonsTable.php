<?php

namespace App\Filament\Resources\RejectionReasons\Tables;

use App\Exports\RejectionReasonsTemplateExport;
use App\Filament\Exports\RejectionReasonExporter;
use App\Imports\RejectionReasonsImport;
use App\Models\RejectionReason;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Maatwebsite\Excel\Facades\Excel; 
use Filament\Forms\Components\FileUpload;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;

class RejectionReasonsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Alasan Penolakan')
            ->description('Kelola alasan penolakan transaksi di sini.')
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->icon('heroicon-o-clipboard-document')
                    ->copyable()
                    ->copyMessage('Kode berhasil disalin')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->wrap()
                    ->searchable(),

                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'success' => true,
                        'danger' => false,
                    ])
                    ->formatStateUsing(fn ($state) => $state ? 'Aktif' : 'Tidak Aktif')
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Terakhir Diubah')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Action::make('ImportRejectionReasons')
                    ->label('Import')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('info')
                    ->modalDescription(
                        'Upload file Excel (.xlsx) data alasan penolakan.'
                    )
                    ->extraModalFooterActions([
                        Action::make('downloadTemplate')
                            ->label('Download Template')
                            ->icon('heroicon-o-arrow-down-tray')
                            ->action(fn () => Excel::download(
                                new RejectionReasonsTemplateExport, 
                                'template_import_rejection_reasons.xlsx'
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
                                ->directory('imports/transaction-types')
                                ->getUploadedFileNameForStorageUsing(
                                    fn ($file) => 'Rejection_Reasons_' . now()->format('Ymd_His') . '_' . $file->getClientOriginalName()
                                )
                                ->required()
                                ->maxSize(1024), // 1 MB
                    ])
                    ->action(function (array $data): void {
                        $storedFilePath = $data['file_excel'];
                        $importRecord = Import::create([
                            'user_id' => Auth::id(),
                            'importer' => RejectionReasonsImport::class,
                            'file_name' => basename($storedFilePath),
                            'file_path' => $storedFilePath,
                            'total_rows' => 0,
                            'successful_rows' => 0,
                            'processed_rows' => 0
                        ]);
                        Excel::queueImport(
                            new RejectionReasonsImport($importRecord->id, Auth::id()), 
                            $storedFilePath, 
                            'local'
                        );
                        Notification::make()
                            ->title('Import Dimulai di Background')
                            ->body('File Anda sedang diproses di antrean server. Anda dapat melanjutkan pekerjaan lain.')
                            ->info()
                            ->send();
                    }),
                ExportAction::make('ExportRejectionReasons')
                    ->label('Export')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->exporter(RejectionReasonExporter::class),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->placeholder('Semua Kategori')
                    ->searchable()
                    ->options(fn (): array => RejectionReason::query()
                        ->whereNotNull('category')
                        ->where('category', '!=', '')
                        ->distinct()
                        ->orderBy('category')
                        ->pluck('category', 'category')
                        ->all()),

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
            ->emptyStateHeading('Belum ada alasan penolakan')
            ->emptyStateDescription('Tambahkan alasan penolakan agar dapat dipakai pada proses verifikasi dan persetujuan.');
    }
}
