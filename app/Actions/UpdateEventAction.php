<?php

namespace App\Actions;

use App\Models\Event;
use App\Models\TicketType;
use Ace\Application;

class UpdateEventAction
{
    /**
     * Update and validate existing event model and its ticket types.
     */
    public function execute(array $data, int|string $hostId, Event $event): bool
    {
        $db = Application::$app->db->pdo;

        // Ensure host owns this event or user is an admin
        $isAdmin = hasRole('admin') || hasRole('super-admin');
        if ($event->organizer_id != $hostId && !$isAdmin) {
            $event->addError('organizer_id', 'Unauthorized event modification attempt.');
            return false;
        }

        // 1. Combine date and time
        $eventDate = $data['event_date'] ?? '';
        $eventTime = $data['event_time'] ?? '';
        $dateTimeStr = ($eventDate && $eventTime) ? "{$eventDate} {$eventTime}:00" : ($event->date ?? '');

        // Pass fee checkbox setting
        $passFee = isset($data['pass_fee']) ? 1 : 0;
        $allowPartialPayment = !empty($data['allow_partial_payment']) ? 1 : 0;
        $partialPaymentMinPercent = isset($data['partial_payment_min_percent']) ? max(10, min(90, (int)$data['partial_payment_min_percent'])) : 25;

        // 2. Handle custom_url & secure slug
        $customUrl = trim($data['custom_url'] ?? '');
        $eventName = trim($data['event_name'] ?? '');

        $slug = !empty($event->slug) ? $event->slug : generate_event_slug($eventName ?: $event->name, $event->id);

        if (empty($customUrl)) {
            $customUrl = $slug;
        } else {
            $customUrl = slugify($customUrl);
        }

        // Ensure slug uniqueness (excluding current event ID and events in the same recurrence series)
        $customUrl = $this->ensureUniqueSlugExcludingCurrent($customUrl, $event->id, $event->recurrence_group_id ?? null);

        // Location formatting: Venue, City
        $venue = trim($data['event_venue'] ?? '');
        $city = trim($data['event_city'] ?? '');
        $location = ($venue && $city) ? "{$venue}, {$city}" : ($venue ?: $city);
        if (empty($location)) {
            $location = $event->location;
        }

        $category = trim($data['event_category'] ?? $data['category'] ?? $event->category ?? 'Concerts');
        $flyerPageEnabled = !empty($data['flyer_page_enabled']) ? 1 : 0;

        // Recurrence parameters & conversion check
        $wasRecurring = !empty($event->is_recurring) && !empty($event->recurrence_group_id);
        $recurrenceUpdateScope = $data['recurrence_update_scope'] ?? 'this_only';
        $convertRecurring = !$wasRecurring && !empty($data['is_recurring']);
        $detachSingle = $wasRecurring && $recurrenceUpdateScope === 'detach_single';
        $convertToSingle = $wasRecurring && $recurrenceUpdateScope === 'convert_to_single';

        $occurrences = [];
        $originalGroupId = $event->recurrence_group_id ?? null;
        $recurrenceGroupId = $originalGroupId;
        $totalOccurrences = $event->recurrence_count ?? null;
        $recurrenceType = $event->recurrence_type ?? 'none';
        $recurrenceInterval = $event->recurrence_interval ?? 1;
        $recurrenceEndDate = $event->recurrence_end_date ?? null;
        $isRecurring = $event->is_recurring ?? 0;
        $recurrenceSequence = $event->recurrence_sequence ?? 1;

        if ($detachSingle || $convertToSingle) {
            if ($convertToSingle && !empty($originalGroupId)) {
                $paidSiblingsStmt = $db->prepare("
                    SELECT COUNT(*) FROM tickets t
                    INNER JOIN events e ON t.event_id = e.id
                    WHERE e.recurrence_group_id = :gid AND e.id != :id AND t.status IN ('Paid', 'Comped')
                ");
                $paidSiblingsStmt->execute([
                    'gid' => $originalGroupId,
                    'id' => $event->id
                ]);
                if ((int)$paidSiblingsStmt->fetchColumn() > 0) {
                    $event->addError('recurrence_update_scope', 'Cannot convert the entire series to a single event because ticket payments already exist on other dates. Choose "Detach this occurrence only" instead.');
                    return false;
                }
            }

            $isRecurring = 0;
            $recurrenceType = 'none';
            $recurrenceInterval = 1;
            $recurrenceEndDate = null;
            $totalOccurrences = null;
            $recurrenceGroupId = null;
            $recurrenceSequence = null;
        } elseif ($convertRecurring) {
            $recType = in_array($data['recurrence_type'] ?? '', ['daily', 'weekly', 'biweekly', 'monthly']) 
                ? $data['recurrence_type'] 
                : 'weekly';
            $recInterval = max(1, min(52, (int)($data['recurrence_interval'] ?? 1)));
            $recEndType = $data['recurrence_end_type'] ?? 'count';
            $recCount = isset($data['recurrence_count']) && is_numeric($data['recurrence_count']) 
                ? max(2, min(52, (int)$data['recurrence_count'])) 
                : 4;
            $recEndDate = !empty($data['recurrence_end_date']) ? date('Y-m-d 23:59:59', strtotime($data['recurrence_end_date'])) : null;

            try {
                $startDateObj = new \DateTime($dateTimeStr);
                $occurrences[] = $startDateObj->format('Y-m-d H:i:s');
                $maxOccurrences = 52;
                $targetCount = ($recEndType === 'count') ? $recCount : $maxOccurrences;
                $currentDate = clone $startDateObj;

                for ($i = 2; $i <= $targetCount; $i++) {
                    if ($recType === 'daily') {
                        $currentDate->modify("+{$recInterval} day");
                    } elseif ($recType === 'weekly') {
                        $currentDate->modify("+{$recInterval} week");
                    } elseif ($recType === 'biweekly') {
                        $weeks = $recInterval * 2;
                        $currentDate->modify("+{$weeks} week");
                    } elseif ($recType === 'monthly') {
                        $currentDate->modify("+{$recInterval} month");
                    }

                    if ($recEndType === 'date' && $recEndDate) {
                        if ($currentDate->getTimestamp() > strtotime($recEndDate)) {
                            break;
                        }
                    }

                    $occurrences[] = $currentDate->format('Y-m-d H:i:s');
                }

                $calcTotal = count($occurrences);
                if ($calcTotal > 1) {
                    $isRecurring = 1;
                    $recurrenceType = $recType;
                    $recurrenceInterval = $recInterval;
                    $recurrenceEndDate = $recEndDate;
                    $totalOccurrences = $calcTotal;
                    $recurrenceGroupId = 'REC-' . strtoupper(bin2hex(random_bytes(6)));
                    $recurrenceSequence = 1;
                }
            } catch (\Exception $e) {
                // Ignore schedule generation errors and proceed as non-recurring
            }
        }

        // Handle event image upload via UploadService
        // Isolate recurring event series images in their own dedicated directory
        $oldImage = $event->image ?? '';
        $newImageUploaded = false;
        $imagePath = $oldImage;
        if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadService = new \Ace\UploadService();
            if (!empty($recurrenceGroupId)) {
                $targetDir = function_exists('public_dir') 
                    ? public_dir('uploads/events/' . $recurrenceGroupId) 
                    : (Application::$ROOT_DIR . '/public/uploads/events/' . $recurrenceGroupId);
                $result = $uploadService->uploadFile($_FILES['event_image'], $targetDir, ['jpg', 'jpeg', 'png', 'webp', 'gif'], 5242880, 1600, 1200, 82);

                if (!$result['success']) {
                    $event->addError('image', 'Event cover image error: ' . $result['error']);
                    return false;
                }

                $imagePath = '/uploads/events/' . $recurrenceGroupId . '/' . $result['filename'];
            } else {
                $targetDir = function_exists('public_dir') 
                    ? public_dir('uploads/events') 
                    : (Application::$ROOT_DIR . '/public/uploads/events');
                $result = $uploadService->uploadFile($_FILES['event_image'], $targetDir, ['jpg', 'jpeg', 'png', 'webp', 'gif'], 5242880, 1600, 1200, 82);

                if (!$result['success']) {
                    $event->addError('image', 'Event cover image error: ' . $result['error']);
                    return false;
                }

                $imagePath = '/uploads/events/' . $result['filename'];
            }
            $newImageUploaded = true;
        } elseif ($convertRecurring && !empty($recurrenceGroupId) && !empty($oldImage)) {
            // If converting to recurring and not uploading a new file, copy existing image into series folder
            if (!str_starts_with($oldImage, 'http://') && !str_starts_with($oldImage, 'https://')) {
                $cleanOld = ltrim($oldImage, '/\\');
                $sourcePath = function_exists('public_dir') ? public_dir($cleanOld) : (Application::$ROOT_DIR . '/' . $cleanOld);
                if (file_exists($sourcePath) && is_file($sourcePath) && !str_contains($cleanOld, $recurrenceGroupId)) {
                    $targetDir = function_exists('public_dir') 
                        ? public_dir('uploads/events/' . $recurrenceGroupId) 
                        : (Application::$ROOT_DIR . '/public/uploads/events/' . $recurrenceGroupId);
                    \Ace\UploadService::ensureDirectory($targetDir);
                    $newFileName = basename($cleanOld);
                    $newDest = $targetDir . DIRECTORY_SEPARATOR . $newFileName;
                    if (@copy($sourcePath, $newDest)) {
                        $imagePath = '/uploads/events/' . $recurrenceGroupId . '/' . $newFileName;
                        (new DeleteEventAction())->deleteImageFileIfUnused($oldImage);
                    }
                }
            }
        }

        $eventData = [
            'name' => $eventName ?: $event->name,
            'description' => $data['event_description'] ?? $event->description,
            'category' => $category,
            'date' => $dateTimeStr,
            'location' => $location,
            'pass_fee' => $passFee,
            'allow_partial_payment' => $allowPartialPayment,
            'partial_payment_min_percent' => $partialPaymentMinPercent,
            'slug' => $slug,
            'custom_url' => $customUrl,
            'flyer_page_enabled' => $flyerPageEnabled,
            'image' => $imagePath,
            'is_recurring' => $isRecurring,
            'recurrence_type' => $recurrenceType,
            'recurrence_interval' => $recurrenceInterval,
            'recurrence_end_date' => $recurrenceEndDate,
            'recurrence_count' => $totalOccurrences,
            'recurrence_group_id' => $recurrenceGroupId,
            'recurrence_sequence' => $recurrenceSequence
        ];

        $event->loadData($eventData);

        if (!$event->validate()) {
            return false;
        }

        try {
            $db->beginTransaction();

            // Direct SQL update to update events record
            $updateStmt = $db->prepare("
                UPDATE events 
                SET name = :name, 
                    description = :description, 
                    category = :category,
                    date = :date, 
                    location = :location, 
                    pass_fee = :pass_fee, 
                    allow_partial_payment = :allow_partial_payment,
                    partial_payment_min_percent = :partial_payment_min_percent, 
                    slug = :slug,
                    custom_url = :custom_url,
                    flyer_page_enabled = :flyer_page_enabled,
                    image = :image,
                    is_recurring = :is_recurring,
                    recurrence_type = :recurrence_type,
                    recurrence_interval = :recurrence_interval,
                    recurrence_end_date = :recurrence_end_date,
                    recurrence_count = :recurrence_count,
                    recurrence_group_id = :recurrence_group_id,
                    recurrence_sequence = :recurrence_sequence,
                    updated_at = NOW()
                WHERE id = :id
            ");
            
            $success = $updateStmt->execute([
                'name' => $event->name,
                'description' => $event->description,
                'category' => $event->category,
                'date' => $event->date,
                'location' => $event->location,
                'pass_fee' => $event->pass_fee,
                'allow_partial_payment' => $allowPartialPayment,
                'partial_payment_min_percent' => $partialPaymentMinPercent,
                'slug' => $slug,
                'custom_url' => $event->custom_url,
                'flyer_page_enabled' => $flyerPageEnabled,
                'image' => $event->image,
                'is_recurring' => $isRecurring,
                'recurrence_type' => $recurrenceType,
                'recurrence_interval' => $recurrenceInterval,
                'recurrence_end_date' => $recurrenceEndDate,
                'recurrence_count' => $totalOccurrences,
                'recurrence_group_id' => $recurrenceGroupId,
                'recurrence_sequence' => $recurrenceSequence,
                'id' => $event->id
            ]);

            if (!$success) {
                $db->rollBack();
                $event->addError('id', 'Failed to update event in database.');
                return false;
            }

            // If converting the entire series back to a single normal event, delete sibling occurrences
            if ($convertToSingle && !empty($originalGroupId)) {
                $sibStmt = $db->prepare("SELECT id FROM events WHERE recurrence_group_id = :gid AND id != :current_id");
                $sibStmt->execute([
                    'gid' => $originalGroupId,
                    'current_id' => $event->id
                ]);
                $siblingIds = $sibStmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];
                foreach ($siblingIds as $sibId) {
                    $db->prepare("DELETE FROM ticket_types WHERE event_id = :event_id")->execute(['event_id' => $sibId]);
                    $db->prepare("DELETE FROM tickets WHERE event_id = :event_id")->execute(['event_id' => $sibId]);
                    $db->prepare("DELETE FROM event_staff_assignments WHERE event_id = :event_id")->execute(['event_id' => $sibId]);
                    $db->prepare("DELETE FROM promo_codes WHERE event_id = :event_id")->execute(['event_id' => $sibId]);
                    $db->prepare("DELETE FROM event_reviews WHERE event_id = :event_id")->execute(['event_id' => $sibId]);
                    $db->prepare("DELETE FROM event_guests WHERE event_id = :event_id")->execute(['event_id' => $sibId]);
                    $db->prepare("DELETE FROM event_referrals WHERE event_id = :event_id")->execute(['event_id' => $sibId]);
                    $db->prepare("DELETE FROM payouts WHERE event_id = :event_id AND status = 'pending'")->execute(['event_id' => $sibId]);
                    $db->prepare("DELETE FROM events WHERE id = :id")->execute(['id' => $sibId]);
                }
            }

            // Propagate changes to future occurrences if requested
            if ($wasRecurring && $recurrenceUpdateScope === 'all_future' && !empty($originalGroupId)) {
                $futureStmt = $db->prepare("
                    UPDATE events 
                    SET name = :name, 
                        description = :description, 
                        category = :category,
                        location = :location, 
                        custom_url = :custom_url,
                        slug = :slug,
                        pass_fee = :pass_fee, 
                    allow_partial_payment = :allow_partial_payment,
                    partial_payment_min_percent = :partial_payment_min_percent,
                        flyer_page_enabled = :flyer_page_enabled,
                        image = :image,
                        updated_at = NOW()
                    WHERE recurrence_group_id = :group_id 
                      AND recurrence_sequence > :current_sequence
                ");
                $futureStmt->execute([
                    'name' => $event->name,
                    'description' => $event->description,
                    'category' => $event->category,
                    'location' => $event->location,
                    'custom_url' => $customUrl,
                    'slug' => $slug,
                    'pass_fee' => $event->pass_fee,
                'allow_partial_payment' => $allowPartialPayment,
                'partial_payment_min_percent' => $partialPaymentMinPercent,
                    'flyer_page_enabled' => $flyerPageEnabled,
                    'image' => $event->image,
                    'group_id' => $event->recurrence_group_id,
                    'current_sequence' => (int)($event->recurrence_sequence ?? 1)
                ]);
            }

            // 3. Process Ticket Types update / insertion (only if ticket data was submitted)
            if (isset($data['ticket-name']) || isset($data['process_tickets'])) {
            $ticketIds = $data['ticket-id'] ?? [];
            $ticketNames = $data['ticket-name'] ?? [];
            $ticketPrices = $data['ticket-price'] ?? [];
            $ticketQtys = $data['ticket-qty'] ?? [];
            $ticketAdmits = $data['ticket-admits'] ?? [];
            $ticketMaxPerPerson = $data['ticket-max-per-person'] ?? [];
            $ticketKinds = $data['ticket-kind'] ?? [];
            $ticketSections = $data['ticket-section'] ?? [];
            $ticketRows = $data['ticket-row'] ?? [];
            $ticketSeatPrefixes = $data['ticket-seat-prefix'] ?? [];
            $ticketSeatStarts = $data['ticket-seat-start'] ?? [];
            $ticketSeatEnds = $data['ticket-seat-end'] ?? [];
            $ticketHasSeatings = $data['ticket-has-seating'] ?? [];
            $ticketDescriptions = $data['ticket-description'] ?? [];

            $submittedIds = [];

            foreach ($ticketNames as $index => $name) {
                $name = trim($name);
                if (empty($name)) continue;

                $price = isset($ticketPrices[$index]) ? (float)$ticketPrices[$index] : 0.00;
                $qty = isset($ticketQtys[$index]) ? (int)$ticketQtys[$index] : 0;
                $admits = isset($ticketAdmits[$index]) && is_numeric($ticketAdmits[$index]) ? max(1, (int)$ticketAdmits[$index]) : 1;
                $maxPerPerson = isset($ticketMaxPerPerson[$index]) && is_numeric($ticketMaxPerPerson[$index]) && (int)$ticketMaxPerPerson[$index] > 0 ? (int)$ticketMaxPerPerson[$index] : null;

                $kind = in_array($ticketKinds[$index] ?? '', ['standard', 'duo', 'group', 'seated']) ? $ticketKinds[$index] : 'standard';
                if ($kind === 'duo') {
                    $admits = max(2, $admits);
                }

                $sectionName = trim((string)($ticketSections[$index] ?? '')) ?: null;
                $rowName = trim((string)($ticketRows[$index] ?? '')) ?: null;
                $seatPrefix = trim((string)($ticketSeatPrefixes[$index] ?? '')) ?: null;
                $seatStart = isset($ticketSeatStarts[$index]) && is_numeric($ticketSeatStarts[$index]) ? (int)$ticketSeatStarts[$index] : null;
                $seatEnd = isset($ticketSeatEnds[$index]) && is_numeric($ticketSeatEnds[$index]) ? (int)$ticketSeatEnds[$index] : null;
                $hasSeating = (!empty($ticketHasSeatings[$index]) || $kind === 'seated' || !empty($sectionName)) ? 1 : 0;
                $description = trim((string)($ticketDescriptions[$index] ?? '')) ?: null;

                // Auto-calculate capacity from seat range if specified and qty is zero
                if ($hasSeating && $seatStart !== null && $seatEnd !== null && $seatEnd >= $seatStart && $qty <= 0) {
                    $qty = ($seatEnd - $seatStart) + 1;
                }

                // Auto-detect table/booth capacity if admits wasn't manually set
                if ($admits === 1 && preg_match('/(?:table|booth|group|cabana)\s+(?:for|of)\s+(\d+)/i', $name, $matches)) {
                    $admits = max(1, (int)$matches[1]);
                    if ($kind === 'standard') {
                        $kind = 'group';
                    }
                }

                $existingId = $ticketIds[$index] ?? null;

                if ($existingId && is_numeric($existingId)) {
                    // Never allow total capacity to drop below tickets already sold/taken.
                    $occupiedStmt = $db->prepare("SELECT COUNT(*) FROM tickets WHERE ticket_type_id = :tt_id AND status IN ('Paid', 'Comped', 'Layaway')");
                    $occupiedStmt->execute(['tt_id' => (int)$existingId]);
                    $occupied = (int)$occupiedStmt->fetchColumn();
                    if ($qty < $occupied) {
                        $qty = $occupied;
                    }

                    // Update existing tier
                    $updateTierStmt = $db->prepare("
                        UPDATE ticket_types 
                        SET name = :name, 
                            ticket_kind = :ticket_kind,
                            price = :price, 
                            capacity = :capacity, 
                            admits = :admits, 
                            max_per_person = :max_per_person,
                            section_name = :section_name,
                            row_name = :row_name,
                            seat_prefix = :seat_prefix,
                            seat_start = :seat_start,
                            seat_end = :seat_end,
                            has_seating = :has_seating,
                            description = :description
                        WHERE id = :id AND event_id = :event_id
                    ");
                    $updateTierStmt->execute([
                        'name' => $name,
                        'ticket_kind' => $kind,
                        'price' => $price,
                        'capacity' => $qty,
                        'admits' => $admits,
                        'max_per_person' => $maxPerPerson,
                        'section_name' => $sectionName,
                        'row_name' => $rowName,
                        'seat_prefix' => $seatPrefix,
                        'seat_start' => $seatStart,
                        'seat_end' => $seatEnd,
                        'has_seating' => $hasSeating,
                        'description' => $description,
                        'id' => $existingId,
                        'event_id' => $event->id
                    ]);
                    $submittedIds[] = (int)$existingId;
                } else {
                    // Create newly added tier
                    $insertTierStmt = $db->prepare("
                        INSERT INTO ticket_types (
                            event_id, name, ticket_kind, price, capacity, admits, 
                            max_per_person, section_name, row_name, seat_prefix, 
                            seat_start, seat_end, has_seating, description
                        ) VALUES (
                            :event_id, :name, :ticket_kind, :price, :capacity, :admits, 
                            :max_per_person, :section_name, :row_name, :seat_prefix, 
                            :seat_start, :seat_end, :has_seating, :description
                        )
                    ");
                    $insertTierStmt->execute([
                        'event_id' => $event->id,
                        'name' => $name,
                        'ticket_kind' => $kind,
                        'price' => $price,
                        'capacity' => $qty,
                        'admits' => $admits,
                        'max_per_person' => $maxPerPerson,
                        'section_name' => $sectionName,
                        'row_name' => $rowName,
                        'seat_prefix' => $seatPrefix,
                        'seat_start' => $seatStart,
                        'seat_end' => $seatEnd,
                        'has_seating' => $hasSeating,
                        'description' => $description
                    ]);
                    $submittedIds[] = (int)$db->lastInsertId();
                }
            }

            // Clean up deleted ticket types that have 0 sold tickets
            if (!empty($submittedIds)) {
                $inClause = implode(',', array_map('intval', $submittedIds));
                $deleteStmt = $db->prepare("
                    DELETE FROM ticket_types 
                    WHERE event_id = :event_id 
                      AND id NOT IN ({$inClause})
                      AND (SELECT COUNT(*) FROM tickets t WHERE t.ticket_type_id = ticket_types.id AND t.status IN ('Paid', 'Comped')) = 0
                ");
                $deleteStmt->execute(['event_id' => $event->id]);
            }
            }

            // 4. Process Special Guests (replace all only if guest data was submitted)
            if (isset($data['guest-name']) || isset($data['process_guests'])) {
                $guestNames = $data['guest-name'] ?? [];
                $guestRoles = $data['guest-role'] ?? [];
                $guestPhones = $data['guest-phone'] ?? [];
                $guestSocials = $data['guest-social'] ?? [];

                // Delete existing guests for this event and re-insert
                $db->prepare("DELETE FROM event_guests WHERE event_id = :event_id")->execute(['event_id' => $event->id]);

            foreach ($guestNames as $index => $gName) {
                $gName = trim($gName);
                if (empty($gName)) continue;

                $stmt = $db->prepare("INSERT INTO event_guests (event_id, name, role, phone, social) VALUES (:event_id, :name, :role, :phone, :social)");
                $stmt->execute([
                    'event_id' => $event->id,
                    'name' => $gName,
                    'role' => trim($guestRoles[$index] ?? ''),
                    'phone' => trim($guestPhones[$index] ?? ''),
                    'social' => trim($guestSocials[$index] ?? '')
                ]);
            }
            }

            // 4b. Process Ticket Add-Ons & Merchandise (only if addon data was submitted)
            if (isset($data['addon-name']) || isset($data['process_addons'])) {
                $addonIds = $data['addon-id'] ?? [];
            $addonNames = $data['addon-name'] ?? [];
            $addonPrices = $data['addon-price'] ?? [];
            $addonQtys = $data['addon-quantity'] ?? [];
            $addonDescs = $data['addon-description'] ?? [];
            $addonExistingImages = $data['addon-image-existing'] ?? [];
            $submittedAddonIds = [];

            $uploadService = new \Ace\UploadService();
            $addonsTargetDir = function_exists('public_dir') 
                ? public_dir('uploads/addons') 
                : (Application::$ROOT_DIR . '/public/uploads/addons');
            \Ace\UploadService::ensureDirectory($addonsTargetDir);

            foreach ($addonNames as $index => $aName) {
                $aName = trim($aName);
                if (empty($aName)) continue;

                $existingAddonId = $addonIds[$index] ?? null;
                $aPrice = isset($addonPrices[$index]) && is_numeric($addonPrices[$index]) ? max(0, (float)$addonPrices[$index]) : 0.00;
                $aQty = isset($addonQtys[$index]) && is_numeric($addonQtys[$index]) && (int)$addonQtys[$index] > 0 ? (int)$addonQtys[$index] : null;
                $aDesc = trim($addonDescs[$index] ?? '');

                // Process image upload via UploadService
                $imagePath = !empty($addonExistingImages[$index]) ? $addonExistingImages[$index] : null;
                if (isset($_FILES['addon-image']['name'][$index]) && $_FILES['addon-image']['error'][$index] === UPLOAD_ERR_OK) {
                    $fileItem = [
                        'name' => $_FILES['addon-image']['name'][$index],
                        'type' => $_FILES['addon-image']['type'][$index],
                        'tmp_name' => $_FILES['addon-image']['tmp_name'][$index],
                        'error' => $_FILES['addon-image']['error'][$index],
                        'size' => $_FILES['addon-image']['size'][$index]
                    ];
                    $uploadRes = $uploadService->uploadFile($fileItem, $addonsTargetDir, ['jpg', 'jpeg', 'png', 'webp', 'gif'], 5242880, 800, 800, 85);
                    if (!empty($uploadRes['success'])) {
                        $imagePath = '/uploads/addons/' . $uploadRes['filename'];
                    }
                }

                if ($existingAddonId && is_numeric($existingAddonId)) {
                    $updateAddonStmt = $db->prepare("
                        UPDATE event_addons 
                        SET name = :name, 
                            description = :description, 
                            price = :price, 
                            quantity = :quantity,
                            image = :image,
                            status = 'active'
                        WHERE id = :id AND event_id = :event_id
                    ");
                    $updateAddonStmt->execute([
                        'name' => $aName,
                        'description' => $aDesc,
                        'price' => $aPrice,
                        'quantity' => $aQty,
                        'image' => $imagePath,
                        'id' => $existingAddonId,
                        'event_id' => $event->id
                    ]);
                    $submittedAddonIds[] = (int)$existingAddonId;
                } else {
                    $insertAddonStmt = $db->prepare("
                        INSERT INTO event_addons (event_id, name, description, price, quantity, image, sold_count, status) 
                        VALUES (:event_id, :name, :description, :price, :quantity, :image, 0, 'active')
                    ");
                    $insertAddonStmt->execute([
                        'event_id' => $event->id,
                        'name' => $aName,
                        'description' => $aDesc,
                        'price' => $aPrice,
                        'quantity' => $aQty,
                        'image' => $imagePath
                    ]);
                    $submittedAddonIds[] = (int)$db->lastInsertId();
                }
            }

            // Clean up or archive deleted add-ons
            if (!empty($submittedAddonIds)) {
                $inClause = implode(',', array_map('intval', $submittedAddonIds));
                // Delete if zero sold
                $db->prepare("DELETE FROM event_addons WHERE event_id = :event_id AND id NOT IN ({$inClause}) AND sold_count = 0")
                   ->execute(['event_id' => $event->id]);
                // Archive if already sold
                $db->prepare("UPDATE event_addons SET status = 'archived' WHERE event_id = :event_id AND id NOT IN ({$inClause}) AND sold_count > 0")
                   ->execute(['event_id' => $event->id]);
            } else {
                // If user removed all add-ons
                $db->prepare("DELETE FROM event_addons WHERE event_id = :event_id AND sold_count = 0")
                   ->execute(['event_id' => $event->id]);
                $db->prepare("UPDATE event_addons SET status = 'archived' WHERE event_id = :event_id AND sold_count > 0")
                   ->execute(['event_id' => $event->id]);
            }
            }

            // 5. If converted to recurring series, spawn future occurrences (seq 2..N)
            if ($convertRecurring && count($occurrences) > 1) {
                // Fetch current ticket types for cloning
                $currTicketsStmt = $db->prepare("
                    SELECT name, ticket_kind, price, capacity, admits, max_per_person, 
                           section_name, row_name, seat_prefix, seat_start, seat_end, 
                           has_seating, description 
                    FROM ticket_types 
                    WHERE event_id = :event_id
                ");
                $currTicketsStmt->execute(['event_id' => $event->id]);
                $clonableTickets = $currTicketsStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

                // Fetch current guests for cloning
                $currGuestsStmt = $db->prepare("SELECT name, role, phone, social FROM event_guests WHERE event_id = :event_id");
                $currGuestsStmt->execute(['event_id' => $event->id]);
                $clonableGuests = $currGuestsStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

                // Fetch current add-ons for cloning
                $currAddonsStmt = $db->prepare("SELECT name, description, price, quantity, image FROM event_addons WHERE event_id = :event_id AND status = 'active'");
                $currAddonsStmt->execute(['event_id' => $event->id]);
                $clonableAddons = $currAddonsStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

                for ($seq = 2; $seq <= $totalOccurrences; $seq++) {
                    $occDate = $occurrences[$seq - 1];

                    $occEvent = new Event();
                    $occEventData = [
                        'name' => $eventName ?: $event->name,
                        'description' => $data['event_description'] ?? $event->description,
                        'category' => $category,
                        'date' => $occDate,
                        'location' => $location,
                        'organizer_id' => $event->organizer_id,
                        'status' => 'published',
                        'pass_fee' => $passFee,
            'allow_partial_payment' => $allowPartialPayment,
            'partial_payment_min_percent' => $partialPaymentMinPercent,
                        'slug' => $slug,
                        'custom_url' => $customUrl,
                        'flyer_page_enabled' => $flyerPageEnabled,
                        'image' => $imagePath,
                        'is_recurring' => 1,
                        'recurrence_type' => $recurrenceType,
                        'recurrence_interval' => $recurrenceInterval,
                        'recurrence_end_date' => $recurrenceEndDate,
                        'recurrence_count' => $totalOccurrences,
                        'recurrence_group_id' => $recurrenceGroupId,
                        'recurrence_sequence' => $seq
                    ];

                    $occEvent->loadData($occEventData);
                    if ($occEvent->save()) {
                        // Clone ticket types
                        foreach ($clonableTickets as $tRow) {
                            $stmt = $db->prepare("
                                INSERT INTO ticket_types (
                                    event_id, name, ticket_kind, price, capacity, admits, 
                                    max_per_person, section_name, row_name, seat_prefix, 
                                    seat_start, seat_end, has_seating, description
                                ) VALUES (
                                    :event_id, :name, :ticket_kind, :price, :capacity, :admits, 
                                    :max_per_person, :section_name, :row_name, :seat_prefix, 
                                    :seat_start, :seat_end, :has_seating, :description
                                )
                            ");
                            $stmt->execute([
                                'event_id' => $occEvent->id,
                                'name' => $tRow['name'],
                                'ticket_kind' => $tRow['ticket_kind'] ?? 'standard',
                                'price' => $tRow['price'],
                                'capacity' => $tRow['capacity'],
                                'admits' => $tRow['admits'],
                                'max_per_person' => $tRow['max_per_person'],
                                'section_name' => $tRow['section_name'] ?? null,
                                'row_name' => $tRow['row_name'] ?? null,
                                'seat_prefix' => $tRow['seat_prefix'] ?? null,
                                'seat_start' => $tRow['seat_start'] ?? null,
                                'seat_end' => $tRow['seat_end'] ?? null,
                                'has_seating' => $tRow['has_seating'] ?? 0,
                                'description' => $tRow['description'] ?? null
                            ]);
                        }

                        // Clone special guests
                        foreach ($clonableGuests as $gRow) {
                            $stmt = $db->prepare("INSERT INTO event_guests (event_id, name, role, phone, social) VALUES (:event_id, :name, :role, :phone, :social)");
                            $stmt->execute([
                                'event_id' => $occEvent->id,
                                'name' => $gRow['name'],
                                'role' => $gRow['role'],
                                'phone' => $gRow['phone'],
                                'social' => $gRow['social']
                            ]);
                        }

                        // Clone ticket add-ons
                        foreach ($clonableAddons as $aRow) {
                            $stmt = $db->prepare("INSERT INTO event_addons (event_id, name, description, price, quantity, image, sold_count, status) VALUES (:event_id, :name, :description, :price, :quantity, :image, 0, 'active')");
                            $stmt->execute([
                                'event_id' => $occEvent->id,
                                'name' => $aRow['name'],
                                'description' => $aRow['description'],
                                'price' => $aRow['price'],
                                'quantity' => $aRow['quantity'],
                                'image' => $aRow['image'] ?? null
                            ]);
                        }
                    }
                }
            }

            // 5b. Save staffing assistance request if opted-in
            if (!empty($data['request_staffing'])) {
                $staffRolesInput = $data['staff_roles'] ?? [];
                $rolesRequested = [];
                
                $roleMeta = [
                    'ticket-scanner' => ['name' => 'Ticket Scanner', 'icon' => '🎫', 'role_id' => 5],
                    'organizer-staff' => ['name' => 'Organizer Staff / Usher', 'icon' => '🏷️', 'role_id' => 4],
                    'customer-support' => ['name' => 'Customer Support Lead', 'icon' => '🎧', 'role_id' => 8],
                    'technical-ops' => ['name' => 'Technical Operations', 'icon' => '⚙️', 'role_id' => 9],
                    'finance-manager' => ['name' => 'Finance & Box Office', 'icon' => '💼', 'role_id' => 7],
                ];

                foreach ($staffRolesInput as $slugKey => $item) {
                    if (!empty($item['selected'])) {
                        $qty = max(1, min(20, (int)($item['qty'] ?? 1)));
                        $meta = $roleMeta[$slugKey] ?? ['name' => ucwords(str_replace('-', ' ', $slugKey)), 'icon' => '👤', 'role_id' => 4];
                        $rolesRequested[] = [
                            'slug' => $slugKey,
                            'role_id' => $meta['role_id'],
                            'name' => $meta['name'],
                            'icon' => $meta['icon'],
                            'quantity' => $qty,
                        ];
                    }
                }

                if (!empty($rolesRequested)) {
                    $notes = trim($data['staff_notes'] ?? '');
                    $existStaffStmt = $db->prepare("SELECT id FROM event_staff_requests WHERE event_id = :event_id AND status = 'pending' LIMIT 1");
                    $existStaffStmt->execute(['event_id' => $event->id]);
                    $existingReqId = $existStaffStmt->fetchColumn();

                    if ($existingReqId) {
                        $updateStaffStmt = $db->prepare("UPDATE event_staff_requests SET roles_requested = :roles_requested, notes = :notes WHERE id = :id");
                        $updateStaffStmt->execute([
                            'roles_requested' => json_encode($rolesRequested),
                            'notes' => $notes,
                            'id' => $existingReqId
                        ]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO event_staff_requests (event_id, host_id, roles_requested, notes, status) VALUES (:event_id, :host_id, :roles_requested, :notes, 'pending')");
                        $stmt->execute([
                            'event_id' => $event->id,
                            'host_id' => $hostId,
                            'roles_requested' => json_encode($rolesRequested),
                            'notes' => $notes,
                        ]);
                    }
                }
            }

            $db->commit();

            // Clean up old image from disk ONLY if it is not used by any other event/occurrence
            if ($newImageUploaded && !empty($oldImage) && $oldImage !== $imagePath) {
                (new DeleteEventAction())->deleteImageFileIfUnused($oldImage);
            }

            return true;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            \Ace\Logger::error("Event update failed for event {$event->id}: " . $e->getMessage());
            $event->addError('id', 'An unexpected database error occurred while saving: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Ensure slug uniqueness excluding current event and events in the same recurring series.
     */
    private function ensureUniqueSlugExcludingCurrent(string $slug, int|string $currentEventId, ?string $recurrenceGroupId = null): string
    {
        $db = Application::$app->db->pdo;
        $originalSlug = $slug;
        $counter = 0;

        while (true) {
            if (!empty($recurrenceGroupId)) {
                $stmt = $db->prepare("SELECT COUNT(*) FROM events WHERE custom_url = :slug AND id != :id AND (recurrence_group_id IS NULL OR recurrence_group_id != :gid)");
                $stmt->execute(['slug' => $slug, 'id' => $currentEventId, 'gid' => $recurrenceGroupId]);
            } else {
                $stmt = $db->prepare("SELECT COUNT(*) FROM events WHERE custom_url = :slug AND id != :id");
                $stmt->execute(['slug' => $slug, 'id' => $currentEventId]);
            }

            if ($stmt->fetchColumn() == 0) {
                break;
            }

            $counter++;
            $slug = $originalSlug . '-' . $counter;
        }

        return $slug;
    }
}
