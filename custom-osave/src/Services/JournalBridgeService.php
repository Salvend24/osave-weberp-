<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\JurnalRepository;
use PDO;

/**
 * Posting jurnal berpasangan (double-entry balanced) ke jurnal_umum (osave_weberp_id)
 * sekaligus menjembatani (bridge) entri ke tabel gltrans milik webERP asli (osave_core).
 */
class JournalBridgeService
{
    // Pemetaan kode akun O!Save -> akun standar webERP Core (en_GB CoA)
    private const CORE_ACCOUNT_MAP = [
        '1101' => '1030', // Cash / Kas Toko
        '1102' => '1030', // Bank Pusat
        '1201' => '1460', // Inventory / Persediaan
        '1301' => '2200', // Input Tax
        '2101' => '2100', // Accounts Payable
        '2201' => '2200', // Output Tax
        '4101' => '4100', // Retail Sales
        '4102' => '4100', // B2B Sales
        '4201' => '4900', // Sales Returns / Discounts
        '5101' => '5000', // Cost of Goods Sold
        '5201' => '5600', // Waste / Shrinkage
        '5301' => '7020', // Support Salaries & Wages (Beban Gaji Operasional)
    ];

    public function __construct(
        private JurnalRepository $jurnalRepo,
        private ?PDO $dbCore = null
    ) {}

    /**
     * @param array<int, array{kode_akun:string, debit:float, kredit:float, keterangan:string}> $lines
     */
    public function postBalanced(int $branchId, string $jenisRef, int $idRef, array $lines): void
    {
        $totalDebit  = 0.0;
        $totalKredit = 0.0;
        foreach ($lines as $line) {
            $totalDebit  += round((float)$line['debit'], 2);
            $totalKredit += round((float)$line['kredit'], 2);
        }

        if (abs($totalDebit - $totalKredit) > 0.01 || $totalDebit <= 0) {
            throw new \RuntimeException(
                "Jurnal tidak seimbang! Debit={$totalDebit}, Kredit={$totalKredit}"
            );
        }

        foreach ($lines as $line) {
            $this->jurnalRepo->insertJournalLine([
                'id_cabang'  => $branchId,
                'jenis_ref'  => $jenisRef,
                'id_ref'     => $idRef,
                'kode_akun'  => $line['kode_akun'],
                'keterangan' => $line['keterangan'],
                'debit'      => round((float)$line['debit'], 2),
                'kredit'     => round((float)$line['kredit'], 2),
            ]);
        }

        // Mirror non-blocking ke tabel gltrans milik webERP asli (osave_core)
        $this->mirrorToWebErpCore($jenisRef, $idRef, $lines);
    }

    private function mirrorToWebErpCore(string $jenisRef, int $idRef, array $lines): void
    {
        if (!$this->dbCore instanceof PDO) {
            return;
        }
        try {
            // Cari periodno webERP yang sesuai dengan tanggal hari ini (contoh: December 2026 = periodno 0)
            $stmtPer = $this->dbCore->query("
                SELECT periodno FROM periods
                WHERE lastdate_in_period >= CURDATE()
                ORDER BY lastdate_in_period ASC
                LIMIT 1
            ");
            $periodRow = $stmtPer->fetch();
            $periodNo  = $periodRow ? (int)$periodRow['periodno'] : 0;

            $today = date('Y-m-d');
            $stmt = $this->dbCore->prepare("
                INSERT INTO gltrans (type, typeno, chequeno, trandate, periodno, account, narrative, amount, jobref)
                VALUES (0, :typeno, 0, :trandate, :periodno, :account, :narrative, :amount, '')
            ");
            $stmtTag = $this->dbCore->prepare("INSERT IGNORE INTO gltags (counterindex, tagref) VALUES (:idx, 0)");

            foreach ($lines as $line) {
                $coreAcc = self::CORE_ACCOUNT_MAP[$line['kode_akun']] ?? '1030';
                $exists  = $this->dbCore->prepare("SELECT 1 FROM chartmaster WHERE accountcode = ?");
                $exists->execute([$coreAcc]);
                if (!$exists->fetchColumn()) {
                    continue;
                }
                $amount = round((float)$line['debit'] - (float)$line['kredit'], 2);
                $stmt->execute([
                    ':typeno'    => $idRef,
                    ':trandate'  => $today,
                    ':periodno'  => $periodNo,
                    ':account'   => $coreAcc,
                    ':narrative' => "[O!Save {$jenisRef}] " . mb_substr($line['keterangan'], 0, 160),
                    ':amount'    => $amount,
                ]);
                $glIdx = (int)$this->dbCore->lastInsertId();
                if ($glIdx > 0) {
                    $stmtTag->execute([':idx' => $glIdx]);
                }
            }
        } catch (\Throwable $e) {
            error_log('[JournalBridgeService->osave_core] ' . $e->getMessage());
        }
    }
}
