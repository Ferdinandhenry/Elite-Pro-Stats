<?php
require __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('resolveAsset')) {
    function resolveAsset(array $folders, array $names): string {
        $exts = ['jpg', 'jpeg', 'png', 'webp', 'avif', 'JPG', 'JPEG', 'PNG', 'WEBP', 'AVIF'];
        foreach ($folders as $folder) {
            $dir = trim($folder, '/');
            foreach ($names as $name) {
                $clean = trim($name);
                foreach ($exts as $ext) {
                    $rel = "{$dir}/{$clean}.{$ext}";
                    if (file_exists(__DIR__ . '/' . $rel)) {
                        return $rel;
                    }
                }
            }
        }
        return '';
    }
}

if (!function_exists('getTeamLogoPath')) {
    function getTeamLogoPath(string $teamCode): string {
        $code = strtolower(trim($teamCode));
        $aliasMap = [
            'dwu' => ['logo dewa', 'dewa', 'dwu'],
            'cls' => ['logo bbm', 'bbm', 'cls'],
            'goj' => ['logo go jkt', 'go jkt', 'goj'],
            'htj' => ['logo hangtuah', 'hangtuah', 'htj'],
            'mvp' => ['logo mvp', 'mvp'],
            'swb' => ['logo satya wacana', 'satya wacana', 'swb'],
        ];
        $candidates = $aliasMap[$code] ?? [$code];
        return resolveAsset(['assets/logo', 'assets/logos'], $candidates);
    }
}

if (!isset($_SESSION['epc_tickets']) || !is_array($_SESSION['epc_tickets'])) {
    $_SESSION['epc_tickets'] = [];
}

$ticketCategories = [
    'REGULER' => [
        'label' => 'Tribun Reguler',
        'zone'  => 'ZONE C • UPPER STAND',
        'price' => 75000,
        'seats' => '48 Kursi Tersedia',
        'perk'  => 'Akses tribun utama & fan plaza',
    ],
    'LOWER_BOWL' => [
        'label' => 'Lower Bowl',
        'zone'  => 'ZONE B • MID TIER',
        'price' => 125000,
        'seats' => '24 Kursi Tersedia',
        'perk'  => 'Sudut pandang tengah lapangan & fast-lane gate',
    ],
    'COURTSIDE' => [
        'label' => 'Courtside VIP',
        'zone'  => 'ZONE A • FLOOR VIP',
        'price' => 220000,
        'seats' => '8 Kursi Tersedia',
        'perk'  => 'Baris depan sisi lapangan, lounge & lanyard eksklusif',
    ],
];

$vaBankPrefixes = [
    'VA_BCA'     => ['bank' => 'BCA Virtual Account',     'prefix' => '88026'],
    'VA_MANDIRI' => ['bank' => 'Mandiri Virtual Account', 'prefix' => '88608'],
    'VA_BRI'     => ['bank' => 'BRI Virtual Account',     'prefix' => '26215'],
];

// Ambil data tim dari DB untuk pemetaan ID & warna
$teamsByCode = [];
foreach ($pdo->query("SELECT team_id, team_code, team_name, primary_color FROM teams")->fetchAll() as $tRow) {
    $teamsByCode[strtoupper((string)$tRow['team_code'])] = $tRow;
}

