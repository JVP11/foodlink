<?php

declare(strict_types=1);

function bidding_tables_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        db()->query('SELECT 1 FROM request_bids LIMIT 1');
        db()->query('SELECT 1 FROM bills LIMIT 1');
        $ready = true;
    } catch (Throwable $e) {
        $ready = false;
    }
    return $ready;
}

function request_is_bidding(array $request): bool
{
    return ($request['fulfillment_mode'] ?? 'direct') === 'bidding';
}

function bidding_still_open(array $request): bool
{
    if (!request_is_bidding($request)) {
        return false;
    }
    if (!in_array($request['status'] ?? '', ['requested', 'bidding'], true)) {
        return false;
    }
    if (!empty($request['winning_bid_id'])) {
        return false;
    }
    $ends = $request['bidding_ends_at'] ?? null;
    if ($ends && strtotime((string) $ends) < time()) {
        return false;
    }
    return true;
}

function bids_for_request(int $requestId): array
{
    if (!bidding_tables_ready()) {
        return [];
    }
    $st = db()->prepare(
        'SELECT b.*, o.name AS bidder_name, u.email AS bidder_email
         FROM request_bids b
         JOIN organizations o ON o.id = b.bidder_org_id
         JOIN users u ON u.id = b.bidder_user_id
         WHERE b.request_id = ?
         ORDER BY b.bid_amount ASC, b.created_at ASC'
    );
    $st->execute([$requestId]);
    return $st->fetchAll() ?: [];
}

function lowest_active_bid(int $requestId): ?array
{
    $st = db()->prepare(
        "SELECT b.*, o.name AS bidder_name
         FROM request_bids b
         JOIN organizations o ON o.id = b.bidder_org_id
         WHERE b.request_id = ? AND b.status = 'active'
         ORDER BY b.bid_amount ASC, b.created_at ASC
         LIMIT 1"
    );
    $st->execute([$requestId]);
    $row = $st->fetch();
    return $row ?: null;
}

function open_bidding_requests(): array
{
    if (!bidding_tables_ready()) {
        return [];
    }
    $sql = "SELECT fr.*, fl.title, fl.town, fl.collection_deadline, fl.provider_user_id,
                   o.name AS receiver_name,
                   (SELECT COUNT(*) FROM request_bids rb WHERE rb.request_id = fr.id AND rb.status = 'active') AS bid_count,
                   (SELECT MIN(rb.bid_amount) FROM request_bids rb WHERE rb.request_id = fr.id AND rb.status = 'active') AS lowest_bid
            FROM food_requests fr
            JOIN food_listings fl ON fl.id = fr.listing_id
            JOIN organizations o ON o.id = fr.receiver_org_id
            WHERE fr.fulfillment_mode = 'bidding'
              AND fr.status = 'requested'
              AND fr.winning_bid_id IS NULL
              AND (fr.bidding_ends_at IS NULL OR fr.bidding_ends_at > NOW())
            ORDER BY fr.created_at DESC
            LIMIT 100";
    return db()->query($sql)->fetchAll() ?: [];
}

