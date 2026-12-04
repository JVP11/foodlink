<?php

function listing_by_id(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT fl.*, o.name AS provider_name, o.verification_status AS provider_verification, o.town AS org_town
         FROM food_listings fl
         JOIN organizations o ON o.id = fl.organization_id
         WHERE fl.id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function listing_remaining(array $listing): int
{
    return max(0, (int) $listing['available_portions']);
}

function listing_is_reservable(array $listing): array
{
    if (!in_array($listing['status'], ['available'], true)) {
        return [false, 'This listing is not available for reservation.'];
    }
    if (strtotime((string) $listing['collection_deadline']) < time()) {
        return [false, 'The collection deadline has passed.'];
    }
    if ((int) $listing['available_portions'] < 1) {
        return [false, 'No portions remain.'];
    }
    if (empty($listing['storage_details']) || empty($listing['preparation_at'])) {
        return [false, 'This listing is missing required handling information.'];
    }
    if (($listing['provider_verification'] ?? '') !== 'verified') {
        return [false, 'The provider organization is not yet verified.'];
    }
    return [true, ''];
}

function create_listing(int $userId, int $orgId, array $data, ?array $file = null): array
{
    $errors = validate_required($data, [
        'title' => 'Title',
        'description' => 'Description',
        'meal_category' => 'Meal category',
        'food_type' => 'Food type',
        'available_portions' => 'Available portions',
        'preparation_at' => 'Preparation date/time',
        'pickup_start_at' => 'Pickup start time',
        'collection_deadline' => 'Collection deadline',
        'pickup_location' => 'Pickup location',
        'town' => 'Town',
        'storage_details' => 'Storage and handling details',
    ]);

    $portions = (int) ($data['available_portions'] ?? 0);
    if ($portions < 1) {
        $errors['available_portions'] = 'Portions must be at least 1.';
    }

    $meal = str_clean($data['meal_category'] ?? '', 20);
    if (!in_array($meal, ['lunch', 'dinner'], true)) {
        $errors['meal_category'] = 'Meal category must be lunch or dinner.';
    }

    $prep = strtotime((string) ($data['preparation_at'] ?? ''));
    $pickup = strtotime((string) ($data['pickup_start_at'] ?? ''));
    $deadline = strtotime((string) ($data['collection_deadline'] ?? ''));
    if (!$prep || !$pickup || !$deadline) {
        $errors['preparation_at'] = 'Provide valid preparation, pickup, and deadline times.';
    } elseif ($deadline <= $pickup) {
        $errors['collection_deadline'] = 'Collection deadline must be after pickup start.';
    }

    $photo = null;
    if ($file && (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
        $up = safe_upload($file, 'food');
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        } else {
            $photo = $up['path'];
        }
    } elseif (!empty($data['_stock_photo_path'])) {
        $stockRel = (string) $data['_stock_photo_path'];
        $base = basename($stockRel);
        $full = dirname(__DIR__) . '/assets/images/food/' . $base;
        if (is_file($full) && preg_match('/\.(jpe?g|png|webp)$/i', $base)) {
            $photo = 'assets/images/food/' . $base;
        }
    }

    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $publish = (($data['publish'] ?? '') === '1');
    $asAdmin = !empty($data['_admin_direct']);
    // Users submit for review; only admin can publish live immediately.
    if ($asAdmin) {
        $status = $publish ? 'available' : 'draft';
    } else {
        $status = $publish ? 'pending_review' : 'draft';
    }
    $area = app_config()['service_area'];

    $stmt = db()->prepare(
        'INSERT INTO food_listings
        (organization_id, provider_user_id, title, description, meal_category, food_type, available_portions, reserved_portions,
         preparation_at, pickup_start_at, collection_deadline, pickup_location, town, district, state, latitude, longitude,
         storage_details, allergens, photo_path, status, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
    );
    $stmt->execute([
        $orgId,
        $userId,
        str_clean($data['title'], 160),
        str_clean($data['description'], 2000),
        $meal,
        str_clean($data['food_type'], 80),
        $portions,
        date('Y-m-d H:i:s', $prep),
        date('Y-m-d H:i:s', $pickup),
        date('Y-m-d H:i:s', $deadline),
        str_clean($data['pickup_location'], 255),
        str_clean($data['town'] ?? $area['default_town'], 100),
        str_clean($data['district'] ?? $area['default_district'], 100),
        str_clean($data['state'] ?? $area['default_state'], 100),
        ($data['latitude'] ?? '') !== '' ? $data['latitude'] : null,
        ($data['longitude'] ?? '') !== '' ? $data['longitude'] : null,
        str_clean($data['storage_details'], 1000),
        str_clean($data['allergens'] ?? '', 255) ?: null,
        $photo,
        $status,
    ]);

    $id = (int) db()->lastInsertId();
    audit_log('listing.create', 'food_listing', $id, ['status' => $status]);
    record_data_entry(
        'listing_submitted',
        $publish ? 'Listing submitted for admin approval' : 'Listing draft saved',
        'food_listing',
        $id,
        $userId,
        null,
        ['status' => $status]
    );

    if (!$asAdmin && $publish) {
        $payload = listing_payload_from_post($data, $photo);
        $req = submit_change_request(
            'listing_create',
            'food_listing',
            $id,
            $userId,
            $orgId,
            $payload,
            null,
            str_clean($data['request_message'] ?? '', 500) ?: null
        );
        return [
            'ok' => true,
            'id' => $id,
            'pending_review' => true,
            'change_request_id' => $req['id'] ?? null,
        ];
    }

    return ['ok' => true, 'id' => $id, 'pending_review' => false];
}

function update_listing(int $listingId, int $userId, array $data, ?array $file = null): array
{
    $listing = listing_by_id($listingId);
    $asAdmin = !empty($data['_admin_direct']);
    if (!$listing) {
        return ['ok' => false, 'errors' => ['form' => 'Listing not found or access denied.']];
    }
    if (!$asAdmin && (int) $listing['provider_user_id'] !== $userId) {
        return ['ok' => false, 'errors' => ['form' => 'Listing not found or access denied.']];
    }
    if (in_array($listing['status'], ['completed', 'suspended'], true) && !$asAdmin) {
        return ['ok' => false, 'errors' => ['form' => 'This listing can no longer be edited.']];
    }

    $errors = validate_required($data, [
        'title' => 'Title',
        'description' => 'Description',
        'meal_category' => 'Meal category',
        'food_type' => 'Food type',
        'available_portions' => 'Available portions',
        'preparation_at' => 'Preparation date/time',
        'pickup_start_at' => 'Pickup start time',
        'collection_deadline' => 'Collection deadline',
        'pickup_location' => 'Pickup location',
        'town' => 'Town',
        'storage_details' => 'Storage and handling details',
    ]);

    $portions = (int) ($data['available_portions'] ?? 0);
    $reserved = (int) $listing['reserved_portions'];
    if ($portions < 0) {
        $errors['available_portions'] = 'Available portions cannot be negative.';
    }

    $photo = $listing['photo_path'];
    if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = safe_upload($file, 'food');
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        } else {
            $photo = $up['path'];
        }
    }

    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    // Non-admin: draft-only direct edit; live/pending listings need admin approval.
    if (!$asAdmin && $listing['status'] !== 'draft') {
        $payload = listing_payload_from_post($data, $photo);
        $req = submit_change_request(
            'listing_update',
            'food_listing',
            $listingId,
            $userId,
            (int) $listing['organization_id'],
            $payload,
            listing_snapshot($listing),
            str_clean($data['request_message'] ?? '', 500) ?: null
        );
        if (!$req['ok']) {
            return ['ok' => false, 'errors' => $req['errors'] ?? ['form' => 'Could not submit change request.']];
        }
        return [
            'ok' => true,
            'id' => $listingId,
            'pending_review' => true,
            'change_request_id' => $req['id'],
        ];
    }

    // Draft (user) or admin direct update.
    $status = $listing['status'];
    if (($data['publish'] ?? '') === '1') {
        $status = $asAdmin ? 'available' : 'pending_review';
    }
    if ($portions === 0 && $reserved > 0 && $status === 'available') {
        $status = 'fully_reserved';
    } elseif ($portions > 0 && $status === 'fully_reserved') {
        $status = 'available';
    }

    $stmt = db()->prepare(
        'UPDATE food_listings SET
            title = ?, description = ?, meal_category = ?, food_type = ?, available_portions = ?,
            preparation_at = ?, pickup_start_at = ?, collection_deadline = ?, pickup_location = ?,
            town = ?, district = ?, state = ?, latitude = ?, longitude = ?, storage_details = ?,
            allergens = ?, photo_path = ?, status = ?, updated_at = NOW()
         WHERE id = ?'
    );
    $area = app_config()['service_area'];
    $stmt->execute([
        str_clean($data['title'], 160),
        str_clean($data['description'], 2000),
        str_clean($data['meal_category'], 20),
        str_clean($data['food_type'], 80),
        $portions,
        date('Y-m-d H:i:s', strtotime((string) $data['preparation_at'])),
        date('Y-m-d H:i:s', strtotime((string) $data['pickup_start_at'])),
        date('Y-m-d H:i:s', strtotime((string) $data['collection_deadline'])),
        str_clean($data['pickup_location'], 255),
        str_clean($data['town'] ?? $area['default_town'], 100),
        str_clean($data['district'] ?? $area['default_district'], 100),
        str_clean($data['state'] ?? $area['default_state'], 100),
        ($data['latitude'] ?? '') !== '' ? $data['latitude'] : null,
        ($data['longitude'] ?? '') !== '' ? $data['longitude'] : null,
        str_clean($data['storage_details'], 1000),
        str_clean($data['allergens'] ?? '', 255) ?: null,
        $photo,
        $status,
        $listingId,
    ]);

    audit_log('listing.update', 'food_listing', $listingId, ['status' => $status, 'admin' => $asAdmin]);
    record_data_entry(
        $asAdmin ? 'listing_admin_update' : 'listing_draft_update',
        $asAdmin ? 'Admin updated listing' : 'Draft listing updated',
        'food_listing',
        $listingId,
        $userId
    );

    if (!$asAdmin && $status === 'pending_review') {
        $payload = listing_payload_from_post($data, $photo);
        $req = submit_change_request(
            'listing_create',
            'food_listing',
            $listingId,
            $userId,
            (int) $listing['organization_id'],
            $payload,
            listing_snapshot($listing),
            str_clean($data['request_message'] ?? '', 500) ?: null
        );
        return [
            'ok' => true,
            'id' => $listingId,
            'pending_review' => true,
            'change_request_id' => $req['id'] ?? null,
        ];
    }

    return ['ok' => true, 'id' => $listingId, 'pending_review' => false];
}

