<?php

namespace App\Filament\Resources\FundSources\Schemas;

use App\Models\FundSource;
use App\Models\Fund;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;


class FundSourcesForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Informasi Sumber Dana')
                ->description('Detail informasi campaign.')
                ->schema([
                    Select::make('parent_id')
                        ->label('Parent Akun')
                        ->options(
                            fn () => ['-1' => '- Root -'] +
                                FundSource::query()
                                    ->rootAccounts()
                                    ->get()
                                    ->mapWithKeys(fn ($record) => [
                                        $record->id => "{$record->fund_source_code} - {$record-> fund_source_name}",
                                    ])
                                    ->all()
                        )
                        ->default('-1')
                        ->searchable()
                        ->required(),
                    Select::make('fund_id')
                        ->label('Jenis Sumber')
                        ->options(Fund::pluck('fund_name', 'id'))
                        ->required(),
                    TextInput::make('external_source_id')->label('ID Sumber External')->nullable(),
                    TextInput::make('fund_source_code')->label('Kode Sumber Dana')->required()->unique(),
                    TextInput::make('fund_source_name')->label('Nama Sumber Dana')->required(),
                    TextInput::make('initial_balance')->label('Saldo Initial')->required(),
                    Textarea::make('description')->label('Deskripsi'),
                    ToggleButtons::make('is_restricted')
                                ->label('Terikat?')
                                ->boolean('Ya', 'Tidak')
                                ->inline()
                                ->required()
                                ->default(false),
                    ToggleButtons::make('is_active')
                                ->label('Aktif?')
                                ->boolean('Ya', 'Tidak')
                                ->inline()
                                ->required()
                                ->default(true),
                ])
        ]);
    }
}
