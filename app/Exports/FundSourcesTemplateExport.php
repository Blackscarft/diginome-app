<?php

namespace App\Exports;

use App\Models\Account;
use App\Models\Fund;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

class FundSourcesTemplateExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize
{
    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return [
            'parent_id',
            'jenis_sumber',
            'kode_akun',
            'external_source_id',
            'kode_sumber_dana',
            'nama_sumber_dana',
            'deskripsi',
            'saldo_initial',
            'status_terikat',
            'status_aktif',
        ];
    }

    /**
     * Styling baris header (misal: tebal/bold).
    */
    public function styles(Worksheet $sheet): array
    {
        $sumber = Fund::query()
                    ->get()
                    ->mapWithKeys(fn ($record) => [
                        $record->id => "{$record->fund_code} - {$record->fund_name}",
                    ]);
        $sumberList = '"' . $sumber->values()->implode(',') . '"';

        $akun = Account::query()
                    ->where('is_postable', true)
                    ->where('is_active', true)
                    ->orderBy('account_code')
                    ->pluck('account_code')
                    ->toArray();

        $akunList = '"' . implode(',', $akun) . '"';

        for ($row = 2; $row <= 100; $row++) {
            // Parent ID
            $validationParent = $sheet->getCell("A{$row}")->getDataValidation();
            $validationParent->setShowInputMessage(true);
            $validationParent->setPromptTitle('Parent ID');
            $validationParent->setPrompt('Tidak boleh kosong. Isi dengan ID induk dengan kategori kolektif atau -1 kemudian sesuaikan di sistem.');

            // Jenis Sumber
            $validation = $sheet->getCell("B{$row}")->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(true);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setShowDropDown(true);
            $validation->setErrorTitle('Input tidak valid');
            $validation->setError('Harap pilih nilai dari dropdown.');
            $validation->setPromptTitle('Pilih jenis sumber');
            $validation->setPrompt('Silakan pilih jenis sumber.');
            $validation->setFormula1($sumberList);

            // Kode Akun COA
            $validation = $sheet->getCell("C{$row}")->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(true);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setShowDropDown(true);
            $validation->setErrorTitle('Input tidak valid');
            $validation->setError('Harap pilih nilai dari dropdown.');
            $validation->setPromptTitle('Pilih Kode Akun COA');
            $validation->setPrompt('Silakan pilih kode akun COA untuk pemetaan jurnal sumber dana.');
            $validation->setFormula1($akunList);

            // is_restricted
            $validation = $sheet->getCell("I{$row}")->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(true);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setShowDropDown(true);
            $validation->setErrorTitle('Input tidak valid');
            $validation->setError('Harap pilih nilai dari dropdown (1 atau 0).');
            $validation->setPromptTitle('Pilih Status');
            $validation->setPrompt('Silakan pilih 1 untuk terikat atau 0 untuk tidak terikat.');
            // Nilai pilihan dipisahkan koma dan diapit tanda kutip ganda di dalam string
            $validation->setFormula1('"1,0"');

            // is_active
            $validation = $sheet->getCell("J{$row}")->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(true);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setShowDropDown(true);
            $validation->setErrorTitle('Input tidak valid');
            $validation->setError('Harap pilih nilai dari dropdown (1 atau 0).');
            $validation->setPromptTitle('Pilih Status');
            $validation->setPrompt('Silakan pilih 1 untuk aktif atau 0 untuk non-aktif.');
            // Nilai pilihan dipisahkan koma dan diapit tanda kutip ganda di dalam string
            $validation->setFormula1('"1,0"');
        }

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
