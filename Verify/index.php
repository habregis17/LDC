<?php
declare(strict_types=1);

require_once __DIR__ . '/../assets/config/config.php';
$verify_logo_disk = __DIR__ . '/../assets/images/bdo-logo.jpg';
$verify_logo_url  = (defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '/') . 'assets/images/bdo-logo.jpg';
$has_verify_logo  = is_file($verify_logo_disk) && is_readable($verify_logo_disk);
$id_param = trim((string)($_GET['id'] ?? $_GET['hash'] ?? ''));
$draw = null;

if ($id_param !== '') {
    $stmt = $pdo->prepare("
        SELECT d.id,
               d.draw_hash_code,
               d.certificate_ref,
               d.draw_date,
               d.draw_session,
               d.start_time,
               d.end_time,
               d.venue_location,
               d.exception_status,
               d.exception_report_ref,
               d.num1_a,
               d.num2_a,
               d.num3_a,
               d.num4_a,
               d.num5_a,
               d.status,
               d.partner_signed_at,
               u.full_name AS officer_name,
               p.full_name AS partner_name
        FROM draws d
        LEFT JOIN users u ON d.primary_verifier_id = u.id
        LEFT JOIN users p ON d.partner_id = p.id
        WHERE d.draw_hash_code = :hash OR (d.id = :num_id AND :is_num = 1)
        LIMIT 1
    ");
    $stmt->execute([
        ':hash'   => $id_param,
        ':num_id' => ctype_digit($id_param) ? (int)$id_param : 0,
        ':is_num' => ctype_digit($id_param) ? 1 : 0,
    ]);
    $draw = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$esc = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};

$format_kigali = static function (?string $raw_ts): string {
    $raw_ts = trim((string)$raw_ts);
    if ($raw_ts === '') {
        return '—';
    }
    try {
        $dt = new DateTimeImmutable($raw_ts, new DateTimeZone('UTC'));
        return $dt->setTimezone(new DateTimeZone('Africa/Kigali'))->format('d M Y \a\t H:i:s') . ' CAT (GMT+2)';
    } catch (Throwable $ex) {
        return $raw_ts;
    }
};

$ball_colors = [
    '#E81A3B',
    '#98002e',
    '#333333',
    '#5b6e7f',
    '#165b33',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Verification | BDO East Africa(Rwanda) Ltd</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --bdo-red: #E81A3B;
            --bdo-burgundy: #98002e;
            --bdo-charcoal: #333333;
            --bdo-pale: #E7E7E7;
            --bdo-slate: #5b6e7f;
            --bdo-verified: #165b33;
            --bdo-verified-bg: #eef8f2;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 28px 16px;
            font-family: "Proxima Nova", "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(160deg, #f4f5f7 0%, #e7e7e7 100%);
            color: var(--bdo-charcoal);
            min-height: 100vh;
        }
        .verify-shell {
            max-width: 740px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #d5dbe1;
            border-top: 6px solid var(--bdo-red);
            border-radius: 10px;
            box-shadow: 0 12px 32px rgba(51, 51, 51, 0.08);
            overflow: hidden;
        }
        .verify-header {
            background: var(--bdo-charcoal);
            color: #ffffff;
            padding: 22px 26px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .brand-lockup {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .brand-mark {
            background: var(--bdo-red);
            color: #ffffff;
            font-weight: 800;
            letter-spacing: 1.5px;
            padding: 7px 12px;
            border-radius: 5px;
            font-size: 16px;
        }
        .brand-title {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.2px;
        }
        .brand-sub {
            margin: 2px 0 0;
            font-size: 12.5px;
            color: var(--bdo-pale);
        }
        .verify-body {
            padding: 26px;
        }
        .status-banner {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 15px 18px;
            border-radius: 8px;
            margin-bottom: 22px;
        }
        .status-banner.is-verified {
            background: var(--bdo-verified-bg);
            border: 1px solid #b7e1c7;
            color: var(--bdo-verified);
        }
        .status-banner.is-unverified {
            background: #fdf2f4;
            border: 1px solid #f3c6ce;
            color: var(--bdo-burgundy);
        }
        .status-icon {
            font-size: 26px;
            flex-shrink: 0;
        }
        .status-title {
            font-size: 15px;
            font-weight: 800;
            margin: 0 0 2px;
        }
        .status-desc {
            font-size: 13px;
            margin: 0;
            color: var(--bdo-charcoal);
        }
        .section-label {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--bdo-burgundy);
            margin: 0 0 12px;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .balls-row {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            background: #f8f9fa;
            border: 1px solid var(--bdo-pale);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
            justify-content: center;
        }
        .ball-chip {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            color: #ffffff;
            font-size: 18px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(51, 51, 51, 0.18);
        }
        .details-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        .details-grid tr {
            border-bottom: 1px solid var(--bdo-pale);
        }
        .details-grid tr:last-child {
            border-bottom: none;
        }
        .details-grid td {
            padding: 11px 8px;
            font-size: 14px;
            vertical-align: top;
        }
        .details-grid td.d-key {
            width: 38%;
            color: var(--bdo-slate);
            font-weight: 700;
        }
        .details-grid td.d-key i {
            color: var(--bdo-red);
            width: 18px;
            margin-right: 4px;
        }
        .details-grid td.d-val {
            color: var(--bdo-charcoal);
            font-weight: 600;
        }
        .footer-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            padding-top: 18px;
            border-top: 1px solid var(--bdo-pale);
        }
        .footer-note {
            font-size: 12.5px;
            color: var(--bdo-slate);
        }
        .bdo-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--bdo-red);
            color: #ffffff;
            text-decoration: none;
            font-weight: 700;
            font-size: 13.5px;
            padding: 11px 18px;
            border-radius: 6px;
            transition: background 0.2s ease;
        }
        .bdo-btn:hover {
            background: var(--bdo-burgundy);
        }
        .brand-logo-img {
            height: 44px;
            width: auto;
            max-width: 150px;
            background: #ffffff;
            padding: 4px 8px;
            border-radius: 5px;
            display: block;
        }
    </style>
    <!-- site icon -->
     <link rel="icon" type="image/png" href="<?= $esc($verify_logo_url) ?>">
