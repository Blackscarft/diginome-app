<?php

namespace App\Filament\Resources\RejectionReasons\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RejectionReasonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Alasan Penolakan')
                    ->description('Detail alasan penolakan yang dapat dipakai pada proses verifikasi dan persetujuan transaksi.')
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->placeholder('Contoh: DOC_INVALID'),

                        TextInput::make('description')
                            ->label('Deskripsi')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Dokumen pendukung tidak lengkap'),

                        TextInput::make('category')
                            ->label('Kategori')
                            ->nullable()
                            ->maxLength(50)
                            ->helperText('Opsional. Contoh: verification, approval.'),

                        ToggleButtons::make('is_active')
                            ->label('Aktif?')
                            ->boolean('Ya', 'Tidak')
                            ->inline()
                            ->required()
                            ->default(true),
                    ]),
            ]);
    }
}
