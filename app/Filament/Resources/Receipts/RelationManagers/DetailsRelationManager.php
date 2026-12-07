<?php

namespace App\Filament\Resources\Receipts\RelationManagers;

use App\Filament\Resources\Receipts\Pages\ViewReceipt;
use App\Models\FundSource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DetailsRelationManager extends RelationManager
{
    protected static string $relationship = 'details';

    protected static ?string $title = 'Rincian Penerimaan';

    protected static ?string $modelLabel = 'Rincian';

    protected static ?string $pluralModelLabel = 'Rincian';

    /**
     * Rincian sudah dikelola lewat Repeater pada halaman Create/Edit,
     * jadi relation manager hanya ditampilkan pada halaman View.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if ($pageClass !== ViewReceipt::class) {
            return false;
        }

        return parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Rincian Penerimaan')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('fund_source_id')
                            ->label('Sumber Dana')
                            ->options(
                                fn () => FundSource::query()
                                    ->where('is_active', true)
                                    ->orderBy('fund_source_name')
                                    ->pluck('fund_source_name', 'id')
                                    ->all()
                            )
                            ->searchable()
                            ->required(),

                        TextInput::make('donor_snapshot_name')
                            ->label('Nama Donor')
                            ->maxLength(255)
                            ->required(),

                        TextInput::make('amount')
                            ->label('Jumlah')
                            ->numeric()
                            ->prefix('Rp')
                            ->required(),
                    ]),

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
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('donor_snapshot_name')
            ->heading('Rincian Penerimaan')
            ->columns([
                TextColumn::make('fundSource.fund_source_name')
                    ->label('Sumber Dana')
                    ->placeholder('-'),

                TextColumn::make('donor_snapshot_name')
                    ->label('Nama Donor')
                    ->searchable(),

                TextColumn::make('amount')
                    ->label('Jumlah')
                    ->money('IDR')
                    ->alignEnd(),

                TextColumn::make('external_receipt_detail_id')
                    ->label('External Detail ID')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('external_donor_id')
                    ->label('External Donor ID')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('external_fund_source_id')
                    ->label('External Fund Source ID')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
