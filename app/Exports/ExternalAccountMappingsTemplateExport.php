<?php

namespace App\Exports;

use App\Models\BankAccount;
use App\Models\CashAccount;
use App\Models\FintechAccount;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExternalAccountMappingsTemplateExport implements Export, WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new ExternalAccountMappingsSheet(),
            new ExternalAccountOptionsSheet(),
        ];
    }
}

class ExternalAccountMappingsSheet implements FromArray, WithHeadings, WithTitle, WithEvents
{
    public function title(): string
    {
        return 'Mappings';
    }

    public function headings(): array
    {
        return [
            'provider',
            'jenis_akun',
            'akun_internal',
            'external_account_id',
            'status_aktif',
        ];
    }

    public function array(): array
    {
        // 100 baris kosong untuk diisi user
        return array_fill(0, 100, array_fill(0, 5, null));
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                for ($row = 2; $row <= 101; $row++) {
                    // Prompt provider
                    $this->setPrompt(
                        $sheet,
                        "A{$row}",
                        'Provider',
                        'Tidak boleh kosong. Contoh: digimone, bank, fintech.'
                    );

                    // Dropdown jenis akun
                    $this->setDropdown(
                        $sheet,
                        "B{$row}",
                        '=AccountTypes',
                        'Pilih Jenis Akun',
                        'Silakan pilih jenis akun internal (Bank, Kas, atau Fintech).'
                    );

                    // Dropdown akun internal (dependent berdasarkan kolom B)
                    $this->setDropdown(
                        $sheet,
                        "C{$row}",
                        '=INDIRECT(SUBSTITUTE($B' . $row . '," ",""))',
                        'Pilih Akun Internal',
                        'Pilih akun internal sesuai jenis akun yang dipilih.'
                    );

                    // Prompt external account ID
                    $this->setPrompt(
                        $sheet,
                        "D{$row}",
                        'ID Akun External',
                        'Tidak boleh kosong. Isi dengan angka ID akun pada sistem eksternal.'
                    );

                    // Dropdown status aktif
                    $this->setDropdown(
                        $sheet,
                        "E{$row}",
                        '"1,0"',
                        'Pilih Status',
                        'Silakan pilih 1 untuk aktif atau 0 untuk non-aktif.'
                    );
                }

                $sheet->getStyle('A1:E1')->getFont()->setBold(true);
                $sheet->freezePane('A2');

                foreach (range('A', 'E') as $column) {
                    $sheet->getColumnDimension($column)->setAutoSize(true);
                }
            },
        ];
    }

    private function setDropdown(
        Worksheet $sheet,
        string $cell,
        string $formula,
        string $promptTitle,
        string $prompt
    ): void {
        $validation = new DataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_STOP);
        $validation->setAllowBlank(true);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true);
        $validation->setErrorTitle('Pilihan tidak valid');
        $validation->setError('Pilih data yang tersedia pada dropdown.');
        $validation->setPromptTitle($promptTitle);
        $validation->setPrompt($prompt);
        $validation->setFormula1($formula);

        $sheet->getCell($cell)->setDataValidation($validation);
    }

    private function setPrompt(
        Worksheet $sheet,
        string $cell,
        string $promptTitle,
        string $prompt
    ): void {
        $validation = new DataValidation();
        $validation->setShowInputMessage(true);
        $validation->setPromptTitle($promptTitle);
        $validation->setPrompt($prompt);

        $sheet->getCell($cell)->setDataValidation($validation);
    }
}

class ExternalAccountOptionsSheet implements FromArray, WithTitle, WithEvents
{
    public function title(): string
    {
        return 'Options';
    }

    public function array(): array
    {
        $banks = BankAccount::query()
            ->orderBy('bank_name')
            ->get(['account_number', 'bank_name']);
        $bankOptions = $banks->map(
            fn ($bank) => $bank->bank_name . ' - ' . $bank->account_number
        )->all();

        $cashes = CashAccount::query()
            ->orderBy('cash_account_name')
            ->get(['cash_account_code', 'cash_account_name']);
        $cashOptions = $cashes->map(
            fn ($cash) => $cash->cash_account_name . ' - ' . $cash->cash_account_code
        )->all();

        $fintechs = FintechAccount::query()
            ->orderBy('fintech_account_name')
            ->get(['fintech_account_name', 'merchant_id']);
        $fintechOptions = $fintechs->map(
            fn ($fintech) => $fintech->fintech_account_name . ' - ' . $fintech->merchant_id
        )->all();

        $accountTypes = ['Bank', 'Kas', 'Fintech'];

        $rows = [[
            'Bank',
            'Kas',
            'Fintech',
            'AccountTypes',
        ]];

        $maxRows = max(
            count($bankOptions),
            count($cashOptions),
            count($fintechOptions),
            count($accountTypes)
        );

        for ($i = 0; $i < $maxRows; $i++) {
            $rows[] = [
                $bankOptions[$i] ?? null,     // Kolom A [Bank]
                $cashOptions[$i] ?? null,     // Kolom B [Kas]
                $fintechOptions[$i] ?? null,  // Kolom C [Fintech]
                $accountTypes[$i] ?? null,    // Kolom D [AccountTypes]
            ];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $spreadsheet = $sheet->getParent();

                $ranges = [
                    'Bank' => 'A',
                    'Kas' => 'B',
                    'Fintech' => 'C',
                    'AccountTypes' => 'D',
                ];

                foreach ($ranges as $name => $column) {
                    $lastRow = $sheet->getHighestDataRow($column);

                    if ($lastRow < 2) {
                        continue;
                    }

                    // Hapus Named Range lama jika sudah ada
                    $spreadsheet->removeNamedRange($name);

                    $spreadsheet->addNamedRange(
                        new NamedRange(
                            $name,
                            $sheet,
                            '$' . $column . '$2:$' . $column . '$' . $lastRow
                        )
                    );
                }

                // Sembunyikan sheet Options
                $sheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);
            },
        ];
    }
}
