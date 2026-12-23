<?php

namespace App\Imports;

use App\Models\BankAccount;
use App\Models\CashAccount;
use App\Models\ExternalAccountMapping;
use App\Models\FintechAccount;
use Filament\Actions\Imports\Models\FailedImportRow;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;
use Throwable;

class ExternalAccountMappingsImport implements
    OnEachRow,
    WithHeadingRow,
    SkipsOnFailure,
    SkipsOnError,
    WithChunkReading
{
    use SkipsFailures;

    public function __construct(
        public int $importRecordId,
        public int $userId,
    ) {}

    /**
     * Simpan data gagal beserta pesan error.
     */
    private function saveFailedRow(array $row, string $message): void
    {
        FailedImportRow::create([
            'import_id'        => $this->importRecordId,
            'data'             => $row,
            'validation_error' => $message,
        ]);

        DB::table('imports')
            ->where('id', $this->importRecordId)
            ->increment('processed_rows');
    }

    public function onRow(Row $excelRow): void
    {
        $row = $excelRow->toArray();

        // Kompatibilitas dengan template lama yang memakai kolom kode_akun_internal.
        $legacyCodeColumn = ! array_key_exists('akun_internal', $row)
            && array_key_exists('kode_akun_internal', $row);

        if ($legacyCodeColumn) {
            $row['akun_internal'] = $row['kode_akun_internal'];
        }

        // Pastikan heading tersedia
        $requiredColumns = [
            'provider',
            'jenis_akun',
            'akun_internal',
            'external_account_id',
            'status_aktif',
        ];

        foreach ($requiredColumns as $column) {
            if (! array_key_exists($column, $row)) {
                $this->saveFailedRow(
                    $row,
                    "Kolom {$column} tidak ditemukan. Kolom yang tersedia: "
                    . implode(', ', array_keys($row))
                );

                return;
            }
        }

        $rawJenisAkun = trim((string) ($row['jenis_akun'] ?? ''));
        $jenisAkun = match (strtolower($rawJenisAkun)) {
            'bank' => 'Bank',
            'kas', 'cash' => 'Kas',
            'fintech' => 'Fintech',
            default => $rawJenisAkun,
        };
        $row['jenis_akun'] = $jenisAkun;

        $accountType = match ($jenisAkun) {
            'Bank' => BankAccount::class,
            'Kas' => CashAccount::class,
            'Fintech' => FintechAccount::class,
            default => null,
        };

        $akunInternal = trim((string) ($row['akun_internal'] ?? ''));

        if ($legacyCodeColumn) {
            $accountIdentifier = trim(explode(' - ', $akunInternal, 2)[0]);
        } elseif (str_contains($akunInternal, ' - ')) {
            $separatorPosition = strrpos($akunInternal, ' - ');
            $accountIdentifier = trim(substr($akunInternal, $separatorPosition + 3));
        } else {
            $accountIdentifier = $akunInternal;
        }

        $accountColumn = match ($jenisAkun) {
            'Bank' => $legacyCodeColumn ? 'bank_code' : 'account_number',
            'Kas' => 'cash_account_code',
            'Fintech' => $legacyCodeColumn ? 'fintech_account_code' : 'merchant_id',
            default => null,
        };

        $accountExistsRule = match ($jenisAkun) {
            'Bank' => Rule::exists(
                'bank_accounts',
                $legacyCodeColumn ? 'bank_code' : 'account_number'
            ),
            'Kas' => Rule::exists('cash_accounts', 'cash_account_code'),
            'Fintech' => Rule::exists(
                'fintech_accounts',
                $legacyCodeColumn ? 'fintech_account_code' : 'merchant_id'
            ),
            default => 'prohibited',
        };

        $validator = Validator::make([
            ...$row,
            'jenis_akun' => $jenisAkun,
            'account_identifier' => $accountIdentifier,
        ], [
            'provider' => ['required', 'string', 'max:255'],
            'jenis_akun' => ['required', 'string', 'in:Bank,Kas,Fintech'],
            'akun_internal' => ['required', 'string'],
            'account_identifier' => ['required', $accountExistsRule],
            'external_account_id' => ['required', 'integer', 'min:0'],
            'status_aktif' => ['required', 'boolean'],
        ], [
            'provider.required' =>
                'Provider wajib diisi.',

            'provider.string' =>
                'Provider harus berupa teks.',

            'provider.max' =>
                'Provider maksimal 255 karakter.',

            'jenis_akun.required' =>
                'Jenis akun wajib diisi.',

            'jenis_akun.in' =>
                'Jenis akun hanya boleh Bank, Kas, atau Fintech.',

            'akun_internal.required' =>
                'Akun internal wajib dipilih.',

            'akun_internal.string' =>
                'Akun internal harus berupa teks.',

            'account_identifier.required' =>
                'Akun internal wajib dipilih.',

            'account_identifier.exists' =>
                'Akun internal tidak ditemukan di database untuk jenis akun yang dipilih.',

            'external_account_id.required' =>
                'External account ID wajib diisi.',

            'external_account_id.integer' =>
                'External account ID harus berupa angka bulat.',

            'external_account_id.min' =>
                'External account ID tidak boleh kurang dari 0.',

            'status_aktif.required' =>
                'Status aktif wajib diisi.',

            'status_aktif.boolean' =>
                'Status aktif hanya boleh bernilai 1 atau 0.',
        ]);

        if ($validator->fails()) {
            $this->saveFailedRow(
                $row,
                implode('; ', $validator->errors()->all())
            );

            return;
        }

        $accountableId = $accountType && $accountColumn
            ? $accountType::where($accountColumn, $accountIdentifier)->value('id')
            : null;

        if (! $accountableId) {
            $this->saveFailedRow(
                $row,
                'Akun internal tidak ditemukan di database untuk jenis akun yang dipilih.'
            );

            return;
        }

        try {
            DB::transaction(function () use ($row, $accountType, $accountableId) {
                ExternalAccountMapping::create([
                    'provider'            => trim((string) $row['provider']),
                    'accountable_type'    => $accountType,
                    'accountable_id'      => $accountableId,
                    'external_account_id' => (int) $row['external_account_id'],
                    'is_active'           => (bool) $row['status_aktif'],
                ]);

                DB::table('imports')
                    ->where('id', $this->importRecordId)
                    ->increment('successful_rows');

                DB::table('imports')
                    ->where('id', $this->importRecordId)
                    ->increment('processed_rows');
            });
        } catch (Throwable $e) {
            report($e);

            $this->saveFailedRow(
                $row,
                'Database Error: ' . $e->getMessage()
            );
        }
    }

    /**
     * Error dari Laravel Excel.
     */
    public function onError(Throwable $e): void
    {
        report($e);

        $this->saveFailedRow(
            [],
            'Excel Error: ' . $e->getMessage()
        );
    }

    public function chunkSize(): int
    {
        return 1000;
    }
}