// Ambil jadwal dari DB bila ada, lalu susun rangkaian Playoff Best-of-3
$rawDbMatches = $pdo->query("
    SELECT m.match_id, m.match_date, m.match_status, m.home_score, m.away_score,
           v.venue_name,
           ht.team_code AS home_code, ht.team_name AS home_name, ht.primary_color AS home_color,
           at.team_code AS away_code, at.team_name AS away_name, at.primary_color AS away_color
    FROM matches m
    LEFT JOIN venues v ON m.venue_id = v.venue_id
    JOIN teams ht ON m.home_team_id = ht.team_id
    JOIN teams at ON m.away_team_id = at.team_id
    ORDER BY m.match_id ASC
")->fetchAll();

// Rangkaian Playoff Best-of-3 (Semifinal Game 1, Game 2, Game 3)
$playoffSeriesPlan = [
    [
        'match_id'     => !empty($rawDbMatches[0]['match_id']) ? (int)$rawDbMatches[0]['match_id'] : 1,
        'series_label' => 'SEMIFINAL • BEST OF 3 • GAME 1',
        'match_date'   => '2026-12-08 19:00:00',
        'match_status' => 'FINAL',
        'home_code'    => 'GOJ',
        'away_code'    => 'MVP',
        'home_score'   => 84,
        'away_score'   => 89,
        'venue_name'   => 'Dewa United Arena',
    ],
    [
        'match_id'     => !empty($rawDbMatches[1]['match_id']) ? (int)$rawDbMatches[1]['match_id'] : 2,
        'series_label' => 'SEMIFINAL • BEST OF 3 • GAME 1',
        'match_date'   => '2026-12-08 21:00:00',
        'match_status' => 'FINAL',
        'home_code'    => 'CLS',
        'away_code'    => 'DWU',
        'home_score'   => 79,
        'away_score'   => 86,
        'venue_name'   => 'Dewa United Arena',
    ],
    [
        'match_id'     => !empty($rawDbMatches[2]['match_id']) ? (int)$rawDbMatches[2]['match_id'] : 3,
        'series_label' => 'SEMIFINAL • BEST OF 3 • GAME 2',
        'match_date'   => '2026-12-10 19:00:00',
        'match_status' => 'SCHEDULED',
        'home_code'    => 'MVP',
        'away_code'    => 'GOJ',
        'home_score'   => 0,
        'away_score'   => 0,
        'venue_name'   => 'Dewa United Arena',
    ],
    [
        'match_id'     => !empty($rawDbMatches[3]['match_id']) ? (int)$rawDbMatches[3]['match_id'] : 4,
        'series_label' => 'SEMIFINAL • BEST OF 3 • GAME 2',
        'match_date'   => '2026-12-10 21:00:00',
        'match_status' => 'SCHEDULED',
        'home_code'    => 'DWU',
        'away_code'    => 'CLS',
        'home_score'   => 0,
        'away_score'   => 0,
        'venue_name'   => 'Dewa United Arena',
    ],
    [
        'match_id'     => !empty($rawDbMatches[4]['match_id']) ? (int)$rawDbMatches[4]['match_id'] : 5,
        'series_label' => 'SEMIFINAL • BEST OF 3 • GAME 3 (IF NEEDED)',
        'match_date'   => '2026-12-12 19:30:00',
        'match_status' => 'SCHEDULED',
        'home_code'    => 'GOJ',
        'away_code'    => 'MVP',
        'home_score'   => 0,
        'away_score'   => 0,
        'venue_name'   => 'Dewa United Arena',
    ],
    [
        'match_id'     => !empty($rawDbMatches[5]['match_id']) ? (int)$rawDbMatches[5]['match_id'] : 6,
        'series_label' => 'SEMIFINAL • BEST OF 3 • GAME 3 (IF NEEDED)',
        'match_date'   => '2026-12-12 21:30:00',
        'match_status' => 'SCHEDULED',
        'home_code'    => 'CLS',
        'away_code'    => 'DWU',
        'home_score'   => 0,
        'away_score'   => 0,
        'venue_name'   => 'Dewa United Arena',
    ],
];

$matches = [];
$matchLookup = [];
foreach ($playoffSeriesPlan as $ps) {
    $hc = strtoupper($ps['home_code']);
    $ac = strtoupper($ps['away_code']);
    $ht = $teamsByCode[$hc] ?? ['team_name' => $hc, 'primary_color' => '#1d4ed8'];
    $at = $teamsByCode[$ac] ?? ['team_name' => $ac, 'primary_color' => '#0f172a'];

    $item = [
        'match_id'     => (int)$ps['match_id'],
        'series_label' => $ps['series_label'],
        'match_date'   => $ps['match_date'],
        'match_status' => $ps['match_status'],
        'home_code'    => $hc,
        'home_name'    => $ht['team_name'],
        'home_color'   => $ht['primary_color'],
        'away_code'    => $ac,
        'away_name'    => $at['team_name'],
        'away_color'   => $at['primary_color'],
        'home_score'   => (int)$ps['home_score'],
        'away_score'   => (int)$ps['away_score'],
        'venue_name'   => $ps['venue_name'],
    ];
    $matches[] = $item;
    $matchLookup[(int)$item['match_id']] = $item;
}

$ticketError = '';
$activePayment = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment_code'])) {
    $payCode = trim((string)$_POST['confirm_payment_code']);
    foreach ($_SESSION['epc_tickets'] as &$tItem) {
        if (($tItem['code'] ?? '') === $payCode) {
            $tItem['payment_status'] = 'LUNAS';
            $activePayment = $tItem;
            break;
        }
    }
    unset($tItem);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_ticket'])) {
    $selMatchId = (int)($_POST['match_id'] ?? 0);
    $selCat     = strtoupper(trim((string)($_POST['ticket_category'] ?? 'REGULER')));
    $selQty     = max(1, min(10, (int)($_POST['ticket_qty'] ?? 1)));
    $payMethod  = strtoupper(trim((string)($_POST['payment_method'] ?? 'QRIS')));

    if (!isset($matchLookup[$selMatchId])) {
        $ticketError = 'Pertandingan yang dipilih tidak valid.';
    } elseif (!isset($ticketCategories[$selCat])) {
        $ticketError = 'Kategori kursi tidak tersedia.';
    } else {
        $mChosen  = $matchLookup[$selMatchId];
        $catInfo  = $ticketCategories[$selCat];
        $unitPrice = (int)$catInfo['price'];
        $totalPay  = $unitPrice * $selQty;
        $orderCode = 'EPC-' . date('ymd') . '-' . strtoupper(substr(md5($selMatchId . microtime(true)), 0, 5));
        $seatCodes = [];
        $baseRow = ['A', 'B', 'C', 'D', 'E'][($selMatchId + $selQty) % 5];
        for ($s = 0; $s < $selQty; $s++) {
            $seatCodes[] = $baseRow . (10 + $s + ($selMatchId % 7));
        }

        $qrisPayload = "00020101021226620014ID.CO.EPC2026.WWW01189360099900012345670215{$orderCode}520479415303360540{$totalPay}5802ID5924ELITE PRO CHAMPIONSHIP6007JAKARTA6304";
        $vaNumber = '';
        $paymentLabel = 'QRIS Instan (GoPay / OVO / DANA / ShopeePay / M-Banking)';

        if ($payMethod !== 'QRIS') {
            $vaInfo = $vaBankPrefixes[$payMethod] ?? $vaBankPrefixes['VA_BCA'];
            $paymentLabel = $vaInfo['bank'];
            $randDigits = str_pad((string)random_int(1000000000, 9999999999), 10, '0', STR_PAD_LEFT);
            $vaNumber = $vaInfo['prefix'] . $randDigits;
        }

        $newOrder = [
            'code'           => $orderCode,
            'match_id'       => $selMatchId,
            'series_label'   => $mChosen['series_label'],
            'match_label'    => $mChosen['home_code'] . ' vs ' . $mChosen['away_code'],
            'match_full'     => $mChosen['home_name'] . ' vs ' . $mChosen['away_name'],
            'match_date_str' => !empty($mChosen['match_date']) ? date('D, d M Y • H:i', strtotime($mChosen['match_date'])) . ' WIB' : 'Playoff EPC 2026',
            'venue_name'     => $mChosen['venue_name'] ?: 'Dewa United Arena',
            'category_label' => $catInfo['label'],
            'zone_label'     => $catInfo['zone'],
            'seats_str'      => implode(', ', $seatCodes),
            'qty'            => $selQty,
            'unit_price'     => $unitPrice,
            'total_price'    => $totalPay,
            'payment_method' => $payMethod,
            'payment_label'  => $paymentLabel,
            'va_number'      => $vaNumber,
            'qris_payload'   => $qrisPayload,
            'payment_status' => 'MENUNGGU PEMBAYARAN',
            'created_at'     => date('d M Y H:i:s'),
        ];

        array_unshift($_SESSION['epc_tickets'], $newOrder);
        $_SESSION['epc_tickets'] = array_slice($_SESSION['epc_tickets'], 0, 10);
        $activePayment = $newOrder;
    }
}

