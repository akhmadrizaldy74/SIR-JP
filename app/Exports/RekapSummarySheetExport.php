<?php

namespace App\Exports;

use App\Models\Pengaturan;
use App\Models\RekapVerifikasi;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class RekapSummarySheetExport implements WithEvents, WithTitle
{
    protected Collection $rekap;
    protected int $bulan;
    protected int $tahun;
    protected string $namaBulan;
    protected float $minimumJp;

    public function __construct(Collection $rekap, int $bulan, int $tahun, string $namaBulan, float $minimumJp)
    {
        $this->rekap = $rekap;
        $this->bulan = $bulan;
        $this->tahun = $tahun;
        $this->namaBulan = $namaBulan;
        $this->minimumJp = $minimumJp;
    }

    public function title(): string
    {
        return 'REKAPITULASI';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->setShowGridLines(true);

                // Default Font
                $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

                // Column Widths
                $widths = [
                    'A' => 6,   // No.
                    'B' => 32,  // Nama Widyaiswara
                    'C' => 22,  // NIP
                    'D' => 28,  // Jabatan
                    'E' => 14,  // Tatap Muka (A)
                    'F' => 14,  // Konversi (B)
                    'G' => 15,  // Total (A + B)
                    'H' => 15,  // JP Dibayarkan
                    'I' => 15,  // Kekurangan JP
                    'J' => 15,  // Kelebihan JP
                    'K' => 18,  // Status Pencapaian
                    'L' => 28,  // Status Pembayaran (Lebih/Kurang)
                ];
                foreach ($widths as $col => $w) {
                    $sheet->getColumnDimension($col)->setWidth($w);
                }

                // Row 1: Instansi
                $instansi = Pengaturan::get('instansi_nama', 'Pusat Pengembangan Sumber Daya Manusia');
                $instansiSub = Pengaturan::get('instansi_sub', 'Ketenagakerjaan');
                $fullInstansi = strtoupper($instansi . ' ' . $instansiSub);
                $sheet->setCellValue('A1', $fullInstansi);
                $sheet->mergeCells('A1:L1');
                $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(1)->setRowHeight(22);

                // Row 2: Title
                $sheet->setCellValue('A2', 'REKAPITULASI JAM PELAJARAN (JP) SELURUH WIDYAISWARA');
                $sheet->mergeCells('A2:L2');
                $sheet->getStyle('A2')->getFont()->setSize(12)->setBold(true);
                $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(2)->setRowHeight(20);

                // Row 3: Periode & Target
                $sheet->setCellValue('A3', 'Periode: ' . strtoupper($this->namaBulan) . ' ' . $this->tahun . ' — Batas Minimum Wajib: ' . (int) $this->minimumJp . ' JP');
                $sheet->mergeCells('A3:L3');
                $sheet->getStyle('A3')->getFont()->setSize(10)->setItalic(true);
                $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(3)->setRowHeight(18);

                // Row 5: Table Headers
                $headers = [
                    'A' => 'No.',
                    'B' => 'Nama Widyaiswara',
                    'C' => 'NIP',
                    'D' => 'Jabatan',
                    'E' => 'Tatap Muka (A)',
                    'F' => 'Konversi (B)',
                    'G' => 'Total (A + B)',
                    'H' => 'JP Dibayarkan',
                    'I' => 'Kekurangan JP',
                    'J' => 'Kelebihan JP',
                    'K' => 'Status Pencapaian',
                    'L' => 'Status Pembayaran',
                ];
                $sheet->getRowDimension(5)->setRowHeight(28);
                foreach ($headers as $col => $title) {
                    $sheet->setCellValue($col . '5', $title);
                }

                $headerStyle = [
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '183B65'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN],
                    ],
                ];
                $sheet->getStyle('A5:L5')->applyFromArray($headerStyle);

                $verifikasis = RekapVerifikasi::where('bulan', $this->bulan)
                    ->where('tahun', $this->tahun)
                    ->get()
                    ->keyBy('widyaiswara_id');

                $thinBorders = [
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN],
                    ],
                ];

                $currentRow = 6;
                foreach ($this->rekap as $idx => $r) {
                    $sheet->getRowDimension($currentRow)->setRowHeight(20);

                    $kekurangan = ($r['kekurangan_jp'] ?? 0) > 0 ? (float) $r['kekurangan_jp'] : 0;
                    $kelebihan = ($r['kelebihan_jp'] ?? 0) > 0 ? (float) $r['kelebihan_jp'] : 0;
                    $verif = $verifikasis->get($r['id'] ?? null);
                    $payBase = $verif?->status_pembayaran ?? 'Belum Terbayarkan';

                    if ($payBase === 'Sudah Dibayarkan') {
                        $statusPembayaran = $kelebihan > 0
                            ? "Sudah Dibayarkan (Lebih {$kelebihan} JP)"
                            : ($kekurangan > 0 ? "Dibayarkan Sebagian (Kurang {$kekurangan} JP)" : 'Sudah Dibayarkan (Sesuai)');
                    } else {
                        $statusPembayaran = $kekurangan > 0
                            ? "Belum Terbayarkan (Kurang {$kekurangan} JP)"
                            : ($kelebihan > 0 ? "Siap Dibayarkan (Lebih {$kelebihan} JP)" : 'Belum Terbayarkan');
                    }

                    $sheet->setCellValue("A$currentRow", $idx + 1);
                    $sheet->setCellValue("B$currentRow", $r['nama_gelar'] ?? $r['nama_lengkap']);
                    $sheet->setCellValue("C$currentRow", $r['nip'] ?? '-');
                    $sheet->setCellValue("D$currentRow", $r['jabatan'] ?? '-');
                    $sheet->setCellValue("E$currentRow", $r['total_a'] ?? 0);
                    $sheet->setCellValue("F$currentRow", $r['total_b'] ?? 0);
                    $sheet->setCellValue("G$currentRow", $r['total_ab'] ?? 0);
                    $sheet->setCellValue("H$currentRow", $r['total_dibayarkan'] ?? 0);
                    $sheet->setCellValue("I$currentRow", $kekurangan);
                    $sheet->setCellValue("J$currentRow", $kelebihan);
                    $sheet->setCellValue("K$currentRow", $r['status_pencapaian'] ?? '-');
                    $sheet->setCellValue("L$currentRow", $statusPembayaran);

                    $sheet->getStyle("A$currentRow:L$currentRow")->applyFromArray($thinBorders);

                    // Alignments
                    $sheet->getStyle("A$currentRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("C$currentRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("E$currentRow:L$currentRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Bold on Total AB
                    $sheet->getStyle("G$currentRow")->getFont()->setBold(true);

                    // Color on Kekurangan JP
                    if ($kekurangan > 0) {
                        $sheet->getStyle("I$currentRow")->getFont()->getColor()->setRGB('DC2626');
                    } else {
                        $sheet->getStyle("I$currentRow")->getFont()->getColor()->setRGB('16A34A');
                    }

                    // Color on Kelebihan JP
                    if ($kelebihan > 0) {
                        $sheet->getStyle("J$currentRow")->getFont()->getColor()->setRGB('2563EB');
                    }

                    // Color on Status Pembayaran
                    if ($payBase === 'Sudah Dibayarkan') {
                        $sheet->getStyle("L$currentRow")->getFont()->getColor()->setRGB('16A34A');
                    } else {
                        $sheet->getStyle("L$currentRow")->getFont()->getColor()->setRGB($kekurangan > 0 ? 'DC2626' : '64748B');
                    }

                    $currentRow++;
                }

                // Summary Row
                $rowSummary = $currentRow;
                $sheet->getRowDimension($rowSummary)->setRowHeight(22);
                $sheet->mergeCells("A$rowSummary:D$rowSummary");
                $sheet->setCellValue("A$rowSummary", 'TOTAL KESELURUHAN');
                $sheet->getStyle("A$rowSummary")->getFont()->setBold(true);
                $sheet->getStyle("A$rowSummary")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $lastDataRow = $currentRow - 1;
                $sheet->setCellValue("E$rowSummary", "=SUM(E6:E$lastDataRow)");
                $sheet->setCellValue("F$rowSummary", "=SUM(F6:F$lastDataRow)");
                $sheet->setCellValue("G$rowSummary", "=SUM(G6:G$lastDataRow)");
                $sheet->setCellValue("H$rowSummary", "=SUM(H6:H$lastDataRow)");
                $sheet->setCellValue("I$rowSummary", "=SUM(I6:I$lastDataRow)");
                $sheet->setCellValue("J$rowSummary", "=SUM(J6:J$lastDataRow)");

                $sheet->getStyle("A$rowSummary:L$rowSummary")->applyFromArray($thinBorders);
                $sheet->getStyle("E$rowSummary:J$rowSummary")->getFont()->setBold(true);
                $sheet->getStyle("E$rowSummary:J$rowSummary")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $currentRow++;

                // Signature
                $sigRow = $currentRow + 2;
                $kota = Pengaturan::get('pimpinan_kota', 'Jakarta');
                $sheet->mergeCells("I$sigRow:L$sigRow");
                $sheet->setCellValue("I$sigRow", "$kota, " . date('j') . " " . $this->namaBulan . " " . $this->tahun);
                $sheet->getStyle("I$sigRow")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sigRow2 = $sigRow + 1;
                $sheet->mergeCells("I$sigRow2:L$sigRow2");
                $sheet->setCellValue("I$sigRow2", "Kepala " . $instansi);
                $sheet->getStyle("I$sigRow2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sigRow3 = $sigRow + 2;
                $sheet->mergeCells("I$sigRow3:L$sigRow3");
                $sheet->setCellValue("I$sigRow3", $instansiSub);
                $sheet->getStyle("I$sigRow3")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sigRowName = $sigRow + 7;
                $sheet->mergeCells("I$sigRowName:L$sigRowName");
                $pimpinanNama = Pengaturan::get('pimpinan_nama', 'Dr. Narsih, S.Pd., M.M.');
                $sheet->setCellValue("I$sigRowName", $pimpinanNama);
                $sheet->getStyle("I$sigRowName")->getFont()->setBold(true)->setUnderline(true);
                $sheet->getStyle("I$sigRowName")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sigRowNip = $sigRow + 8;
                $sheet->mergeCells("I$sigRowNip:L$sigRowNip");
                $pimpinanNip = Pengaturan::get('pimpinan_nip', '197202111998032002');
                $sheet->setCellValue("I$sigRowNip", "NIP. " . $pimpinanNip);
                $sheet->getStyle("I$sigRowNip")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            },
        ];
    }
}