function place_bid(int $requestId, int $userId, int $orgId, float $amount, ?string $message = null): array
{
    if (!bidding_tables_ready()) {
        return ['ok' => false, 'error' => 'Bidding tables are not installed yet.'];
    }
    if ($amount < 1) {
        return ['ok' => false, 'error' => 'Bid amount must be at least ₹1.'];
    }

    $org = user_organization($userId);
    if (!$org || (int) $org['id'] !== $orgId) {
        return ['ok' => false, 'error' => 'Organization not found.'];
    }
    if (($org['verification_status'] ?? '') !== 'verified') {
        return ['ok' => false, 'error' => 'Only verified providers can place bids.'];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare(
            'SELECT fr.*, fl.title, fl.provider_user_id, fl.organization_id AS listing_org_id
             FROM food_requests fr
             JOIN food_listings fl ON fl.id = fr.listing_id
             WHERE fr.id = ?
             FOR UPDATE'
        );
        $st->execute([$requestId]);
        $req = $st->fetch();
        if (!$req) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Request not found.'];
        }
        if (!bidding_still_open($req)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Bidding is closed for this request.'];
        }
        if ((int) $req['receiver_user_id'] === $userId) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Receivers cannot bid on their own request.'];
        }

        $existing = $pdo->prepare('SELECT id, status FROM request_bids WHERE request_id = ? AND bidder_user_id = ? LIMIT 1');
        $existing->execute([$requestId, $userId]);
        $row = $existing->fetch();
        if ($row) {
            $pdo->prepare(
                "UPDATE request_bids
                 SET bid_amount = ?, message = ?, status = 'active', updated_at = NOW()
                 WHERE id = ?"
            )->execute([$amount, $message, (int) $row['id']]);
            $bidId = (int) $row['id'];
        } else {
            $pdo->prepare(
                "INSERT INTO request_bids
                 (request_id, bidder_user_id, bidder_org_id, bid_amount, message, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, 'active', NOW(), NOW())"
            )->execute([$requestId, $userId, $orgId, $amount, $message]);
            $bidId = (int) $pdo->lastInsertId();
        }

        $pdo->commit();
        create_notification(
            (int) $req['receiver_user_id'],
            'new_bid',
            'New bid received',
            format_money($amount) . ' bid on ' . $req['title'],
            url('receiver/request-bids.php?id=' . $requestId)
        );
        audit_log('bid.place', 'request_bid', $bidId, ['amount' => $amount, 'request_id' => $requestId]);
        return ['ok' => true, 'id' => $bidId];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'Could not place bid. Please try again.'];
    }
}

function generate_bill_number(int $requestId): string
{
    return 'FL-BILL-' . date('Ymd') . '-' . str_pad((string) $requestId, 4, '0', STR_PAD_LEFT) . '-' . random_int(100, 999);
}

