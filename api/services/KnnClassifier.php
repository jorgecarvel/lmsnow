<?php
// ============================================================
// LMSNow - KNN Incident Classifier
// Classifies incidents by category using K-Nearest Neighbours.
//
// Feature vector:
//   - severity (normalized 0..1)
//   - has_mitre (0/1)
//   - source one-hot (manual, wazuh, moodle, python_agent)
//   - 40 security keyword presence flags from title+description
//
// Training data: human-validated incidents (confirmed/reclassified).
// Falls back to all categorised incidents when no validated data exists.
// ============================================================

require_once __DIR__ . '/../config/database.php';

class KnnClassifier
{
    private const K = 5;

    private const KEYWORDS = [
        'brute', 'force', 'login', 'password', 'auth', 'credential',
        'sql', 'injection', 'xss', 'csrf', 'rce', 'lfi', 'rfi', 'command',
        'malware', 'virus', 'ransomware', 'trojan', 'backdoor', 'rootkit',
        'phishing', 'spam', 'social', 'engineering',
        'scan', 'port', 'nmap', 'recon', 'reconnaissance', 'enumeration',
        'ddos', 'dos', 'flood', 'amplification',
        'exfil', 'exfiltration', 'leak', 'dump', 'exfiltrate',
        'privilege', 'escalation', 'admin', 'root', 'sudo',
        'lateral', 'movement', 'pivot',
        'persistence', 'cron', 'scheduled', 'startup',
        'hash', 'crack', 'token', 'session', 'cookie',
        'unauthorized', 'access', 'anomaly', 'suspicious',
        'moodle', 'course', 'grade', 'quiz', 'enrol', 'user',
    ];

    private array $training;
    private int   $k;

    public function __construct(int $k = self::K)
    {
        $this->k = $k;
        $this->loadTraining();
    }

    // ---- Public API -----------------------------------------------

    public function getTrainingCount(): int
    {
        return count($this->training);
    }

    /**
     * Classify a single incident row (must contain id, title, description,
     * severity, source, mitre_technique).
     *
     * Returns: ['category'=>string|null, 'confidence'=>float, 'k'=>int,
     *           'training_size'=>int, 'neighbors'=>array]
     */
    public function classify(array $incident): array
    {
        $empty = ['category' => null, 'confidence' => 0.0,
                  'k' => $this->k, 'training_size' => count($this->training), 'neighbors' => []];

        if (empty($this->training)) return $empty;

        $vec = $this->featurize($incident);
        $k   = min($this->k, count($this->training));

        $distances = [];
        foreach ($this->training as $t) {
            if ((int)$t['id'] === (int)($incident['id'] ?? -1)) continue;
            $distances[] = [
                'd'   => $this->euclidean($vec, $this->featurize($t)),
                'cat' => $t['category'],
                'id'  => (int)$t['id'],
            ];
        }

        if (empty($distances)) return $empty;

        usort($distances, fn($a, $b) => $a['d'] <=> $b['d']);
        $neighbors = array_slice($distances, 0, $k);

        // Weighted majority vote: closer neighbors get more weight (1 / (d + ε))
        $votes = [];
        foreach ($neighbors as $n) {
            $w = 1.0 / ($n['d'] + 1e-6);
            $votes[$n['cat']] = ($votes[$n['cat']] ?? 0.0) + $w;
        }
        arsort($votes);

        $predicted  = (string)array_key_first($votes);
        $total      = array_sum($votes);
        $confidence = $total > 0 ? ($votes[$predicted] / $total) : 0.0;

        return [
            'category'      => $predicted,
            'confidence'    => round((float)$confidence, 3),
            'k'             => $k,
            'training_size' => count($this->training),
            'neighbors'     => array_slice($neighbors, 0, 3), // top-3 in response
        ];
    }

    // ---- Private helpers ------------------------------------------

    private function loadTraining(): void
    {
        // Prefer human-validated incidents as training set
        $sql = "SELECT id, title, description, severity, source, mitre_technique, category
                FROM incidents
                WHERE category IS NOT NULL AND category != ''
                  AND knn_status IN ('confirmed','reclassified')";

        $rows = Database::query($sql)->fetchAll();

        // Cold-start fallback: use any categorised incident
        if (empty($rows)) {
            $rows = Database::query(
                "SELECT id, title, description, severity, source, mitre_technique, category
                 FROM incidents
                 WHERE category IS NOT NULL AND category != ''"
            )->fetchAll();
        }

        $this->training = $rows;
    }

    /**
     * Build a normalised feature vector from an incident row.
     * All values are in [0, 1] so Euclidean distance is meaningful.
     */
    private function featurize(array $row): array
    {
        static $sevMap = [
            'critical' => 1.0, 'high' => 0.75, 'medium' => 0.5,
            'low'      => 0.25, 'info' => 0.0,
        ];

        $src = $row['source'] ?? 'manual';

        $f = [
            'severity'         => $sevMap[$row['severity'] ?? 'medium'] ?? 0.5,
            'has_mitre'        => empty($row['mitre_technique']) ? 0.0 : 1.0,
            'src_manual'       => $src === 'manual'       ? 1.0 : 0.0,
            'src_wazuh'        => $src === 'wazuh'        ? 1.0 : 0.0,
            'src_moodle'       => $src === 'moodle'       ? 1.0 : 0.0,
            'src_python_agent' => $src === 'python_agent' ? 1.0 : 0.0,
        ];

        $text = mb_strtolower(($row['title'] ?? '') . ' ' . ($row['description'] ?? ''));
        foreach (self::KEYWORDS as $kw) {
            $f['kw_' . $kw] = str_contains($text, $kw) ? 1.0 : 0.0;
        }

        return $f;
    }

    private function euclidean(array $a, array $b): float
    {
        $sum = 0.0;
        foreach ($a as $k => $v) {
            $d = $v - ($b[$k] ?? 0.0);
            $sum += $d * $d;
        }
        return sqrt($sum);
    }
}
