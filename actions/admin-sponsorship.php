<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();

$id = (int) ($_POST['enquiry_id'] ?? 0);
$decision = str_clean($_POST['decision'] ?? '', 30);
$amount = (float) ($_POST['amount'] ?? 0);
$notes = str_clean($_POST['notes'] ?? '', 1000);

$map = [
    'under_review' => 'under_review',
    'approve' => 'approved',
    'propose' => 'proposed',
    'contract' => 'contracted',
    'reject' => 'cancelled',
    'complete' => 'completed',
];

if (!$id || !isset($map[$decision])) {
    flash('error', 'Invalid sponsorship action.');
    redirect('admin/sponsorships.php');
}

$stmt = db()->prepare('SELECT * FROM sponsorship_enquiries WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$enq = $stmt->fetch();
if (!$enq) {
    flash('error', 'Sponsorship enquiry not found.');
    redirect('admin/sponsorships.php');
}

$newStatus = $map[$decision];
db()->prepare('UPDATE sponsorship_enquiries SET status = ? WHERE id = ?')->execute([$newStatus, $id]);

// On approve/contract, ensure a sponsorship_records row exists for phpMyAdmin visibility.
if (in_array($decision, ['approve', 'propose', 'contract'], true)) {
    $existing = db()->prepare('SELECT id FROM sponsorship_records WHERE enquiry_id = ? LIMIT 1');
    $existing->execute([$id]);
    $recId = (int) ($existing->fetchColumn() ?: 0);
    $recStatus = $decision === 'contract' ? 'contracted' : ($decision === 'approve' ? 'approved' : 'proposed');
    $useAmount = $amount > 0 ? $amount : 0.00;

    if ($recId) {
        db()->prepare(
            'UPDATE sponsorship_records SET organization_name = ?, amount = IF(? > 0, ?, amount), status = ?, notes = COALESCE(?, notes) WHERE id = ?'
        )->execute([
            $enq['organization_name'],
            $useAmount,
            $useAmount,
            $recStatus,
            $notes ?: null,
            $recId,
        ]);
    } else {
        db()->prepare(
            'INSERT INTO sponsorship_records
             (enquiry_id, organization_name, amount, status, payment_status, paid_amount, notes, created_at)
             VALUES (?, ?, ?, ?, \'unpaid\', 0, ?, NOW())'
        )->execute([
            $id,
            $enq['organization_name'],
            $useAmount,
            $recStatus,
            $notes ?: ('Admin ' . $decision . ' via sponsorship panel'),
        ]);
    }
}

audit_log('sponsorship.' . $decision, 'sponsorship_enquiry', $id, ['status' => $newStatus]);
if (function_exists('record_data_entry')) {
    record_data_entry(
        'sponsorship_' . $decision,
        'Sponsorship ' . status_label($newStatus) . ': ' . $enq['organization_name'],
        'sponsorship_enquiry',
        $id,
        (int) $admin['id']
    );
}

flash('success', 'Sponsorship for ' . $enq['organization_name'] . ' marked as ' . status_label($newStatus) . '.');
redirect('admin/sponsorships.php');
