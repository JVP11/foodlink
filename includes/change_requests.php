<?php

function record_data_entry(
    string $entryType,
    string $summary,
    ?string $entityType = null,
    ?int $entityId = null,
    ?int $userId = null,
    ?int $changeRequestId = null,
    array $details = []
): void {
    try {
        $stmt = db()->prepare(
            'INSERT INTO data_entries
             (entry_type, entity_type, entity_id, user_id, change_request_id, summary, details_json, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $entryType,
            $entityType,
            $entityId,
            $userId ?? (current_user()['id'] ?? null),
            $changeRequestId,
            str_clean($summary, 255),
            $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
        ]);
    } catch (Throwable $e) {
        // Do not break primary flows if the log table is missing.
    }
}

function cancel_pending_change_requests(string $requestType, string $entityType, ?int $entityId, int $submittedBy): void
{
    if ($entityId === null) {
        return;
    }
    $stmt = db()->prepare(
        "UPDATE data_change_requests
         SET status = 'cancelled', updated_at = NOW()
         WHERE request_type = ? AND entity_type = ? AND entity_id = ?
           AND submitted_by = ? AND status = 'pending'"
    );
    $stmt->execute([$requestType, $entityType, $entityId, $submittedBy]);
}

function submit_change_request(
    string $requestType,
    string $entityType,
    ?int $entityId,
    int $submittedBy,
    ?int $organizationId,
    array $payload,
    ?array $previous = null,
    ?string $userMessage = null
): array {
    $allowed = ['listing_create', 'listing_update', 'listing_withdraw', 'profile_update'];
    if (!in_array($requestType, $allowed, true)) {
        return ['ok' => false, 'errors' => ['form' => 'Invalid request type.']];
    }

    cancel_pending_change_requests($requestType, $entityType, $entityId, $submittedBy);

    $stmt = db()->prepare(
        'INSERT INTO data_change_requests
         (request_type, entity_type, entity_id, submitted_by, organization_id, payload_json, previous_json,
          status, user_message, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, \'pending\', ?, NOW(), NOW())'
    );
    $stmt->execute([
        $requestType,
        $entityType,
        $entityId,
        $submittedBy,
        $organizationId,
        json_encode($payload, JSON_UNESCAPED_UNICODE),
        $previous ? json_encode($previous, JSON_UNESCAPED_UNICODE) : null,
        $userMessage ? str_clean($userMessage, 500) : null,
    ]);

    $id = (int) db()->lastInsertId();
    $summary = match ($requestType) {
        'listing_create' => 'Listing submitted for admin approval',
        'listing_update' => 'Listing change requested',
        'listing_withdraw' => 'Listing withdraw requested',
        'profile_update' => 'Profile change requested',
        default => 'Change request submitted',
    };

    record_data_entry(
        'change_request_submitted',
        $summary,
        $entityType,
        $entityId,
        $submittedBy,
        $id,
        ['request_type' => $requestType]
    );
    audit_log('change_request.submit', 'data_change_request', $id, ['type' => $requestType]);
    notify_admins(
        'New ' . str_replace('_', ' ', $requestType),
        url('admin/change-requests.php'),
        'change_request',
        $summary
    );

    return ['ok' => true, 'id' => $id];
}

function change_request_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT dcr.*, u.full_name AS submitter_name, u.email AS submitter_email, u.role AS submitter_role,
                o.name AS organization_name
         FROM data_change_requests dcr
         JOIN users u ON u.id = dcr.submitted_by
         LEFT JOIN organizations o ON o.id = dcr.organization_id
         WHERE dcr.id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function pending_change_request_for(string $requestType, string $entityType, int $entityId, int $userId): ?array
{
    $stmt = db()->prepare(
        "SELECT * FROM data_change_requests
         WHERE request_type = ? AND entity_type = ? AND entity_id = ?
           AND submitted_by = ? AND status = 'pending'
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$requestType, $entityType, $entityId, $userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function listing_payload_from_post(array $data, ?string $photoPath = null): array
{
    $area = app_config()['service_area'];
    return [
        'title' => str_clean($data['title'] ?? '', 160),
        'description' => str_clean($data['description'] ?? '', 2000),
        'meal_category' => str_clean($data['meal_category'] ?? '', 20),
        'food_type' => str_clean($data['food_type'] ?? '', 80),
        'available_portions' => (int) ($data['available_portions'] ?? 0),
        'preparation_at' => (string) ($data['preparation_at'] ?? ''),
        'pickup_start_at' => (string) ($data['pickup_start_at'] ?? ''),
        'collection_deadline' => (string) ($data['collection_deadline'] ?? ''),
        'pickup_location' => str_clean($data['pickup_location'] ?? '', 255),
        'town' => str_clean($data['town'] ?? $area['default_town'], 100),
        'district' => str_clean($data['district'] ?? $area['default_district'], 100),
        'state' => str_clean($data['state'] ?? $area['default_state'], 100),
        'latitude' => ($data['latitude'] ?? '') !== '' ? $data['latitude'] : null,
        'longitude' => ($data['longitude'] ?? '') !== '' ? $data['longitude'] : null,
        'storage_details' => str_clean($data['storage_details'] ?? '', 1000),
        'allergens' => str_clean($data['allergens'] ?? '', 255) ?: null,
        'photo_path' => $photoPath,
        'publish' => (($data['publish'] ?? '') === '1') ? '1' : '0',
    ];
}

function listing_snapshot(array $listing): array
{
    return [
        'title' => $listing['title'],
        'description' => $listing['description'],
        'meal_category' => $listing['meal_category'],
        'food_type' => $listing['food_type'],
        'available_portions' => (int) $listing['available_portions'],
        'preparation_at' => $listing['preparation_at'],
        'pickup_start_at' => $listing['pickup_start_at'],
        'collection_deadline' => $listing['collection_deadline'],
        'pickup_location' => $listing['pickup_location'],
        'town' => $listing['town'],
        'district' => $listing['district'],
        'state' => $listing['state'],
        'latitude' => $listing['latitude'],
        'longitude' => $listing['longitude'],
        'storage_details' => $listing['storage_details'],
        'allergens' => $listing['allergens'],
        'photo_path' => $listing['photo_path'],
        'status' => $listing['status'],
    ];
}

function apply_listing_payload(int $listingId, array $payload, ?string $forceStatus = null): void
{
    $listing = listing_by_id($listingId);
    if (!$listing) {
        return;
    }

    $portions = (int) ($payload['available_portions'] ?? $listing['available_portions']);
    $reserved = (int) $listing['reserved_portions'];
    $status = $forceStatus ?? $listing['status'];

    if ($forceStatus === null) {
        if (($payload['publish'] ?? '') === '1' && in_array($status, ['draft', 'pending_review'], true)) {
            $status = 'available';
        }
        if ($portions === 0 && $reserved > 0 && $status === 'available') {
            $status = 'fully_reserved';
        } elseif ($portions > 0 && $status === 'fully_reserved') {
            $status = 'available';
        }
    }

    $prep = strtotime((string) ($payload['preparation_at'] ?? $listing['preparation_at']));
    $pickup = strtotime((string) ($payload['pickup_start_at'] ?? $listing['pickup_start_at']));
    $deadline = strtotime((string) ($payload['collection_deadline'] ?? $listing['collection_deadline']));

    $stmt = db()->prepare(
        'UPDATE food_listings SET
            title = ?, description = ?, meal_category = ?, food_type = ?, available_portions = ?,
            preparation_at = ?, pickup_start_at = ?, collection_deadline = ?, pickup_location = ?,
            town = ?, district = ?, state = ?, latitude = ?, longitude = ?, storage_details = ?,
            allergens = ?, photo_path = ?, status = ?, updated_at = NOW()
         WHERE id = ?'
    );
    $stmt->execute([
        str_clean((string) ($payload['title'] ?? $listing['title']), 160),
        str_clean((string) ($payload['description'] ?? $listing['description']), 2000),
        str_clean((string) ($payload['meal_category'] ?? $listing['meal_category']), 20),
        str_clean((string) ($payload['food_type'] ?? $listing['food_type']), 80),
        $portions,
        date('Y-m-d H:i:s', $prep ?: strtotime((string) $listing['preparation_at'])),
        date('Y-m-d H:i:s', $pickup ?: strtotime((string) $listing['pickup_start_at'])),
        date('Y-m-d H:i:s', $deadline ?: strtotime((string) $listing['collection_deadline'])),
        str_clean((string) ($payload['pickup_location'] ?? $listing['pickup_location']), 255),
        str_clean((string) ($payload['town'] ?? $listing['town']), 100),
        str_clean((string) ($payload['district'] ?? $listing['district']), 100),
        str_clean((string) ($payload['state'] ?? $listing['state']), 100),
        ($payload['latitude'] ?? '') !== '' && $payload['latitude'] !== null ? $payload['latitude'] : null,
        ($payload['longitude'] ?? '') !== '' && $payload['longitude'] !== null ? $payload['longitude'] : null,
        str_clean((string) ($payload['storage_details'] ?? $listing['storage_details']), 1000),
        str_clean((string) ($payload['allergens'] ?? ''), 255) ?: null,
        $payload['photo_path'] ?? $listing['photo_path'],
        $status,
        $listingId,
    ]);
}

function apply_profile_payload(int $userId, int $orgId, array $payload): void
{
    db()->prepare('UPDATE users SET full_name = ?, phone = ?, updated_at = NOW() WHERE id = ?')
        ->execute([
            str_clean((string) ($payload['full_name'] ?? ''), 120),
            str_clean((string) ($payload['contact_phone'] ?? ''), 30) ?: null,
            $userId,
        ]);

    db()->prepare(
        'UPDATE organizations SET name = ?, contact_person = ?, contact_phone = ?, address_line = ?,
         town = ?, district = ?, state = ?, registration_details = ?, updated_at = NOW() WHERE id = ?'
    )->execute([
        str_clean((string) ($payload['name'] ?? ''), 160),
        str_clean((string) ($payload['contact_person'] ?? ''), 120),
        str_clean((string) ($payload['contact_phone'] ?? ''), 30) ?: null,
        str_clean((string) ($payload['address_line'] ?? ''), 255) ?: null,
        str_clean((string) ($payload['town'] ?? ''), 100),
        str_clean((string) ($payload['district'] ?? ''), 100),
        str_clean((string) ($payload['state'] ?? ''), 100),
        str_clean((string) ($payload['registration_details'] ?? ''), 255) ?: null,
        $orgId,
    ]);
}

function approve_change_request(int $requestId, int $adminId, ?string $adminNotes = null): array
{
    $req = change_request_by_id($requestId);
    if (!$req || $req['status'] !== 'pending') {
        return ['ok' => false, 'error' => 'Request not found or already reviewed.'];
    }

    $payload = json_decode((string) $req['payload_json'], true) ?: [];
    $type = $req['request_type'];
    $entityId = $req['entity_id'] !== null ? (int) $req['entity_id'] : null;

    try {
        db()->beginTransaction();

        if ($type === 'listing_create' && $entityId) {
            apply_listing_payload($entityId, $payload, 'available');
        } elseif ($type === 'listing_update' && $entityId) {
            apply_listing_payload($entityId, $payload, null);
            if (($payload['publish'] ?? '') === '1') {
                db()->prepare("UPDATE food_listings SET status = 'available', updated_at = NOW() WHERE id = ? AND status IN ('draft','pending_review')")
                    ->execute([$entityId]);
            }
        } elseif ($type === 'listing_withdraw' && $entityId) {
            db()->prepare("UPDATE food_listings SET status = 'withdrawn', updated_at = NOW() WHERE id = ?")
                ->execute([$entityId]);
        } elseif ($type === 'profile_update' && $entityId) {
            apply_profile_payload((int) $req['submitted_by'], $entityId, $payload);
        } else {
            db()->rollBack();
            return ['ok' => false, 'error' => 'Unable to apply this request.'];
        }

        db()->prepare(
            "UPDATE data_change_requests
             SET status = 'approved', admin_notes = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW()
             WHERE id = ?"
        )->execute([$adminNotes ?: null, $adminId, $requestId]);

        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        return ['ok' => false, 'error' => 'Approval failed. Please try again.'];
    }

    $title = 'Your change request was approved';
    $body = match ($type) {
        'listing_create' => 'Your listing is now live after admin approval.',
        'listing_update' => 'Your listing changes were approved and applied.',
        'listing_withdraw' => 'Your listing has been withdrawn.',
        'profile_update' => 'Your profile changes were approved and applied.',
        default => 'Your request was approved.',
    };
    if ($adminNotes) {
        $body .= ' Admin note: ' . $adminNotes;
    }

    $link = $type === 'profile_update'
        ? url(($req['submitter_role'] ?? 'provider') . '/profile.php')
        : url('provider/listings.php');

    create_notification((int) $req['submitted_by'], 'change_approved', $title, $body, $link);
    record_data_entry(
        'change_request_approved',
        $title,
        $req['entity_type'],
        $entityId,
        $adminId,
        $requestId,
        ['request_type' => $type]
    );
    audit_log('change_request.approve', 'data_change_request', $requestId, ['type' => $type]);

    return ['ok' => true];
}

function reject_change_request(int $requestId, int $adminId, ?string $adminNotes = null): array
{
    $req = change_request_by_id($requestId);
    if (!$req || $req['status'] !== 'pending') {
        return ['ok' => false, 'error' => 'Request not found or already reviewed.'];
    }

    db()->prepare(
        "UPDATE data_change_requests
         SET status = 'rejected', admin_notes = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW()
         WHERE id = ?"
    )->execute([$adminNotes ?: null, $adminId, $requestId]);

    // New listing create rejected → keep as draft so user can revise and resubmit.
    if ($req['request_type'] === 'listing_create' && $req['entity_id']) {
        db()->prepare("UPDATE food_listings SET status = 'draft', updated_at = NOW() WHERE id = ? AND status = 'pending_review'")
            ->execute([(int) $req['entity_id']]);
    }

    $body = 'Your change request was not approved.';
    if ($adminNotes) {
        $body .= ' Reason: ' . $adminNotes;
    }

    $link = $req['request_type'] === 'profile_update'
        ? url(($req['submitter_role'] ?? 'provider') . '/profile.php')
        : url('provider/listings.php');

    create_notification((int) $req['submitted_by'], 'change_rejected', 'Change request rejected', $body, $link);
    record_data_entry(
        'change_request_rejected',
        'Change request rejected',
        $req['entity_type'],
        $req['entity_id'] !== null ? (int) $req['entity_id'] : null,
        $adminId,
        $requestId,
        ['request_type' => $req['request_type'], 'notes' => $adminNotes]
    );
    audit_log('change_request.reject', 'data_change_request', $requestId);

    return ['ok' => true];
}

function admin_nav_items(): array
{
    return [
        'dashboard' => ['admin/dashboard.php', 'Overview'],
        'users' => ['admin/users.php', 'Users'],
        'verifications' => ['admin/verifications.php', 'Verifications'],
        'change_requests' => ['admin/change-requests.php', 'Change requests'],
        'data_entries' => ['admin/data-entries.php', 'Data entries'],
        'database' => ['admin/database-viewer.php', 'Database'],
        'listings' => ['admin/listings.php', 'Listings'],
        'requests' => ['admin/requests.php', 'Reservations'],
        'bids' => ['admin/bids.php', 'Bidding'],
        'collections' => ['admin/collections.php', 'Collections'],
        'safety' => ['admin/safety-reports.php', 'Safety reports'],
        'business' => ['admin/business-enquiries.php', 'Business enquiries'],
        'sponsorships' => ['admin/sponsorships.php', 'Sponsorships'],
        'subscriptions' => ['admin/subscriptions.php', 'Subscriptions'],
        'financial' => ['admin/financial-reports.php', 'Financial'],
        'impact' => ['admin/impact-reports.php', 'Impact'],
        'settings' => ['admin/settings.php', 'Settings'],
        'audit' => ['admin/audit-logs.php', 'Audit logs'],
    ];
}
