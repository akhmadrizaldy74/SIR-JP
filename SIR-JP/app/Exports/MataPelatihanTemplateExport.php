<?php

namespace App\Exports;

use App\Models\Pelatihan;
use App\Models\TahunKurikulum;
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

class MataPelatihanTemplateExport implements FromArray, WithHeadings, WithStyles, WithTitle, WithEvents
{
    protected array $tahuns;
    protected array $pelatihans;

    public function __construct()
    {
        $this->tahuns = TahunKurikulum::where('status', true)
            ->orderBy('tahun', 'desc')
            ->pluck('tahun')
            ->map(fn ($t) => (string) $t)
            ->values()
            ->toArray();

        if (empty($this->tahuns)) {
            $this->tahuns = [(string) date('Y')];
        }

        $this->pelatihans = Pelatihan::orderBy('nama_pelatihan', 'asc')
            ->pluck('nama_pelatihan')
            ->map(fn ($p) => (string) $p)
            ->values()
            ->toArray();

        if (empty($this->pelatihans)) {
            $this->pelatihans = ['Contoh Pelatihan'];
        }
    }

    public function title(): string
    {
        return 'Template Mata Pelatihan';
    }

    public function headings(): array
    {
        return [
            'Tahun',
            'Nama Pelatihan',
            'Mata Pelatihan',
            'JP',
        ];
    }

    public function array(): array
    {
        $contohTahun = $this->tahuns[0];
        $contohPelatihan = $this->pelatihans[0];

        return [
            [$contohTahun, $contohPelatihan, 'Algoritma', 3],
            ['', '', 'Teknik Komputer', 4],
            ['', '', 'Bahasa Asing', 5],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '0F172A']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FDE047'],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->getStyle('A1:D4')->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '94A3B8'],
                ],
            ],
        ]);

        $sheet->setCellValue('F1', 'PANDUAN PENGISIAN TEMPLATE');
        $sheet->setCellValue('F2', '1. Pilih Tahun & Nama Pelatihan lewat dropdown pada baris pertama setiap pelatihan.');
        $sheet->setCellValue('F3', '2. Untuk mata pelatihan berikutnya di pelatihan yang sama, Tahun & Nama Pelatihan boleh dikosongkan.');
        $sheet->setCellValue('F4', '3. Kolom JP diisi angka (contoh: 2, 3, 4).');
        $sheet->setCellValue('F5', '4. Daftar dropdown otomatis mengikuti Master Data Tahun Kurikulum & Nama Pelatihan.');

        $sheet->getStyle('F1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E3A8A']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'DBEAFE'],
            ],
        ]);
        $sheet->getStyle('F2:F5')->getFont()->setSize(9)->getColor()->setRGB('475569');

        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $mainSheet = $event->sheet->getDelegate();
                $spreadsheet = $mainSheet->getParent();

                // Sheet referensi tersembunyi yang selalu berisi data Master Data terbaru
                $refSheet = $spreadsheet->createSheet();
                $refSheet->setTitle('Referensi');
                $refSheet->setCellValue('A1', 'Tahun');
                $refSheet->setCellValue('B1', 'Nama Pelatihan');

                foreach ($this->tahuns as $idx => $tahun) {
                    $refSheet->setCellValue('A' . ($idx + 2), $tahun);
                }

                foreach ($this->pelatihans as $idx => $namaPelatihan) {
                    $refSheet->setCellValue('B' . ($idx + 2), $namaPelatihan);
                }

                $refSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

                $tahunEndRow = count($this->tahuns) + 1;
                $pelatihanEndRow = count($this->pelatihans) + 1;

                // Terapkan dropdown Data Validation pada baris 2 s/d 200
                for ($row = 2; $row <= 200; $row++) {
                    $tahunValidation = $mainSheet->getCell("A{$row}")->getDataValidation();
                    $tahunValidation->setType(DataValidation::TYPE_LIST);
                    $tahunValidation->setErrorStyle(DataValidation::STYLE_WARNING);
                    $tahunValidation->setAllowBlank(true);
                    $tahunValidation->setShowInputMessage(true);
                    $tahunValidation->setShowErrorMessage(true);
                    $tahunValidation->setShowDropDown(true);
                    $tahunValidation->setErrorTitle('Tahun Tidak Ditemukan');
                    $tahunValidation->setError('Pilih Tahun Kurikulum dari daftar dropdown.');
                    $tahunValidation->setFormula1("=Referensi!\$A\$2:\$A\${$tahunEndRow}");

                    $pelatihanValidation = $mainSheet->getCell("B{$row}")->getDataValidation();
                    $pelatihanValidation->setType(DataValidation::TYPE_LIST);
                    $pelatihanValidation->setErrorStyle(DataValidation::STYLE_WARNING);
                    $pelatihanValidation->setAllowBlank(true);
                    $pelatihanValidation->setShowInputMessage(true);
                    $pelatihanValidation->setShowErrorMessage(true);
                    $pelatihanValidation->setShowDropDown(true);
                    $pelatihanValidation->setErrorTitle('Pelatihan Tidak Ditemukan');
                    $pelatihanValidation->setError('Pilih Nama Pelatihan dari daftar dropdown.');
                    $pelatihanValidation->setFormula1("=Referensi!\$B\$2:\$B\${$pelatihanEndRow}");
                }

                // Lebar kolom yang lega agar teks panjang tetap terbaca jelas tanpa perlu atur ulang manual
                $mainSheet->getColumnDimension('A')->setWidth(12);
                $mainSheet->getColumnDimension('B')->setWidth(42);
                $mainSheet->getColumnDimension('C')->setWidth(55);
                $mainSheet->getColumnDimension('D')->setWidth(10);
                $mainSheet->getColumnDimension('F')->setWidth(65);
                $mainSheet->getStyle('B2:C200')->getAlignment()->setWrapText(true);

                // Pastikan sheet aktif kembali ke sheet utama
                $spreadsheet->setActiveSheetIndex(0);
            },
        ];
    }
}