</head>
<body>
<div class="verify-shell">
    <div class="verify-header">
    <div class="brand-lockup">
        <?php if ($has_verify_logo): ?>
            <img src="<?= $esc($verify_logo_url) ?>"
                 alt="BDO East Africa"
                 class="brand-logo-img"
                 onerror="this.style.display='none'; document.getElementById('brand-mark-fallback').style.display='inline-block';">
            <span id="brand-mark-fallback" class="brand-mark" style="display:none;">BDO</span>
        <?php else: ?>
            <span class="brand-mark">BDO</span>
        <?php endif; ?>
        <div>
            <h1 class="brand-title">Draw Certificate Verification</h1>
            <p class="brand-sub">BDO East Africa (Rwanda) Ltd &bull; Public Authenticity Check</p>
        </div>
    </div>
</div>

    <div class="verify-body">
        <?php if (!$draw): ?>
            <div class="status-banner is-unverified">
                <i class="fa-solid fa-circle-xmark status-icon"></i>
                <div>
                    <p class="status-title">Certificate Not Found</p>
                    <p class="status-desc">We could not find a matching draw verification record for this QR code.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="status-banner is-verified">
                <i class="fa-solid fa-shield-check status-icon"></i>
                <div>
                    <p class="status-title">Verified Draw Record <i class="fa-solid fa-circle-check"></i></p>
                    <p class="status-desc">Confirmed authentic in our verification registry with status <strong><?= $esc($draw['status'] ?? 'VERIFIED') ?></strong>.</p>
                </div>
            </div>

            <div class="section-label">
                <i class="fa-solid fa-clover"></i> Verified Winning Numbers
            </div>
            <div class="balls-row">
                <?php
                $num_cols = ['num1_a', 'num2_a', 'num3_a', 'num4_a', 'num5_a'];
                foreach ($num_cols as $i => $col):
                    $bg = $ball_colors[$i % count($ball_colors)];
                ?>
                    <span class="ball-chip" style="background: <?= $bg ?>;">
                        <?= (int)($draw[$col] ?? 0) ?>
                    </span>
                <?php endforeach; ?>
            </div>

            <div class="section-label">
                <i class="fa-solid fa-file-shield"></i> Draw Summary
            </div>
            <table class="details-grid">
                <tr>
                    <td class="d-key"><i class="fa-solid fa-hashtag"></i> Certificate / Draw ID</td>
                    <td class="d-val"><?= $esc($draw['certificate_ref'] ?? '') ?></td>
                </tr>
                <tr>
                    <td class="d-key"><i class="fa-solid fa-ticket"></i> Name of Draw</td>
                    <td class="d-val"><?= $esc($draw['draw_session'] . ' | InteGo National Lottery' ?? '') ?></td>
                </tr>
                <tr>
                    <td class="d-key"><i class="fa-solid fa-calendar-day"></i> Draw Date</td>
                    <td class="d-val"><?= $esc(!empty($draw['draw_date']) ? date('l, d F Y', strtotime((string)$draw['draw_date'])) : '') ?></td>
                </tr>
                <tr>
                    <td class="d-key"><i class="fa-solid fa-clock"></i> Observation Window</td>
                    <td class="d-val">
                        <?= $esc(!empty($draw['start_time']) ? date('H:i:s', strtotime((string)$draw['start_time'])) : 'N/A') ?>
                        &rarr;
                        <?= $esc(!empty($draw['end_time']) ? date('H:i:s', strtotime((string)$draw['end_time'])) : 'N/A') ?>
                    </td>
                </tr>
                <tr>
                    <td class="d-key"><i class="fa-solid fa-location-dot"></i> Venue</td>
                    <td class="d-val"><?= $esc($draw['venue_location'] ?? '') ?></td>
                </tr>
                <tr>
                    <td class="d-key"><i class="fa-solid fa-user-check"></i> Draw Verification Officer</td>
                    <td class="d-val"><?= $esc($draw['officer_name'] ?? '') ?></td>
                </tr>
                <tr>
                    <td class="d-key"><i class="fa-solid fa-award"></i> Certified By</td>
                    <td class="d-val"><?= $esc($draw['partner_name'] ?? '') ?></td>
                </tr>
                <tr>
                    <td class="d-key"><i class="fa-solid fa-calendar-check"></i> Signed Date (Kigali)</td>
                    <td class="d-val"><?= $esc($format_kigali($draw['partner_signed_at'] ?? null)) ?></td>
                </tr>
                <tr>
                    <td class="d-key"><i class="fa-solid fa-clipboard-check"></i> Exceptions Status</td>
                    <td class="d-val">
                        <?= $esc($draw['exception_status'] ?? 'NONE') ?>
                        <?php if (!empty($draw['exception_report_ref'])): ?>
                            (Ref: <?= $esc($draw['exception_report_ref']) ?>)
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        <?php endif; ?>

        <div class="footer-bar">
            <span class="footer-note">
                BDO East Africa (Rwanda) Ltd
            </span>
            <a href="https://bdo-ea.com" target="_blank" rel="noopener noreferrer" class="bdo-btn">
                <i class="fa-solid fa-globe"></i> Visit our Official Website
            </a>
        </div>
    </div>
</div>
</body>
</html>