// Default pilih pertandingan berikutnya (Game 2 Semifinal) agar mudah dipesan
$defaultMatchId = 0;
foreach ($matches as $m) {
    if (strtoupper((string)$m['match_status']) === 'SCHEDULED') {
        $defaultMatchId = (int)$m['match_id'];
        break;
    }
}
if ($defaultMatchId === 0 && !empty($matches)) {
    $defaultMatchId = (int)$matches[0]['match_id'];
}

require __DIR__ . '/header.php';
?>

<div class="container">
    <!-- BOX OFFICE & ARENA SEAT STUDIO -->
    <section class="epc-boxoffice-hero">
        <div class="epc-bo-head">
            <div>
                <span class="epc-bo-badge">PLAYOFF BEST-OF-3 • EPC ARENA BOX OFFICE 2026</span>
                <h1>Pesan Tiket Playoff Pertandingan</h1>
                <p>Pilih zona kursi stadion, atur jumlah tiket, lalu generate <strong>QRIS</strong> atau <strong>Virtual Account</strong> secara instan.</p>
            </div>
            <div class="epc-bo-arena-pill">
                <span>FORMAT SERI</span>
                <strong>Best-of-3 Playoff</strong>
            </div>
        </div>

        <?php if ($ticketError !== ''): ?>
            <div class="alert alert-error"><?= e($ticketError) ?></div>
        <?php endif; ?>

        <form method="POST" action="#payment-gateway-section" id="ticketOrderForm">
            <input type="hidden" name="order_ticket" value="1">
            <input type="hidden" name="ticket_category" id="hiddenCategoryInput" value="REGULER">

            <!-- PILIH ZONA KURSI INTERAKTIF -->
            <div class="epc-zone-grid" id="zoneSelectorGrid">
                <?php $zIdx = 0; foreach ($ticketCategories as $cKey => $cVal): ?>
                    <button type="button"
                            class="epc-zone-card <?= $zIdx === 0 ? 'is-selected' : '' ?>"
                            data-cat="<?= e($cKey) ?>"
                            data-price="<?= (int)$cVal['price'] ?>"
                            onclick="selectZoneCard(this)">
                        <div class="epc-zc-top">
                            <span class="epc-zc-zone"><?= e($cVal['zone']) ?></span>
                            <span class="epc-zc-seats"><?= e($cVal['seats']) ?></span>
                        </div>
                        <div class="epc-zc-title"><?= e($cVal['label']) ?></div>
                        <div class="epc-zc-perk"><?= e($cVal['perk']) ?></div>
                        <div class="epc-zc-price-row">
                            <span>Harga / Tiket</span>
                            <strong>Rp <?= number_format($cVal['price'], 0, ',', '.') ?></strong>
                        </div>
                    </button>
                <?php $zIdx++; endforeach; ?>
            </div>

            <!-- KONTROL PERTANDINGAN, JUMLAH & METODE BAYAR -->
            <div class="epc-control-dock">
                <div class="form-group">
                    <label for="selMatch">Pilih Seri Playoff</label>
                    <select name="match_id" id="selMatch" required>
                        <?php foreach ($matches as $m):
                            $mDateLabel = !empty($m['match_date']) ? date('d M • H:i', strtotime($m['match_date'])) . ' WIB' : 'Playoff 2026';
                        ?>
                            <option value="<?= (int)$m['match_id'] ?>" <?= ((int)$m['match_id'] === $defaultMatchId) ? 'selected' : '' ?>>
                                <?= e($m['series_label']) ?>: <?= e($m['home_code']) ?> vs <?= e($m['away_code']) ?> (<?= e($mDateLabel) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="selQty">Jumlah Tiket</label>
                    <select name="ticket_qty" id="selQty" onchange="recalcTicketTotal()">
                        <?php for ($q = 1; $q <= 10; $q++): ?>
                            <option value="<?= $q ?>"><?= $q ?> Tiket</option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="selPayment">Metode Pembayaran</label>
                    <select name="payment_method" id="selPayment">
                        <option value="QRIS">QRIS Instan (Scan QR / E-Wallet)</option>
                        <option value="VA_BCA">Virtual Account — BCA</option>
                        <option value="VA_MANDIRI">Virtual Account — Mandiri</option>
                        <option value="VA_BRI">Virtual Account — BRI</option>
                    </select>
                </div>

                <div class="epc-dock-checkout">
                    <div>
                        <small id="selectedZoneLabel">Tribun Reguler</small>
                        <strong id="ticketTotalDisplay">Rp 75.000</strong>
                    </div>
                    <button type="submit" class="btn btn-epc-generate">Pesan &amp; Bayar</button>
                </div>
            </div>
        </form>

        <!-- PANEL INSTAN QRIS / VIRTUAL ACCOUNT + BOARDING PASS -->
        <?php if ($activePayment !== null):
            $isPaid = (($activePayment['payment_status'] ?? '') === 'LUNAS');
        ?>
        <div class="epc-checkout-vault <?= $isPaid ? 'is-paid' : '' ?>" id="payment-gateway-section">
            <div class="epc-cv-header">
                <div>
                    <div class="epc-cv-tags">
                        <span class="epc-cv-code">ORDER #<?= e($activePayment['code']) ?></span>
                        <span class="epc-cv-seat-pill">KURSI: <?= e($activePayment['seats_str']) ?></span>
                        <span class="epc-cv-code"><?= e($activePayment['series_label']) ?></span>
                    </div>
                    <h3><?= e($activePayment['payment_label']) ?></h3>
                    <small><?= e($activePayment['match_full']) ?> • <?= e($activePayment['match_date_str']) ?></small>
                </div>
                <div class="epc-cv-total-side">
                    <span class="epc-cv-badge <?= $isPaid ? 'paid' : 'unpaid' ?>">
                        <?= $isPaid ? 'LUNAS • E-TICKET AKTIF' : 'MENUNGGU PEMBAYARAN' ?>
                    </span>
                    <div class="epc-cv-price">Rp <?= number_format((int)$activePayment['total_price'], 0, ',', '.') ?></div>
                </div>
            </div>

            <div class="epc-cv-grid">
                <?php if (($activePayment['payment_method'] ?? 'QRIS') === 'QRIS'): ?>
                    <div class="epc-qris-box">
                        <div class="epc-qris-top">
                            <span>QRIS</span>
                            <small>INSTANT SCAN</small>
                        </div>
                        <div id="epcQrisContainer" class="epc-qris-matrix"></div>
                        <div class="epc-qris-foot">EPC 2026 • <?= e($activePayment['code']) ?></div>
                    </div>
                <?php else: ?>
                    <div class="epc-va-box">
                        <span class="epc-va-kicker">VIRTUAL ACCOUNT NUMBER</span>
                        <div class="epc-va-code-line">
                            <strong id="vaNumberText"><?= e($activePayment['va_number']) ?></strong>
                            <button type="button" class="epc-copy-btn" onclick="copyVaNumber()">Salin</button>
                        </div>
                        <div id="vaCopyFeedback" class="epc-va-feedback"></div>
                        <div class="epc-va-rows">
                            <div><span>Bank Tujuan</span><strong><?= e($activePayment['payment_label']) ?></strong></div>
                            <div><span>Total Tagihan</span><strong>Rp <?= number_format((int)$activePayment['total_price'], 0, ',', '.') ?></strong></div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="epc-boarding-pass">
                    <div class="epc-bp-top">
                        <span>E-TICKET SUMMARY</span>
                        <strong><?= e($activePayment['zone_label']) ?></strong>
                    </div>
                    <div class="epc-bp-match"><?= e($activePayment['match_label']) ?></div>
                    <div class="epc-bp-meta">
                        <span>Kategori: <strong><?= e($activePayment['category_label']) ?></strong></span>
                        <span>Jumlah: <strong><?= (int)$activePayment['qty'] ?> Tiket</strong></span>
                        <span>Nomor Kursi: <strong><?= e($activePayment['seats_str']) ?></strong></span>
                        <span>Arena: <strong><?= e($activePayment['venue_name']) ?></strong></span>
                    </div>
                    <div class="epc-bp-footer">
                        <?php if (!$isPaid): ?>
                            <form method="POST" action="#payment-gateway-section">
                                <input type="hidden" name="confirm_payment_code" value="<?= e($activePayment['code']) ?>">
                                <button type="submit" class="btn btn-primary">Konfirmasi Pembayaran Diterima</button>
                            </form>
                        <?php else: ?>
                            <div class="epc-ticket-verified">
                                Pembayaran terverifikasi — tunjukkan kode <strong><?= e($activePayment['code']) ?></strong> di pintu masuk arena.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- JADWAL & HASIL PLAYOFF (SELARAS DENGAN BOX OFFICE) -->
    <section class="epc-playoff-schedule-panel">
        <div class="epc-pos-head">
            <div>
                <span class="epc-bo-badge">BEST-OF-3 SERIES • SCHEDULE &amp; RESULTS</span>
                <h2>Jadwal &amp; Hasil Playoff</h2>
                <p>Klik <strong>Pesan Tiket</strong> untuk memuat seri ke form pemesanan atau <strong>Box Score</strong> untuk statistik 12 pemain.</p>
            </div>
            <div class="schedule-filter-pills" id="scheduleFilterPills">
                <button type="button" class="filter-pill active" data-filter="ALL" onclick="filterMatches('ALL', this)">Semua (<?= count($matches) ?>)</button>
                <button type="button" class="filter-pill" data-filter="FINAL" onclick="filterMatches('FINAL', this)">Selesai</button>
                <button type="button" class="filter-pill" data-filter="SCHEDULED" onclick="filterMatches('SCHEDULED', this)">Terjadwal</button>
            </div>
        </div>

        <div class="epc-broadcast-list" id="matchFeedList">
            <?php foreach ($matches as $m):
                $stUpper = strtoupper((string)$m['match_status']);
                $isFinal = ($stUpper === 'FINAL');
                $homeLogo = getTeamLogoPath($m['home_code']);
                $awayLogo = getTeamLogoPath($m['away_code']);
                $hScore = (int)$m['home_score'];
                $aScore = (int)$m['away_score'];
                $homeWin = ($isFinal && $hScore > $aScore);
                $awayWin = ($isFinal && $aScore > $hScore);
                $dateDay = !empty($m['match_date']) ? date('D, d M Y', strtotime($m['match_date'])) : 'Playoff 2026';
                $dateTime = !empty($m['match_date']) ? date('H:i', strtotime($m['match_date'])) . ' WIB' : 'Jadwal Resmi';
            ?>
            <article class="epc-pos-card <?= $isFinal ? 'is-final' : 'is-upcoming' ?>" data-status="<?= e($stUpper) ?>">
                <div class="epc-pos-left">
                    <span class="epc-pos-series-tag"><?= e($m['series_label']) ?></span>
                    <strong><?= e($dateDay) ?></strong>
                    <small><?= e($dateTime) ?> • <?= e($m['venue_name']) ?></small>
                </div>

                <div class="epc-pos-center">
                    <div class="epc-pos-team home <?= $homeWin ? 'winner' : '' ?>">
                        <div class="epc-pos-team-names">
                            <strong><?= e($m['home_code']) ?></strong>
                            <span><?= e($m['home_name']) ?></span>
                        </div>
                        <?php if ($homeLogo !== ''): ?>
                            <img src="<?= e($homeLogo) ?>" alt="<?= e($m['home_code']) ?>" class="epc-pos-logo">
                        <?php endif; ?>
                    </div>

                    <div class="epc-pos-score">
                        <?php if ($isFinal): ?>
                            <span class="<?= $homeWin ? 'top' : '' ?>"><?= $hScore ?></span>
                            <em>-</em>
                            <span class="<?= $awayWin ? 'top' : '' ?>"><?= $aScore ?></span>
                        <?php else: ?>
                            <span class="pos-vs">VS</span>
                        <?php endif; ?>
                    </div>

                    <div class="epc-pos-team away <?= $awayWin ? 'winner' : '' ?>">
                        <?php if ($awayLogo !== ''): ?>
                            <img src="<?= e($awayLogo) ?>" alt="<?= e($m['away_code']) ?>" class="epc-pos-logo">
                        <?php endif; ?>
                        <div class="epc-pos-team-names">
                            <strong><?= e($m['away_code']) ?></strong>
                            <span><?= e($m['away_name']) ?></span>
                        </div>
                    </div>
                </div>

                <div class="epc-pos-right">
                    <span class="status-tag status-<?= e($stUpper) ?>">
                        <?= $isFinal ? 'SELESAI' : 'BERIKUTNYA' ?>
                    </span>
                    <div class="epc-pos-actions">
                        <button type="button" class="epc-pos-btn-ticket" onclick="selectMatchForTicket(<?= (int)$m['match_id'] ?>)">
                            Pesan Tiket
                        </button>
                        <a href="boxscore.php?match_id=<?= (int)$m['match_id'] ?>" class="epc-pos-btn-box">
                            Box Score &rarr;
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<script>
const zoneNamesMap = {
    'REGULER': 'Tribun Reguler',
    'LOWER_BOWL': 'Lower Bowl',
    'COURTSIDE': 'Courtside VIP'
};

function selectZoneCard(cardEl) {
    document.querySelectorAll('#zoneSelectorGrid .epc-zone-card').forEach(c => c.classList.remove('is-selected'));
    cardEl.classList.add('is-selected');
    const cat = cardEl.getAttribute('data-cat') || 'REGULER';
    const hiddenCat = document.getElementById('hiddenCategoryInput');
    const zoneLbl = document.getElementById('selectedZoneLabel');
    if (hiddenCat) hiddenCat.value = cat;
    if (zoneLbl) zoneLbl.textContent = zoneNamesMap[cat] || cat;
    recalcTicketTotal();
}

function recalcTicketTotal() {
    const selectedCard = document.querySelector('#zoneSelectorGrid .epc-zone-card.is-selected');
    const qtySel = document.getElementById('selQty');
    const totalEl = document.getElementById('ticketTotalDisplay');
    if (!selectedCard || !qtySel || !totalEl) return;

    const unitPrice = parseInt(selectedCard.getAttribute('data-price') || '75000', 10);
    const qty = parseInt(qtySel.value || '1', 10);
    totalEl.textContent = 'Rp ' + (unitPrice * qty).toLocaleString('id-ID');
}

function selectMatchForTicket(matchId) {
    const sel = document.getElementById('selMatch');
    if (sel) {
        sel.value = String(matchId);
        recalcTicketTotal();
        document.getElementById('ticketOrderForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

function filterMatches(statusKey, btnEl) {
    document.querySelectorAll('#scheduleFilterPills .filter-pill').forEach(b => b.classList.remove('active'));
    if (btnEl) btnEl.classList.add('active');

    document.querySelectorAll('#matchFeedList .epc-pos-card').forEach(row => {
        const st = row.getAttribute('data-status') || '';
        row.style.display = (statusKey === 'ALL' || st === statusKey) ? '' : 'none';
    });
}

function copyVaNumber() {
    const vaEl = document.getElementById('vaNumberText');
    const fbEl = document.getElementById('vaCopyFeedback');
    if (!vaEl) return;
    navigator.clipboard.writeText(vaEl.textContent.trim()).then(() => {
        if (fbEl) {
            fbEl.textContent = 'Nomor Virtual Account disalin ke clipboard.';
            setTimeout(() => { fbEl.textContent = ''; }, 2500);
        }
    });
}

(function renderQrisMatrix() {
    const container = document.getElementById('epcQrisContainer');
    if (!container) return;
    const seedStr = <?= json_encode($activePayment['qris_payload'] ?? 'EPC2026QRIS') ?>;
    const size = 21;
    let hash = 2166136261;
    for (let i = 0; i < seedStr.length; i++) {
        hash ^= seedStr.charCodeAt(i);
        hash = Math.imul(hash, 16777619);
    }

    container.style.gridTemplateColumns = `repeat(${size}, 1fr)`;
    const frag = document.createDocumentFragment();

    function isFinderZone(r, c) {
        return (r < 7 && c < 7) || (r < 7 && c >= size - 7) || (r >= size - 7 && c < 7);
    }

    function finderBit(r, c) {
        const lr = r >= size - 7 ? r - (size - 7) : r;
        const lc = c >= size - 7 ? c - (size - 7) : c;
        return (lr === 0 || lr === 6 || lc === 0 || lc === 6) || (lr >= 2 && lr <= 4 && lc >= 2 && lc <= 4);
    }

    for (let r = 0; r < size; r++) {
        for (let c = 0; c < size; c++) {
            const cell = document.createElement('span');
            cell.className = 'epc-qris-cell';
            const dark = isFinderZone(r, c)
                ? finderBit(r, c)
                : ((((r * 37 + c * 17) ^ ((hash >>> ((r + c) % 24)) & 255)) % 2) === 0);
            if (dark) cell.classList.add('is-dark');
            frag.appendChild(cell);
        }
    }
    container.appendChild(frag);
})();

recalcTicketTotal();
</script>

<?php require __DIR__ . '/footer.php'; ?>