function award_lowest_bid(int $requestId, int $actorUserId): array
{
    if (!bidding_tables_ready()) {
        return ['ok' => false, 'error' => 'Bidding tables are not installed yet.'];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare(
            'SELECT fr.*, fl.title, fl.provider_user_id
             FROM food_requests fr
             JOIN food_listings fl ON fl.id = fr.listing_id
             WHERE fr.id = ?
             FOR UPDATE'
        );
        $st->execute([$requestId]);
        $req = $st->fetch();
        if (!$req) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Request not found.'];
        }
        if (!request_is_bidding($req) || !empty($req['winning_bid_id'])) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'This request is not open for awarding.'];
        }
        if (!in_array($req['status'], ['requested', 'bidding'], true)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Request cannot be awarded in its current status.'];
        }

        $actor = current_user();
        $isReceiver = $actor && (int) $actor['id'] === (int) $req['receiver_user_id'];
        $isAdmin = $actor && ($actor['role'] ?? '') === 'admin';
        if (!$isReceiver && !$isAdmin) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Only the receiver or admin can award the lowest bid.'];
        }

        $bid = lowest_active_bid($requestId);
        if (!$bid) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'No active bids to award.'];
        }

        $pdo->prepare("UPDATE request_bids SET status = 'lost', updated_at = NOW() WHERE request_id = ? AND status = 'active' AND id <> ?")
            ->execute([$requestId, (int) $bid['id']]);
        $pdo->prepare("UPDATE request_bids SET status = 'won', updated_at = NOW() WHERE id = ?")
            ->execute([(int) $bid['id']]);

        $amount = (float) $bid['bid_amount'];
        $portions = (int) $req['portions_requested'];
        $lineItems = [
            [
                'description' => 'Winning bid fulfillment — ' . $req['title'],
                'qty' => $portions,
                'unit' => round($amount / max(1, $portions), 2),
                'amount' => $amount,
            ],
            [
                'description' => 'Surplus food (no charge)',
                'qty' => $portions,
                'unit' => 0,
                'amount' => 0,
            ],
        ];
        $billNo = generate_bill_number($requestId);
        $pdo->prepare(
            "INSERT INTO bills
             (bill_number, request_id, bid_id, payer_user_id, payer_org_id, payee_user_id, payee_org_id,
              subtotal, tax_amount, total_amount, currency, status, line_items_json, notes, issued_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, 'INR', 'issued', ?, ?, NOW(), NOW())"
        )->execute([
            $billNo,
            $requestId,
            (int) $bid['id'],
            (int) $req['receiver_user_id'],
            (int) $req['receiver_org_id'],
            (int) $bid['bidder_user_id'],
            (int) $bid['bidder_org_id'],
            $amount,
            $amount,
            json_encode($lineItems, JSON_UNESCAPED_UNICODE),
            'Auto-generated when lowest bid was awarded',
        ]);
        $billId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "UPDATE food_requests
             SET status = 'accepted',
                 winning_bid_id = ?,
                 bill_id = ?,
                 payment_amount = ?,
                 payment_status = 'pending',
                 status_note = ?,
                 updated_at = NOW()
             WHERE id = ?"
        )->execute([
            (int) $bid['id'],
            $billId,
            $amount,
            'Awarded to lowest bid ' . format_money($amount) . ' by ' . ($bid['bidder_name'] ?? 'provider'),
            $requestId,
        ]);

        $pdo->prepare(
            'INSERT INTO request_status_history (request_id, from_status, to_status, changed_by, note, created_at)
             VALUES (?, ?, \'accepted\', ?, ?, NOW())'
        )->execute([
            $requestId,
            $req['status'],
            $actorUserId,
            'Lowest bid awarded: ' . format_money($amount) . ' · Bill ' . $billNo,
        ]);

        $pdo->prepare(
            "INSERT INTO payment_records
             (source_type, source_id, amount, currency, status, reference_code, notes, created_at)
             VALUES ('other', ?, ?, 'INR', 'pending', ?, ?, NOW())"
        )->execute([
            $requestId,
            $amount,
            $billNo,
            'Bill for winning bid on request #' . $requestId,
        ]);

        $pdo->commit();

        create_notification(
            (int) $bid['bidder_user_id'],
            'bid_won',
            'You won with the lowest bid',
            $req['title'] . ' — ' . format_money($amount) . '. Bill ' . $billNo,
            url('bill.php?id=' . $billId)
        );
        create_notification(
            (int) $req['receiver_user_id'],
            'bid_awarded',
            'Lowest bid awarded',
            format_money($amount) . ' · Bill ' . $billNo,
            url('bill.php?id=' . $billId)
        );
        create_notification(
            (int) $req['provider_user_id'],
            'bid_awarded_listing',
            'Bidding closed on your listing request',
            $req['title'] . ' awarded at ' . format_money($amount),
            url('provider/requests.php')
        );

        audit_log('bid.award', 'food_request', $requestId, [
            'bid_id' => (int) $bid['id'],
            'bill_id' => $billId,
            'amount' => $amount,
        ]);
        if (function_exists('record_data_entry')) {
            record_data_entry(
                'bid_awarded',
                'Lowest bid awarded ' . format_money($amount) . ' · ' . $billNo,
                'food_request',
                $requestId,
                $actorUserId
            );
        }

        return [
            'ok' => true,
            'bid_id' => (int) $bid['id'],
            'bill_id' => $billId,
            'bill_number' => $billNo,
            'amount' => $amount,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'Could not award bid: ' . $e->getMessage()];
    }
}

function bill_by_id(int $billId): ?array
{
    if (!bidding_tables_ready() || $billId < 1) {
        return null;
    }
    $st = db()->prepare(
        'SELECT b.*,
                fr.portions_requested, fr.status AS request_status,
                fl.title AS listing_title,
                payer.name AS payer_org_name,
                payee.name AS payee_org_name,
                pu.full_name AS payer_name,
                eu.full_name AS payee_name
         FROM bills b
         JOIN food_requests fr ON fr.id = b.request_id
         JOIN food_listings fl ON fl.id = fr.listing_id
         JOIN organizations payer ON payer.id = b.payer_org_id
         JOIN organizations payee ON payee.id = b.payee_org_id
         JOIN users pu ON pu.id = b.payer_user_id
         JOIN users eu ON eu.id = b.payee_user_id
         WHERE b.id = ?
         LIMIT 1'
    );
    $st->execute([$billId]);
    $row = $st->fetch();
    return $row ?: null;
}