function withdraw_listing(int $listingId, int $userId, bool $asAdmin = false, ?string $message = null): array
{
    $listing = listing_by_id($listingId);
    if (!$listing) {
        return ['ok' => false, 'error' => 'Listing not found.'];
    }
    if (!$asAdmin && (int) $listing['provider_user_id'] !== $userId) {
        return ['ok' => false, 'error' => 'Access denied.'];
    }
    if (!in_array($listing['status'], ['draft', 'available', 'fully_reserved', 'pending_review'], true)) {
        return ['ok' => false, 'error' => 'This listing cannot be withdrawn.'];
    }

    if ($asAdmin || $listing['status'] === 'draft') {
        $stmt = db()->prepare(
            "UPDATE food_listings SET status = 'withdrawn', updated_at = NOW() WHERE id = ?"
        );
        $stmt->execute([$listingId]);
        audit_log('listing.withdraw', 'food_listing', $listingId, ['admin' => $asAdmin]);
        record_data_entry(
            $asAdmin ? 'listing_admin_withdraw' : 'listing_draft_withdraw',
            $asAdmin ? 'Admin withdrew listing' : 'Draft listing withdrawn',
            'food_listing',
            $listingId,
            $userId
        );
        return ['ok' => true, 'pending_review' => false];
    }

    $req = submit_change_request(
        'listing_withdraw',
        'food_listing',
        $listingId,
        $userId,
        (int) $listing['organization_id'],
        ['reason' => $message ?: 'User requested withdrawal'],
        listing_snapshot($listing),
        $message
    );
    if (!$req['ok']) {
        return ['ok' => false, 'error' => 'Could not submit withdraw request.'];
    }
    return ['ok' => true, 'pending_review' => true, 'change_request_id' => $req['id']];
}

