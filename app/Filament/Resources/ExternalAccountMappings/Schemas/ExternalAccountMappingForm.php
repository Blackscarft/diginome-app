<?php

namespace App\Filament\Resources\ExternalAccountMappings\Schemas;

use App\Models\BankAccount;
use App\Models\CashAccount;
use App\Models\FintechAccount;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ExternalAccountMappingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Mapping Akun External')
                    ->description('Petakan ID akun dari sistem/provider eksternal ke akun internal (bank, kas, atau fintech).')
                    ->columns(2)
                    ->schema([
                        TextInput::make('provider')
                            ->label('Provider')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: digimone, bank, fintech'),

                        TextInput::make('external_account_id')
                            ->label('ID Akun External')
                            ->required()
                            ->numeric()
                            ->rules(['integer', 'min:0'])
                            ->placeholder('Contoh: 5001'),

                        Select::make('accountable_type')
                            ->label('Jenis Akun Internal')
                            ->options(self::accountableTypes())
                            ->required()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('accountable_id', null)),

                        Select::make('accountable_id')
                            ->label('Akun Internal')
                            ->options(fn (Get $get): array => self::accountOptions($get('accountable_type')))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabled(fn (Get $get): bool => blank($get('accountable_type')))
                            ->helperText('Pilih akun bank/kas/fintech internal yang dipetakan.'),

                        ToggleButtons::make('is_active')
                            ->label('Aktif?')
                            ->boolean('Ya', 'Tidak')
                            ->inline()
                            ->required()
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function accountableTypes(): array
    {
        return [
            BankAccount::class => 'Bank',
            CashAccount::class => 'Kas',
            FintechAccount::class => 'Fintech',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected static function accountOptions(?string $type): array
    {
        return match ($type) {
            BankAccount::class => BankAccount::query()
                ->orderBy('bank_name')
                ->get()
                ->mapWithKeys(fn (BankAccount $account): array => [
                    $account->id => trim(($account->bank_name ?? '-') . ' - ' . ($account->account_number ?? '-')),
                ])
                ->all(),

            CashAccount::class => CashAccount::query()
                ->orderBy('cash_account_name')
                ->pluck('cash_account_name', 'id')
                ->all(),

            FintechAccount::class => FintechAccount::query()
                ->orderBy('fintech_account_name')
                ->get()
                ->mapWithKeys(fn (FintechAccount $account): array => [
                    $account->id => trim(($account->fintech_account_name ?? '-') . ' - ' . ($account->merchant_id ?? '-')),
                ])
                ->all(),

            default => [],
        };
    }
}
