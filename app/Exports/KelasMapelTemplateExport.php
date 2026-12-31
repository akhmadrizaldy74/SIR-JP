<?php

namespace App\Exports;

use App\Models\Pelatihan;
use App\Models\Widyaiswara;
use App\Models\Narasumber;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KelasMapelTemplateExport implements FromArray, WithHeadings, WithStyles, WithTitle, WithEvents
{
    protected array $pelatihans;
    protected array $pengajars;

    public function __construct()
    {
        $this->pelatihans = Pelatihan::orderBy('nama_pelatihan', 'asc')
            ->pluck('nama_pelatihan')
            ->map(fn ($p) => (string) $p)
            ->values()
            ->toArray();
        if (empty($this->pelatihans)) {
            $this->pelatihans = ['Pelatihan Instruktur'];
        }

        $wis = Widyaiswara::orderBy('nama_lengkap', 'asc')->pluck('nama_lengkap')->map(fn ($n) => (string) $n)->toArray();
        $nss = Narasumber::orderBy('nama_lengkap', 'asc')->pluck('nama_lengkap')->map(fn ($n) => (string) $n)->toArray();
        $this->pengajars = array_values(array_unique(array_merge($wis, $nss)));
        if (empty($this->pengajars)) {
            $this->pengajars = ['Contoh Pengajar'];
        }
    }

    public function title(): string
    {
        return 'Template Kelas & Pengajar';
    }

    public function headings(): array
    {
        return [
            'Pelatihan',
            'Angkatan',
            'Mata Pelatihan',
            'Nama Kelas',
            'JP',
            'Kurikulum',
            'Tanggal Mulai',
            'Tanggal Selesai',
            'Jam',
            'Ruangan',
            'Penyelenggara',
            'Nama Pengajar',
            'Peran',
        ];
    }

    public function array(): array
    {
        return [
            [
                $this->pelatihans[0],
                'Angkatan I',
                'Metodologi Pembelajaran',
                'Kelas A',
                4,
                date('Y'),
                date('Y-m-d'),
                date('Y-m-d'),
                '08:00 - 11:00',
                'Ruang Kelas 1',
                'Penyelenggara Diklat',
                $this->pengajars[0],
                'fasilitator',
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('A1:M1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '0F172A']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FDE047'],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->getStyle('A1:M2')->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '94A3B8'],
                ],
            ],
        ]);

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $mainSheet = $event->sheet->getDelegate();
                $spreadsheet = $mainSheet->getParent();

                $refSheet = $spreadsheet->createSheet();
                $refSheet->setTitle('Referensi');
                $refSheet->setCellValue('A1', 'Pelatihan');
                $refSheet->setCellValue('B1', 'Pengajar');
                $refSheet->setCellValue('C1', 'Peran');

                foreach ($this->pelatihans as $i => $val) {
                    $refSheet->setCellValue('A' . ($i + 2), $val);
                }
                foreach ($this->pengajars as $i => $val) {
                    $refSheet->setCellValue('B' . ($i + 2), $val);
                }
                foreach (['widyaiswara', 'narasumber', 'fasilitator', 'coach', 'mentor', 'evaluator'] as $i => $val) {
                    $refSheet->setCellValue('C' . ($i + 2), $val);
                }
                $refSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

                $pelEnd = count($this->pelatihans) + 1;
                $pengEnd = count($this->pengajars) + 1;

                for ($row = 2; $row <= 200; $row++) {
                    $vPel = $mainSheet->getCell("A{$row}")->getDataValidation();
                    $vPel->setType(DataValidation::TYPE_LIST);
                    $vPel->setAllowBlank(true);
                    $vPel->setShowDropDown(true);
                    $vPel->setFormula1("=Referensi!\$A\$2:\$A\${$pelEnd}");

                    $vPeng = $mainSheet->getCell("L{$row}")->getDataValidation();
                    $vPeng->setType(DataValidation::TYPE_LIST);
                    $vPeng->setAllowBlank(true);
                    $vPeng->setShowDropDown(true);
                    $vPeng->setFormula1("=Referensi!\$B\$2:\$B\${$pengEnd}");

                    $vPeran = $mainSheet->getCell("M{$row}")->getDataValidation();
                    $vPeran->setType(DataValidation::TYPE_LIST);
                    $vPeran->setAllowBlank(true);
                    $vPeran->setShowDropDown(true);
                    $vPeran->setFormula1("=Referensi!\$C\$2:\$C\$7");
                }
            },
        ];
    }
}
