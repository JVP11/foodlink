<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role('admin');
require_csrf();
$id = (int)($_POST['report_id'] ?? 0);
$status = str_clean($_POST['status'] ?? 'resolved', 30);
$notes = str_clean($_POST['resolution_notes'] ?? '', 2000);
if (!in_array($status, ['under_review','resolved','dismissed'], true)) { $status = 'resolved'; }
db()->prepare('UPDATE safety_reports SET status = ?, resolution_notes = ?, resolved_by = ?, resolved_at = NOW() WHERE id = ?')
  ->execute([$status, $notes ?: null, (int)$admin['id'], $id]);
audit_log('safety.resolve', 'safety_report', $id, ['status' => $status]);
flash('success', 'Safety report updated.');
redirect('admin/safety-reports.php');
