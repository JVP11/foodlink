<?php

const REQUEST_TRANSITIONS = [
    'requested' => ['accepted', 'rejected', 'cancelled', 'expired'],
    'accepted' => ['cancelled', 'collected', 'expired'],
    'rejected' => [],
    'cancelled' => [],
    'collected' => [],
    'expired' => [],
];

function can_transition_request(string $from, string $to): bool
{
    return in_array($to, REQUEST_TRANSITIONS[$from] ?? [], true);
}

function receiver_coordination_fee(int $portions): float
{
    // Small coordination fee only (food itself remains free).
    return round(max(1, $portions) * 10.00, 2);
}

function create_food_request(
    int $receiverUserId,
    int $receiverOrgId,
    int $listingId,
    int $portions,
    ?string $notes = null,
    string $paymentMethod = 'cash_on_collection',
    string $fulfillmentMode = 'direct'
): array {
    if ($portions < 1) {
        return ['ok' => false, 'error' => 'Requested portions must be at least 1.'];
    }

    $allowedPay = ['cash_on_collection', 'upi', 'card'];
    if (!in_array($paymentMethod, $allowedPay, true)) {
        return ['ok' => false, 'error' => 'Please choose a valid payment option.'];
    }

    $fulfillmentMode = $fulfillmentMode === 'bidding' ? 'bidding' : 'direct';

    $org = user_organization($receiverUserId);
    if (!$org || (int) $org['id'] !== $receiverOrgId) {
        return ['ok' => false, 'error' => 'Receiver organization not found.'];
    }
    if ($org['verification_status'] !== 'verified') {
        return ['ok' => false, 'error' => 'Your organization must be verified before requesting meals.'];
    }

    $isBidding = $fulfillmentMode === 'bidding' && function_exists('bidding_tables_ready') && bidding_tables_ready();
    if ($fulfillmentMode === 'bidding' && !$isBidding) {
        return ['ok' => false, 'error' => 'Bidding is not available yet. Choose Direct reservation.'];
    }

    // Direct: fixed coordination fee. Bidding: fee decided by lowest winning bid.
    $fee = $isBidding ? 0.0 : receiver_coordination_fee($portions);
    $payStatus = $isBidding
        ? 'pending'
        : ($paymentMethod === 'cash_on_collection' ? 'pending' : 'paid');
    $biddingEnds = $isBidding ? date('Y-m-d H:i:s', strtotime('+6 hours')) : null;

    $pdo = db();
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT fl.*, o.verification_status AS provider_verification, o.user_id AS provider_user_id
             FROM food_listings fl
             JOIN organizations o ON o.id = fl.organization_id
             WHERE fl.id = ?
             FOR UPDATE'
        );
        $stmt->execute([$listingId]);
        $listing = $stmt->fetch();
        if (!$listing) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Listing not found.'];
        }

        [$ok, $msg] = listing_is_reservable($listing);
        if (!$ok) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => $msg];
        }

        if ($portions > (int) $listing['available_portions']) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Not enough portions available.'];
        }

        $newAvailable = (int) $listing['available_portions'] - $portions;
        $newReserved = (int) $listing['reserved_portions'] + $portions;
        $newStatus = $newAvailable === 0 ? 'fully_reserved' : 'available';

        $upd = $pdo->prepare(
            'UPDATE food_listings SET available_portions = ?, reserved_portions = ?, status = ?, updated_at = NOW() WHERE id = ?'
        );
        $upd->execute([$newAvailable, $newReserved, $newStatus, $listingId]);

        $ins = $pdo->prepare(
            'INSERT INTO food_requests
            (listing_id, receiver_user_id, receiver_org_id, portions_requested, status, notes,
             fulfillment_mode, bidding_ends_at, payment_method, payment_amount, payment_status, created_at, updated_at)
             VALUES (?, ?, ?, ?, \'requested\', ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $ins->execute([
            $listingId,
            $receiverUserId,
            $receiverOrgId,
            $portions,
            $notes,
            $isBidding ? 'bidding' : 'direct',
            $biddingEnds,
            $paymentMethod,
            $fee,
            $payStatus,
        ]);
        $requestId = (int) $pdo->lastInsertId();

        $histNote = $isBidding
            ? 'Bidding opened — providers can bid; lowest bid wins and a bill is generated'
            : 'Initial request + payment ' . $paymentMethod;
        $hist = $pdo->prepare(
            'INSERT INTO request_status_history (request_id, from_status, to_status, changed_by, note, created_at)
             VALUES (?, NULL, \'requested\', ?, ?, NOW())'
        );
        $hist->execute([$requestId, $receiverUserId, $histNote]);

        if (!$isBidding) {
            $payIns = $pdo->prepare(
                'INSERT INTO payment_records
                 (source_type, source_id, amount, currency, status, paid_at, reference_code, notes, created_at)
                 VALUES (\'other\', ?, ?, \'INR\', ?, ?, ?, ?, NOW())'
            );
            $ref = 'RCV-' . $requestId . '-' . strtoupper(substr($paymentMethod, 0, 3));
            $payIns->execute([
                $requestId,
                $fee,
                $payStatus === 'paid' ? 'paid' : 'pending',
                $payStatus === 'paid' ? date('Y-m-d H:i:s') : null,
                $ref,
                'Receiver coordination fee via ' . $paymentMethod,
            ]);
        }

        $pdo->commit();

        create_notification(
            (int) $listing['provider_user_id'],
            $isBidding ? 'new_bidding_request' : 'new_reservation',
            $isBidding ? 'New bidding request on your listing' : 'New reservation request',
            $portions . ' portion(s) for ' . $listing['title'] . ($isBidding ? ' — bidding open' : ''),
            url($isBidding ? 'provider/bidding.php' : 'provider/requests.php')
        );

        if ($isBidding) {
            // Notify other verified providers that bidding started
            $others = $pdo->query(
                "SELECT u.id FROM users u
                 JOIN organizations o ON o.user_id = u.id
                 WHERE u.role = 'provider' AND u.status = 'active' AND o.verification_status = 'verified'
                   AND u.id <> " . (int) $listing['provider_user_id'] . '
                 LIMIT 40'
            )->fetchAll();
            foreach ($others as $other) {
                create_notification(
                    (int) $other['id'],
                    'bidding_open',
                    'Bidding open — lowest bid wins',
                    $listing['title'] . ' · ' . $portions . ' portions',
                    url('provider/bidding.php')
                );
            }
        }

        audit_log('request.create', 'food_request', $requestId, [
            'portions' => $portions,
            'payment_method' => $paymentMethod,
            'payment_amount' => $fee,
            'payment_status' => $payStatus,
            'fulfillment_mode' => $isBidding ? 'bidding' : 'direct',
        ]);
        if (function_exists('record_data_entry')) {
            record_data_entry(
                $isBidding ? 'bidding_opened' : 'receiver_payment',
                $isBidding
                    ? 'Bidding opened for request #' . $requestId
                    : 'Receiver payment ' . $payStatus . ' (' . $paymentMethod . ') ₹' . number_format($fee, 2),
                'food_request',
                $requestId,
                $receiverUserId
            );
        }

        return [
            'ok' => true,
            'id' => $requestId,
            'payment_method' => $paymentMethod,
            'payment_amount' => $fee,
            'payment_status' => $payStatus,
            'fulfillment_mode' => $isBidding ? 'bidding' : 'direct',
            'bidding_ends_at' => $biddingEnds,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'Could not create reservation. Please try again.'];
    }
}

