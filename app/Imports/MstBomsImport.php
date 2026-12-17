<?php

namespace App\Imports;

use App\Models\MstBom;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Illuminate\Support\Collection;

class MstBomsImport implements ToCollection, WithHeadingRow, WithValidation, SkipsEmptyRows, SkipsOnFailure
{
    use SkipsFailures;

    private $imported = 0;
    private $duplicates = 0;

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $attributes = [
                'dest' => trim((string) $row['destination']),
                'model' => trim((string) $row['model']),
                'bq' => (int) $row['bq'],
                'raw_material' => trim((string) $row['raw_material']),
                'after_press' => trim((string) $row['after_press']),
                'after_welding' => trim((string) $row['after_welding']),
                'finish_good' => trim((string) $row['after_welding']),
            ];

            $bom = MstBom::firstOrCreate($attributes);
            if ($bom->wasRecentlyCreated) {
                $this->imported++;
            } else {
                $this->duplicates++;
            }
        }
    }

    public function prepareForValidation($data, $index)
    {
        if (!array_key_exists('bq', $data) && array_key_exists('b_q', $data)) {
            $data['bq'] = $data['b_q'];
        }

        return $data;
    }

    public function rules(): array
    {
        return [
            'destination' => ['nullable', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:255'],
            'bq' => ['required', 'integer', 'min:1'],
            'raw_material' => ['required', 'string', 'max:255'],
            'after_press' => ['required', 'string', 'max:255'],
            'after_welding' => ['required', 'string', 'max:255'],
        ];
    }

    public function customValidationAttributes(): array
    {
        return [
            'destination' => 'Destination',
            'model' => 'Model',
            'bq' => 'BQ',
            'raw_material' => 'Raw Material',
            'after_press' => 'After Press',
            'after_welding' => 'After Welding',
        ];
    }

    public function importedCount(): int
    {
        return $this->imported;
    }

    public function duplicateCount(): int
    {
        return $this->duplicates;
    }
}