function admin_delete_listing(int $listingId, int $adminId): array
{
    $listing = listing_by_id($listingId);
    if (!$listing) {
        return ['ok' => false, 'error' => 'Listing not found.'];
    }

    // Soft-delete via withdrawn; keep history.
    db()->prepare("UPDATE food_listings SET status = 'withdrawn', updated_at = NOW() WHERE id = ?")
        ->execute([$listingId]);
    cancel_pending_change_requests('listing_update', 'food_listing', $listingId, (int) $listing['provider_user_id']);
    cancel_pending_change_requests('listing_create', 'food_listing', $listingId, (int) $listing['provider_user_id']);
    cancel_pending_change_requests('listing_withdraw', 'food_listing', $listingId, (int) $listing['provider_user_id']);

    audit_log('listing.admin_delete', 'food_listing', $listingId);
    record_data_entry('listing_admin_delete', 'Admin deleted (withdrawn) listing', 'food_listing', $listingId, $adminId);
    create_notification(
        (int) $listing['provider_user_id'],
        'listing_withdrawn',
        'Listing removed by admin',
        (string) $listing['title'],
        url('provider/listings.php')
    );
    return ['ok' => true];
}

function search_listings(array $filters = [], int $page = 1, int $perPage = 9): array
{
    $where = ["fl.status = 'available'", 'fl.collection_deadline > NOW()', "o.verification_status = 'verified'"];
    $params = [];

    if (!empty($filters['q'])) {
        $where[] = '(fl.title LIKE ? OR fl.description LIKE ? OR fl.food_type LIKE ?)';
        $q = '%' . $filters['q'] . '%';
        $params[] = $q;
        $params[] = $q;
        $params[] = $q;
    }
    if (!empty($filters['meal_category']) && in_array($filters['meal_category'], ['lunch', 'dinner'], true)) {
        $where[] = 'fl.meal_category = ?';
        $params[] = $filters['meal_category'];
    }
    if (!empty($filters['town'])) {
        $where[] = 'fl.town LIKE ?';
        $params[] = '%' . $filters['town'] . '%';
    }
    if (!empty($filters['district'])) {
        $where[] = 'fl.district LIKE ?';
        $params[] = '%' . $filters['district'] . '%';
    }

    $sqlWhere = implode(' AND ', $where);
    $countStmt = db()->prepare("SELECT COUNT(*) FROM food_listings fl JOIN organizations o ON o.id = fl.organization_id WHERE $sqlWhere");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $p = paginate($total, $page, $perPage);

    $sql = "SELECT fl.*, o.name AS provider_name, o.verification_status AS provider_verification
            FROM food_listings fl
            JOIN organizations o ON o.id = fl.organization_id
            WHERE $sqlWhere
            ORDER BY fl.collection_deadline ASC
            LIMIT {$p['per_page']} OFFSET {$p['offset']}";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return ['items' => $stmt->fetchAll(), 'pagination' => $p];
}