function release_portions(PDO $pdo, int $listingId, int $portions): void
{
    $stmt = $pdo->prepare('SELECT available_portions, reserved_portions, status, collection_deadline FROM food_listings WHERE id = ? FOR UPDATE');
    $stmt->execute([$listingId]);
    $listing = $stmt->fetch();
    if (!$listing) {
        return;
    }

    $available = (int) $listing['available_portions'] + $portions;
    $reserved = max(0, (int) $listing['reserved_portions'] - $portions);
    $status = $listing['status'];
    if (in_array($status, ['available', 'fully_reserved'], true)) {
        if (strtotime((string) $listing['collection_deadline']) < time()) {
            $status = 'expired';
        } else {
            $status = $available > 0 ? 'available' : 'fully_reserved';
        }
    }

    $upd = $pdo->prepare('UPDATE food_listings SET available_portions = ?, reserved_portions = ?, status = ?, updated_at = NOW() WHERE id = ?');
    $upd->execute([$available, $reserved, $status, $listingId]);
}

function update_request_status(int $requestId, string $toStatus, int $actorUserId, ?string $note = null): array
{
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'SELECT fr.*, fl.provider_user_id, fl.title AS listing_title, fl.id AS listing_id
             FROM food_requests fr
             JOIN food_listings fl ON fl.id = fr.listing_id
             WHERE fr.id = ?
             FOR UPDATE'
        );
        $stmt->execute([$requestId]);
        $req = $stmt->fetch();
        if (!$req) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Request not found.'];
        }

        $from = $req['status'];
        if (!can_transition_request($from, $toStatus)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Invalid status transition.'];
        }

        $actor = current_user();
        $isProvider = $actor && (int) $actor['id'] === (int) $req['provider_user_id'];
        $isReceiver = $actor && (int) $actor['id'] === (int) $req['receiver_user_id'];
        $isAdmin = $actor && $actor['role'] === 'admin';

        if (in_array($toStatus, ['accepted', 'rejected'], true) && !$isProvider && !$isAdmin) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Only the provider can accept or reject.'];
        }
        if ($toStatus === 'cancelled' && !$isReceiver && !$isProvider && !$isAdmin) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Not allowed to cancel this request.'];
        }
        if ($toStatus === 'collected' && !$isProvider && !$isReceiver && !$isAdmin) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Not allowed to confirm collection.'];
        }

        $upd = $pdo->prepare('UPDATE food_requests SET status = ?, updated_at = NOW(), status_note = ? WHERE id = ?');
        $upd->execute([$toStatus, $note, $requestId]);

        $hist = $pdo->prepare(
            'INSERT INTO request_status_history (request_id, from_status, to_status, changed_by, note, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $hist->execute([$requestId, $from, $toStatus, $actorUserId, $note]);

        if (in_array($toStatus, ['rejected', 'cancelled', 'expired'], true) && in_array($from, ['requested', 'accepted'], true)) {
            release_portions($pdo, (int) $req['listing_id'], (int) $req['portions_requested']);
        }

        if ($toStatus === 'collected') {
            $col = $pdo->prepare(
                'INSERT INTO collection_records
                (request_id, listing_id, provider_user_id, receiver_user_id, portions, method, status, confirmed_at, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, \'confirmed\', NOW(), NOW())'
            );
            $method = $note && str_contains(strtolower($note), 'volunteer') ? 'volunteer' : 'receiver_pickup';
            $col->execute([
                $requestId,
                (int) $req['listing_id'],
                (int) $req['provider_user_id'],
                (int) $req['receiver_user_id'],
                (int) $req['portions_requested'],
                $method,
            ]);

            // Reduce reserved count after successful collection without reopening portions.
            $pdo->prepare('UPDATE food_listings SET reserved_portions = GREATEST(reserved_portions - ?, 0), updated_at = NOW() WHERE id = ?')
                ->execute([(int) $req['portions_requested'], (int) $req['listing_id']]);

            // Mark listing completed if nothing left outstanding.
            $pdo->prepare(
                "UPDATE food_listings SET status = 'completed', updated_at = NOW()
                 WHERE id = ? AND available_portions = 0 AND reserved_portions = 0"
            )->execute([(int) $req['listing_id']]);
        }

        $pdo->commit();

        $notifyUser = $toStatus === 'requested' ? (int) $req['provider_user_id'] : (int) $req['receiver_user_id'];
        if (in_array($toStatus, ['accepted', 'rejected', 'cancelled', 'collected'], true)) {
            $titles = [
                'accepted' => 'Reservation accepted',
                'rejected' => 'Reservation rejected',
                'cancelled' => 'Reservation cancelled',
                'collected' => 'Collection confirmed',
            ];
            $target = in_array($toStatus, ['cancelled'], true) ? (int) $req['provider_user_id'] : (int) $req['receiver_user_id'];
            if ($toStatus === 'cancelled' && $isProvider) {
                $target = (int) $req['receiver_user_id'];
            }
            create_notification(
                $target,
                'reservation_' . $toStatus,
                $titles[$toStatus],
                $req['listing_title'],
                url($isProvider || $toStatus === 'cancelled' ? 'receiver/my-requests.php' : 'provider/requests.php')
            );
            if ($toStatus === 'collected') {
                create_notification((int) $req['provider_user_id'], 'collection_completed', 'Collection completed', $req['listing_title'], url('provider/reports.php'));
            }
        }

        audit_log('request.' . $toStatus, 'food_request', $requestId);
        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'Could not update request status.'];
    }
}
