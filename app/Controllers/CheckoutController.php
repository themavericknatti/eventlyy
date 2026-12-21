<?php

/**
 * CheckoutController
 *
 * Handles checkout preparation, ticket pricing & fee calculations, payment gateway integration (Paystack),
 * ticket generation, and order confirmation.
 *
 * @package Evently
 * @subpackage Controllers/Checkout
 * @author Your Name <Celio Natti>
 * @license MIT License
 * @version 1.0.0
 */

namespace App\Controllers;

use Ace\Application;
use Ace\Controller;
use Ace\Request;
use Ace\PaystackService;

class CheckoutController extends Controller
{
    /**
     * Display Checkout Page with Event Details and Order Summary.
     */
    public function checkout(Request $request, $event_id = null): string
    {
        $data = $request->getBody();
        $eventId = $event_id ?: ($data['event_id'] ?? null);

        $db = Application::$app->db->pdo;

        // If no event_id, pick first active published event
        if (!$eventId) {
            $eventId = $db->query("SELECT id FROM events WHERE status = 'published' ORDER BY id ASC LIMIT 1")->fetchColumn();
        }

        if (!$eventId) {
            Application::$app->session->setFlash('error', 'No active event available for checkout.');
            return redirect('/') ?: '';
        }

        // Fetch event info (resolves specific ID or active recurring occurrence)
        $event = $this->resolveCheckoutEvent($eventId);

        if (!$event) {
            throw new \Exception("Event not found.", 404);
        }

        $eventDate = strtotime($event['date'] ?? '');
        $liveWindowEnd = $eventDate ? $eventDate + (event_completion_hours() * 3600) : 0;
        $isCompleted = ($eventDate && time() > $liveWindowEnd) || in_array(strtolower($event['status'] ?? ''), ['completed', 'past', 'cancelled']);
        if ($isCompleted) {
            Application::$app->session->setFlash('error', 'Ticket sales are closed for concluded events.');
            redirect(event_url($event));
            return '';
        }

        // Fetch ticket types for event
        $stmt = $db->prepare("
            SELECT tt.*,
                   (SELECT COUNT(*) FROM tickets t WHERE t.ticket_type_id = tt.id AND t.status IN ('Paid', 'Comped', 'Layaway')) as sold
            FROM ticket_types tt
            WHERE tt.event_id = :event_id
            ORDER BY tt.price ASC
        ");
        $stmt->execute(['event_id' => $event['id']]);
        $ticketTypes = $stmt->fetchAll() ?: [];

        // Fetch active add-ons & merchandise for event
        $addonStmt = $db->prepare("
            SELECT ea.*,
                   (SELECT COUNT(*) FROM order_addons oa WHERE oa.addon_id = ea.id AND oa.redemption_status != 'cancelled') as total_sold
            FROM event_addons ea
            WHERE ea.event_id = :event_id AND ea.status = 'active'
            ORDER BY ea.price ASC, ea.id ASC
        ");
        $addonStmt->execute(['event_id' => $event['id']]);
        $eventAddons = $addonStmt->fetchAll() ?: [];

        // Parse ticket quantities from GET or POST
        $qtyMap = $data['qty'] ?? [];
        $selectedItems = [];
        $subtotal = 0.00;

        foreach ($ticketTypes as $index => $tt) {
            $ttId = $tt['id'];
            $qty = isset($qtyMap[$ttId]) ? (int)$qtyMap[$ttId] : 0;

            if ($qty > 0) {
                $admits = max(1, (int)($tt['admits'] ?? 1));
                $itemSubtotal = (float)$tt['price'] * $qty;
                $subtotal += $itemSubtotal;
                $hasSeating = !empty($tt['has_seating']) || !empty($tt['section_name']);
                $seatStart = (isset($tt['seat_start']) && is_numeric($tt['seat_start'])) ? (int)$tt['seat_start'] : ($hasSeating ? 1 : null);
                $seatEnd = (isset($tt['seat_end']) && is_numeric($tt['seat_end'])) ? (int)$tt['seat_end'] : null;

                $occupiedSeats = [];
                if ($hasSeating) {
                    $occupiedSeats = \App\Models\Ticket::getOccupiedSeatNumbers((int)$tt['id']);
                }

                $selectedItems[] = [
                    'ticket_type_id' => $tt['id'],
                    'name' => $tt['name'],
                    'price' => (float)$tt['price'],
                    'qty' => $qty,
                    'admits' => $admits,
                    'total_passes' => $qty * $admits,
                    'subtotal' => $itemSubtotal,
                    'ticket_kind' => $tt['ticket_kind'] ?? 'standard',
                    'section_name' => $tt['section_name'] ?? null,
                    'row_name' => $tt['row_name'] ?? null,
                    'seat_prefix' => $tt['seat_prefix'] ?? null,
                    'seat_start' => $seatStart,
                    'seat_end' => $seatEnd,
                    'has_seating' => $hasSeating,
                    'occupied_seats' => $occupiedSeats,
                    'description' => $tt['description'] ?? null
                ];
            }
        }

        // Fee calculation: dynamic platform fee from admin settings (default 5%)
        $passFee = !empty($event['pass_fee']);
        $platformFeePercent = (float)get_setting('platform_fee', 5);
        $fee = ($passFee && $subtotal > 0) ? ($subtotal * ($platformFeePercent / 100)) : 0.00;
        $extraCharge = $subtotal > 0 ? (float)get_setting('extra_charge', 100.00) : 0.00;
        $totalAmount = $subtotal > 0 ? max(0, $subtotal + $fee + $extraCharge) : 0.00;

        // Current logged-in user defaults if available
        $currentUser = Application::$app->user;

        // Track referral if ?ref= is present in checkout query string
        $refCode = trim($_GET['ref'] ?? ($data['ref'] ?? ''));
        if (!empty($refCode)) {
            $refStmt = $db->prepare("SELECT id, referral_code FROM event_referrals WHERE event_id = :event_id AND referral_code = :code AND status = 'active' LIMIT 1");
            $refStmt->execute(['event_id' => $event['id'], 'code' => strtolower($refCode)]);
            $referral = $refStmt->fetch();
            if ($referral) {
                $refId = (int)$referral['id'];
                $visitSessionKey = 'ref_visited_' . $event['id'] . '_' . $refId;
                if (!Application::$app->session->get($visitSessionKey)) {
                    \App\Models\EventReferral::recordVisit($refId, true);
                    Application::$app->session->set($visitSessionKey, time());
                }
                Application::$app->session->set('event_ref_' . $event['id'], $refId);
                if (!headers_sent()) {
                    @setcookie('event_ref_' . $event['id'], (string)$refId, time() + (86400 * 30), '/');
                    @setcookie('event_ref_code_' . $event['id'], (string)$referral['referral_code'], time() + (86400 * 30), '/');
                }
            }
        } else {
            // Restore from session or 30-day cookie if visitor previously clicked referral link
            $savedRefId = Application::$app->session->get('event_ref_' . $event['id']) ?? ($_COOKIE['event_ref_' . $event['id']] ?? null);
            if ($savedRefId) {
                $refStmt = $db->prepare("SELECT referral_code FROM event_referrals WHERE id = :id AND status = 'active' LIMIT 1");
                $refStmt->execute(['id' => (int)$savedRefId]);
                $refCode = $refStmt->fetchColumn() ?: '';
            }
        }

        // Check available event credits for logged-in user
        $userCredits = [];
        $totalCreditBalance = 0.00;
        if ($currentUser && !empty($currentUser->email)) {
            $userCredits = \App\Models\LayawayCredit::findAvailableByEmail($currentUser->email, (int)$currentUser->id);
            $totalCreditBalance = \App\Models\LayawayCredit::getTotalAvailable($currentUser->email, (int)$currentUser->id);
        }

        return $this->render('checkout', [
            'title' => 'Checkout - ' . $event['name'],
            'event' => $event,
            'selectedItems' => $selectedItems,
            'subtotal' => $subtotal,
            'fee' => $fee,
            'passFee' => $passFee,
            'platformFeePercent' => $platformFeePercent,
            'extraCharge' => $extraCharge,
            'totalAmount' => $totalAmount,
            'currentUser' => $currentUser,
            'qtyMap' => $qtyMap,
            'refCode' => $refCode,
            'eventAddons' => $eventAddons,
            'userCredits' => $userCredits,
            'totalCreditBalance' => $totalCreditBalance
        ]);
    }

    /**
     * Display Dedicated Flyer Checkout Page matching the cinema flyer poster aesthetic.
     */
    public function flyerCheckout(Request $request, $event_id = null): string
    {
        $data = $request->getBody();
        $eventId = $event_id ?: ($data['event_id'] ?? null);

        $db = Application::$app->db->pdo;

        if (!$eventId) {
            $eventId = $db->query("SELECT id FROM events WHERE status = 'published' AND flyer_page_enabled = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        }

        if (!$eventId) {
            Application::$app->session->setFlash('error', 'No active event available for checkout.');
            return redirect('/') ?: '';
        }

        // Fetch event info (resolves specific ID or active recurring occurrence)
        $event = $this->resolveCheckoutEvent($eventId);

        if (!$event) {
            throw new \Exception("Event not found.", 404);
        }

        // If flyer page is not enabled for this event, redirect to standard checkout
        if (empty($event['flyer_page_enabled'])) {
            return redirect('/checkout/' . (!empty($event['custom_url']) ? $event['custom_url'] : ($event['slug'] ?? $event['id']))) ?: '';
        }

        $eventDate = strtotime($event['date'] ?? '');
        $liveWindowEnd = $eventDate ? $eventDate + (event_completion_hours() * 3600) : 0;
        $isCompleted = ($eventDate && time() > $liveWindowEnd) || in_array(strtolower($event['status'] ?? ''), ['completed', 'past', 'cancelled']);
        if ($isCompleted) {
            Application::$app->session->setFlash('error', 'Ticket sales are closed for concluded events.');
            redirect(event_flyer_url($event));
            return '';
        }

        // Fetch ticket types
        $stmt = $db->prepare("
            SELECT tt.*,
                   (SELECT COUNT(*) FROM tickets t WHERE t.ticket_type_id = tt.id AND t.status IN ('Paid', 'Comped', 'Layaway')) as sold
            FROM ticket_types tt
            WHERE tt.event_id = :event_id
            ORDER BY tt.price ASC
        ");
        $stmt->execute(['event_id' => $event['id']]);
        $ticketTypes = $stmt->fetchAll() ?: [];

        // Fetch active add-ons & merchandise for event
        $addonStmt = $db->prepare("
            SELECT ea.*,
                   (SELECT COUNT(*) FROM order_addons oa WHERE oa.addon_id = ea.id AND oa.redemption_status != 'cancelled') as total_sold
            FROM event_addons ea
            WHERE ea.event_id = :event_id AND ea.status = 'active'
            ORDER BY ea.price ASC, ea.id ASC
        ");
        $addonStmt->execute(['event_id' => $event['id']]);
        $eventAddons = $addonStmt->fetchAll() ?: [];

        // Parse ticket quantities from GET or POST
        $qtyMap = $data['qty'] ?? ($_GET['qty'] ?? []);
        $selectedItems = [];
        $subtotal = 0.00;

        foreach ($ticketTypes as $index => $tt) {
            $ttId = $tt['id'];
            $qty = isset($qtyMap[$ttId]) ? (int)$qtyMap[$ttId] : 0;

            if ($qty > 0) {
                $admits = max(1, (int)($tt['admits'] ?? 1));
                $itemSubtotal = (float)$tt['price'] * $qty;
                $subtotal += $itemSubtotal;
                $hasSeating = !empty($tt['has_seating']) || !empty($tt['section_name']);
                $seatStart = (isset($tt['seat_start']) && is_numeric($tt['seat_start'])) ? (int)$tt['seat_start'] : ($hasSeating ? 1 : null);
                $seatEnd = (isset($tt['seat_end']) && is_numeric($tt['seat_end'])) ? (int)$tt['seat_end'] : null;

                $occupiedSeats = [];
                if ($hasSeating) {
                    $occupiedSeats = \App\Models\Ticket::getOccupiedSeatNumbers((int)$tt['id']);
                }

                $selectedItems[] = [
                    'ticket_type_id' => $tt['id'],
                    'name' => $tt['name'],
                    'price' => (float)$tt['price'],
                    'qty' => $qty,
                    'admits' => $admits,
                    'total_passes' => $qty * $admits,
                    'subtotal' => $itemSubtotal,
                    'ticket_kind' => $tt['ticket_kind'] ?? 'standard',
                    'section_name' => $tt['section_name'] ?? null,
                    'row_name' => $tt['row_name'] ?? null,
                    'seat_prefix' => $tt['seat_prefix'] ?? null,
                    'seat_start' => $seatStart,
                    'seat_end' => $seatEnd,
                    'has_seating' => $hasSeating,
                    'occupied_seats' => $occupiedSeats,
                    'description' => $tt['description'] ?? null
                ];
            }
        }

        // If no tickets were selected yet, default to 1 ticket of the first tier
        if (empty($selectedItems) && !empty($ticketTypes)) {
            $firstTier = $ticketTypes[0];
            $qtyMap[$firstTier['id']] = 1;
            $admits = max(1, (int)($firstTier['admits'] ?? 1));
            $subtotal = (float)$firstTier['price'];
            $selectedItems[] = [
                'ticket_type_id' => $firstTier['id'],
                'name' => $firstTier['name'],
                'price' => (float)$firstTier['price'],
                'qty' => 1,
                'admits' => $admits,
                'total_passes' => 1 * $admits,
                'subtotal' => $subtotal,
                'ticket_kind' => $firstTier['ticket_kind'] ?? 'standard',
                'section_name' => $firstTier['section_name'] ?? null,
                'row_name' => $firstTier['row_name'] ?? null,
                'seat_prefix' => $firstTier['seat_prefix'] ?? null,
                'seat_start' => $firstTier['seat_start'] ?? null,
                'seat_end' => $firstTier['seat_end'] ?? null,
                'has_seating' => !empty($firstTier['has_seating']),
                'occupied_seats' => !empty($firstTier['has_seating']) ? \App\Models\Ticket::getOccupiedSeatNumbers((int)$firstTier['id']) : [],
                'description' => $firstTier['description'] ?? null
            ];
        }

        // Fee calculations
        $passFee = !empty($event['pass_fee']);
        $platformFeePercent = (float)get_setting('platform_fee', 5);
        $fee = ($passFee && $subtotal > 0) ? ($subtotal * ($platformFeePercent / 100)) : 0.00;
        $extraCharge = $subtotal > 0 ? (float)get_setting('extra_charge', 100.00) : 0.00;
        $totalAmount = $subtotal > 0 ? max(0, $subtotal + $fee + $extraCharge) : 0.00;

        $currentUser = Application::$app->user;

        // Track referral
        $refCode = trim($_GET['ref'] ?? ($data['ref'] ?? ''));
        if (!empty($refCode)) {
            $refStmt = $db->prepare("SELECT id, referral_code FROM event_referrals WHERE event_id = :event_id AND referral_code = :code AND status = 'active' LIMIT 1");
            $refStmt->execute(['event_id' => $event['id'], 'code' => strtolower($refCode)]);
            $referral = $refStmt->fetch();
            if ($referral) {
                $refId = (int)$referral['id'];
                $visitSessionKey = 'ref_visited_' . $event['id'] . '_' . $refId;
                if (!Application::$app->session->get($visitSessionKey)) {
                    \App\Models\EventReferral::recordVisit($refId, true);
                    Application::$app->session->set($visitSessionKey, time());
                }
                Application::$app->session->set('event_ref_' . $event['id'], $refId);
                if (!headers_sent()) {
                    @setcookie('event_ref_' . $event['id'], (string)$refId, time() + (86400 * 30), '/');
                    @setcookie('event_ref_code_' . $event['id'], (string)$referral['referral_code'], time() + (86400 * 30), '/');
                }
            }
        } else {
            // Restore from session or 30-day cookie if visitor previously clicked referral link
            $savedRefId = Application::$app->session->get('event_ref_' . $event['id']) ?? ($_COOKIE['event_ref_' . $event['id']] ?? null);
            if ($savedRefId) {
                $refStmt = $db->prepare("SELECT referral_code FROM event_referrals WHERE id = :id AND status = 'active' LIMIT 1");
                $refStmt->execute(['id' => (int)$savedRefId]);
                $refCode = $refStmt->fetchColumn() ?: '';
            }
        }

        // Check available event credits for logged-in user
        $userCredits = [];
        $totalCreditBalance = 0.00;
        if ($currentUser && !empty($currentUser->email)) {
            $userCredits = \App\Models\LayawayCredit::findAvailableByEmail($currentUser->email, (int)$currentUser->id);
            $totalCreditBalance = \App\Models\LayawayCredit::getTotalAvailable($currentUser->email, (int)$currentUser->id);
        }

        return $this->render('flyer-checkout', [
            'title' => 'Checkout — ' . $event['name'],
            'event' => (object)$event,
            'selectedItems' => $selectedItems,
            'ticketTypes' => $ticketTypes,
            'subtotal' => $subtotal,
            'fee' => $fee,
            'passFee' => $passFee,
            'platformFeePercent' => $platformFeePercent,
            'extraCharge' => $extraCharge,
            'totalAmount' => $totalAmount,
            'currentUser' => $currentUser,
            'qtyMap' => $qtyMap,
            'refCode' => $refCode,
            'eventAddons' => $eventAddons,
            'flyerUrl' => event_flyer_url($event),
            'userCredits' => $userCredits,
            'totalCreditBalance' => $totalCreditBalance
        ]);
    }

    /**
     * Process Checkout Form Submission.
     * Routes to Paystack initialization or direct ticket issuance depending on payment method.
     */
    public function processCheckout(Request $request, $event_id = null)
    {
        $data = $request->getBody();
        $eventId = $event_id ?: ($data['event_id'] ?? null);
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? ($data['whatsapp_phone'] ?? ''));
        $whatsappDelivery = !empty($data['whatsapp_delivery']) ? 1 : 0;
        $paymentMethod = $data['payment_method'] ?? 'paystack';

        if (empty($name) || empty($email)) {
            Application::$app->session->setFlash('error', 'Please provide your full name and email address.');
            redirect('/checkout/' . $eventId);
            return;
        }

        $db = Application::$app->db->pdo;

        // Verify event (resolves specific ID or active recurring occurrence)
        $event = $this->resolveCheckoutEvent($eventId);

        if (!$event) {
            Application::$app->session->setFlash('error', 'Invalid event selection.');
            redirect('/');
            return;
        }

        $eventDate = strtotime($event['date'] ?? '');
        $liveWindowEnd = $eventDate ? $eventDate + (event_completion_hours() * 3600) : 0;
        $isCompleted = ($eventDate && time() > $liveWindowEnd) || in_array(strtolower($event['status'] ?? ''), ['completed', 'past', 'cancelled']);
        if ($isCompleted) {
            Application::$app->session->setFlash('error', 'Ticket sales are closed for concluded events.');
            redirect(event_url($event));
            return;
        }

        // Fetch ticket types
        $stmt = $db->prepare("SELECT * FROM ticket_types WHERE event_id = :event_id");
        $stmt->execute(['event_id' => $event['id']]);
        $ticketTypes = $stmt->fetchAll() ?: [];

        // Calculate subtotal amount
        $subtotal = 0.00;
        $hasTickets = false;
        $qtyMap = $data['qty'] ?? $data['tickets'] ?? [];

        foreach ($ticketTypes as $tt) {
            $qty = isset($qtyMap[$tt['id']]) ? (int)$qtyMap[$tt['id']] : 0;
            if ($qty > 0) {
                $hasTickets = true;
                $subtotal += (float)$tt['price'] * $qty;
            }
        }

        if (!$hasTickets) {
            Application::$app->session->setFlash('error', 'Please select at least 1 ticket to complete purchase.');
            redirect(event_url($event));
            return;
        }

        // Enforce remaining tier capacity before taking payment
        foreach ($ticketTypes as $tt) {
            $qty = isset($qtyMap[$tt['id']]) ? (int)$qtyMap[$tt['id']] : 0;
            if ($qty <= 0) continue;

            $capacity = (int)($tt['capacity'] ?? 0);
            if ($capacity <= 0) continue; // unlimited

            $admits = max(1, (int)($tt['admits'] ?? 1));
            $occupiedStmt = $db->prepare("SELECT COUNT(*) FROM tickets WHERE ticket_type_id = :tt_id AND status IN ('Paid', 'Comped', 'Layaway')");
            $occupiedStmt->execute(['tt_id' => $tt['id']]);
            $occupied = (int)$occupiedStmt->fetchColumn();
            $remainingPasses = max(0, $capacity - $occupied);
            $requestedPasses = $qty * $admits;

            if ($requestedPasses > $remainingPasses) {
                $remainingPackages = (int)floor($remainingPasses / $admits);
                $msg = "Not enough tickets left for \"{$tt['name']}\". Only {$remainingPasses} admission(s) remaining" . ($admits > 1 ? " ({$remainingPackages} package(s))." : '.');
                Application::$app->session->setFlash('error', $msg);
                redirect('/checkout/' . $eventId);
                return;
            }
        }

        // Enforce per-person purchase limit (max_per_person) set by the host
        $buyerEmailLower = strtolower($email);
        foreach ($ticketTypes as $tt) {
            $qty = isset($qtyMap[$tt['id']]) ? (int)$qtyMap[$tt['id']] : 0;
            if ($qty <= 0) continue;

            $maxPerPerson = !empty($tt['max_per_person']) ? (int)$tt['max_per_person'] : 0;
            if ($maxPerPerson <= 0) continue; // 0 or NULL = unlimited

            // Count how many tickets of this type the buyer email already owns
            $existingStmt = $db->prepare("
                SELECT COUNT(*) FROM tickets 
                WHERE ticket_type_id = :tt_id 
                AND LOWER(attendee_email) = :email 
                AND status IN ('Paid', 'Comped')
            ");
            $existingStmt->execute(['tt_id' => $tt['id'], 'email' => $buyerEmailLower]);
            $existingCount = (int)$existingStmt->fetchColumn();

            $admits = max(1, (int)($tt['admits'] ?? 1));
            // When admits > 1 (e.g. Table for 5), multiple ticket rows are created per package purchased.
            // Normalize existingCount to packages/units purchased.
            $existingUnits = $admits > 1 ? (int)ceil($existingCount / $admits) : $existingCount;

            if (($existingUnits + $qty) > $maxPerPerson) {
                $remaining = max(0, $maxPerPerson - $existingUnits);
                $tierName = $tt['name'];
                if ($existingUnits > 0) {
                    $msg = "You already have {$existingUnits} ticket(s) for \"{$tierName}\". Maximum allowed is {$maxPerPerson} per person. You can purchase up to {$remaining} more.";
                } else {
                    $msg = "Maximum {$maxPerPerson} ticket(s) per person for \"{$tierName}\". Please reduce your quantity.";
                }
                Application::$app->session->setFlash('error', $msg);
                redirect('/checkout/' . $eventId);
                return;
            }
        }

        // Check and apply promo code (supports both standard promo codes and activity trivia winner rewards)
        $promoCode = strtoupper(trim($data['promo_code'] ?? ''));
        $discountAmount = 0.00;

        if (!empty($promoCode)) {
            // 1. Check if this code belongs to an active Trivia challenge for this event
            $triviaStmt = $db->prepare("
                SELECT * FROM event_trivia 
                WHERE event_id = :event_id 
                AND UPPER(reward_promo_code) = :code 
                AND status = 'active'
                LIMIT 1
            ");
            $triviaStmt->execute(['event_id' => $event['id'], 'code' => $promoCode]);
            $trivia = $triviaStmt->fetch();

            if ($trivia) {
                // Verify that this customer is an eligible, unredeemed trivia winner
                $payerEmail = strtolower(trim($data['email'] ?? ''));
                $currentUser = Application::$app->user ?? null;
                $userId = $currentUser ? (int)$currentUser->id : null;
                if (empty($payerEmail) && $currentUser && !empty($currentUser->email)) {
                    $payerEmail = strtolower(trim($currentUser->email));
                }

                $winnerStmt = $db->prepare("
                    SELECT * FROM event_trivia_submissions 
                    WHERE trivia_id = :trivia_id 
                    AND is_winner = 1 
                    AND redeemed_at IS NULL
                    AND (
                        (:user_id IS NOT NULL AND user_id = :user_id2) 
                        OR (:email_check != '' AND LOWER(player_email) = :email_match)
                    )
                    ORDER BY id DESC 
                    LIMIT 1
                ");
                $winnerStmt->execute([
                    'trivia_id' => $trivia['id'],
                    'user_id' => $userId,
                    'user_id2' => $userId,
                    'email_check' => $payerEmail,
                    'email_match' => $payerEmail
                ]);
                $winnerSubmission = $winnerStmt->fetch();

                if ($winnerSubmission) {
                    $discountType = $trivia['reward_discount_type'] ?? 'percentage';
                    $discountVal = (float)($trivia['reward_discount_value'] ?? 10.00);

                    if ($discountType === 'percentage') {
                        $discountAmount = $subtotal * ($discountVal / 100);
                    } else {
                        $discountAmount = min($subtotal, $discountVal);
                    }
                } else {
                    $promoCode = null; // Deny non-winners
                    Application::$app->session->setFlash('error', 'This promo code is exclusively reserved for winners of the Event Trivia challenge.');
                }
            } else {
                // 2. Standard promo codes lookup
                $promoStmt = $db->prepare("
                    SELECT p.* 
                    FROM promo_codes p
                    INNER JOIN events e ON e.id = :event_id
                    WHERE p.code = :code AND p.status = 'active'
                    AND (p.event_id = e.id OR (p.event_id IS NULL AND p.host_id = e.organizer_id))
                    AND (p.expires_at IS NULL OR p.expires_at > NOW())
                    AND p.used_count < p.max_uses
                    LIMIT 1
                ");
                $promoStmt->execute(['code' => $promoCode, 'event_id' => $event['id']]);
                $promo = $promoStmt->fetch();

                if ($promo) {
                    if ($promo['discount_type'] === 'percentage') {
                        $discountAmount = $subtotal * ((float)$promo['discount_value'] / 100);
                    } else {
                        $discountAmount = min($subtotal, (float)$promo['discount_value']);
                    }
                } else {
                    $promoCode = null; // Invalid or expired promo code reset
                }
            }
        }

        // Process Ticket Add-Ons & Merchandise
        $addonsData = $data['addons'] ?? [];
        $selectedAddons = [];
        $addonsSubtotal = 0.00;

        if (!empty($addonsData) && is_array($addonsData)) {
            $addonIds = array_keys($addonsData);
            $cleanAddonIds = array_filter(array_map('intval', $addonIds), fn($id) => $id > 0);
            if (!empty($cleanAddonIds)) {
                $placeholders = implode(',', array_fill(0, count($cleanAddonIds), '?'));
                $addonStmt = $db->prepare("SELECT * FROM event_addons WHERE id IN ($placeholders) AND event_id = ? AND status = 'active'");
                $addonStmt->execute([...$cleanAddonIds, $event['id']]);
                $dbAddons = $addonStmt->fetchAll() ?: [];
                $dbAddonsById = [];
                foreach ($dbAddons as $da) {
                    $dbAddonsById[$da['id']] = $da;
                }

                foreach ($addonsData as $aId => $aQty) {
                    $aId = (int)$aId;
                    $aQty = (int)$aQty;
                    if ($aQty <= 0 || !isset($dbAddonsById[$aId])) continue;

                    $item = $dbAddonsById[$aId];
                    if ($item['quantity'] !== null) {
                        $availableStock = max(0, (int)$item['quantity'] - (int)$item['sold_count']);
                        if ($aQty > $availableStock) {
                            Application::$app->session->setFlash('error', "Only {$availableStock} unit(s) of \"{$item['name']}\" available.");
                            redirect('/checkout/' . $eventId);
                            return;
                        }
                    }

                    $unitPrice = (float)$item['price'];
                    $itemTotal = $unitPrice * $aQty;
                    $addonsSubtotal += $itemTotal;

                    $selectedAddons[] = [
                        'addon_id' => $item['id'],
                        'name' => $item['name'],
                        'unit_price' => $unitPrice,
                        'quantity' => $aQty,
                        'total_price' => $itemTotal,
                        'image' => $item['image'] ?? null,
                        'description' => $item['description'] ?? ''
                    ];
                }
            }
        }

        $combinedSubtotal = $subtotal + $addonsSubtotal;
        $platformFeePercent = (float)get_setting('platform_fee', 5);
        $fee = (!empty($event['pass_fee']) && $combinedSubtotal > 0) ? ($combinedSubtotal * ($platformFeePercent / 100)) : 0.00;
        $netSubtotal = max(0, $combinedSubtotal - $discountAmount);
        $extraCharge = $netSubtotal > 0 ? (float)get_setting('extra_charge', 100.00) : 0.00;
        $totalPaid = $netSubtotal > 0 ? max(0, $netSubtotal + $fee + $extraCharge) : 0.00;

        // ── Apply Event Credits (Usable for Full or Layaway purchases) ──
        $useCredit = !empty($data['use_credit']) || !empty($data['apply_credits']);
        $appliedCreditAmount = 0.00;
        $appliedCreditsList = [];

        if ($useCredit && $totalPaid > 0) {
            // Verify OTP was completed before allowing credit application
            $currentUser = Application::$app->user;
            $isOwnEmail = $currentUser && strtolower($currentUser->email) === strtolower($email);
            $otpVerified = Application::$app->session->get('credit_otp_verified') === true
                && strtolower(Application::$app->session->get('credit_otp_email') ?? '') === strtolower($email);

            if ($isOwnEmail || $otpVerified) {
                $creditUserId = $isOwnEmail ? (int)$currentUser->id : null;
                $availableCredits = \App\Models\LayawayCredit::findAvailableByEmail($email, $creditUserId);

            $neededCredit = $totalPaid;
            foreach ($availableCredits as $ac) {
                if ($neededCredit <= 0.00) break;
                $rem = (float)$ac['remaining_amount'];
                if ($rem <= 0) continue;
                $deductThis = min($neededCredit, $rem);
                $appliedCreditAmount += $deductThis;
                $neededCredit -= $deductThis;
                $appliedCreditsList[] = [
                    'credit_id' => (int)$ac['id'],
                    'deduct' => $deductThis
                ];
            }

            if ($appliedCreditAmount > 0) {
                $totalPaid = max(0.00, round($totalPaid - $appliedCreditAmount, 2));
            }
            } // end OTP/own-email guard
        }

        // Track referral if passed in checkout submission
        $refCode = trim($data['ref'] ?? ($_POST['ref'] ?? ($_GET['ref'] ?? ($_COOKIE['event_ref_code_' . $event['id']] ?? ''))));
        if (!empty($refCode)) {
            $refStmt = $db->prepare("SELECT id, referral_code FROM event_referrals WHERE event_id = :event_id AND referral_code = :code AND status = 'active' LIMIT 1");
            $refStmt->execute(['event_id' => $event['id'], 'code' => strtolower($refCode)]);
            $referral = $refStmt->fetch();
            if ($referral) {
                Application::$app->session->set('event_ref_' . $event['id'], (int)$referral['id']);
                if (!headers_sent()) {
                    @setcookie('event_ref_' . $event['id'], (string)$referral['id'], time() + (86400 * 30), '/');
                    @setcookie('event_ref_code_' . $event['id'], (string)$referral['referral_code'], time() + (86400 * 30), '/');
                }
            }
        }

        // Normalize attendee data into structured list per ticket type
        $rawAttendees = $data['attendees'] ?? [];
        $normalizedAttendees = [];
        foreach ($ticketTypes as $tt) {
            $ttId = $tt['id'];
            $qty = isset($qtyMap[$ttId]) ? (int)$qtyMap[$ttId] : 0;
            if ($qty <= 0) continue;
            $admits = max(1, (int)($tt['admits'] ?? 1));
            $totalPassesForTier = $qty * $admits;

            for ($i = 0; $i < $totalPassesForTier; $i++) {
                $attName = '';
                $attEmail = '';
                $attPhone = '';
                $attSeat = '';
                $attSeatNum = null;
                $attRole = '';

                if (isset($rawAttendees[$ttId][$i])) {
                    $attName = trim((string)($rawAttendees[$ttId][$i]['name'] ?? ''));
                    $attEmail = trim((string)($rawAttendees[$ttId][$i]['email'] ?? ''));
                    $attPhone = trim((string)($rawAttendees[$ttId][$i]['phone'] ?? ''));
                    $attSeat = trim((string)($rawAttendees[$ttId][$i]['assigned_seat'] ?? ''));
                    $attRole = trim((string)($rawAttendees[$ttId][$i]['attendee_role'] ?? ''));
                    if (isset($rawAttendees[$ttId][$i]['seat_number']) && is_numeric($rawAttendees[$ttId][$i]['seat_number'])) {
                        $attSeatNum = (int)$rawAttendees[$ttId][$i]['seat_number'];
                    }
                } elseif (isset($rawAttendees[$i])) {
                    $attName = trim((string)($rawAttendees[$i]['name'] ?? ''));
                    $attEmail = trim((string)($rawAttendees[$i]['email'] ?? ''));
                    $attPhone = trim((string)($rawAttendees[$i]['phone'] ?? ''));
                    $attSeat = trim((string)($rawAttendees[$i]['assigned_seat'] ?? ''));
                    $attRole = trim((string)($rawAttendees[$i]['attendee_role'] ?? ''));
                    if (isset($rawAttendees[$i]['seat_number']) && is_numeric($rawAttendees[$i]['seat_number'])) {
                        $attSeatNum = (int)$rawAttendees[$i]['seat_number'];
                    }
                }

                if (empty($attName)) {
                    $attName = $name;
                }
                if (empty($attEmail)) {
                    $attEmail = $email;
                }
                if (empty($attPhone)) {
                    $attPhone = $phone;
                }
                if (empty($attRole)) {
                    $attRole = ($i === 0 ? 'primary' : 'group_member');
                    if (($tt['ticket_kind'] ?? '') === 'duo' || $admits === 2) {
                        if ($i % 2 === 1) $attRole = 'plus_one';
                    }
                }

                $normalizedAttendees[$ttId][] = [
                    'name' => $attName,
                    'email' => $attEmail,
                    'phone' => $attPhone,
                    'assigned_seat' => $attSeat ?: null,
                    'seat_number' => $attSeatNum ?: ($i + 1),
                    'attendee_role' => $attRole,
                    'total_seats' => $totalPassesForTier
                ];
            }
        }

        // ── Direct Free Ticket or 100% Credit Ticket Issuance (0 or 0.00 total) ───────
        if ($totalPaid <= 0.00) {
            if (!empty($appliedCreditsList)) {
                $layawayService = new \App\Services\LayawayService();
                foreach ($appliedCreditsList as $crItem) {
                    $layawayService->applyCredit($crItem['credit_id'], $email, $crItem['deduct']);
                }
            }
            $pmMethod = ($appliedCreditAmount > 0) ? 'event_credit' : 'free';
            $effectiveDiscount = $discountAmount + $appliedCreditAmount;
            return $this->issueTicketsDirectly($event, $name, $email, $pmMethod, $qtyMap, $ticketTypes, $promoCode, $effectiveDiscount, $refCode, $normalizedAttendees, $phone, $whatsappDelivery, $selectedAddons);
        }

        // ── Layaway / Partial Payment Preparation ────────────────
        $paymentType = $data['payment_type'] ?? 'full';
        $isLayaway = ($paymentType === 'layaway' && !empty($event['allow_partial_payment']));
        $chargedAmount = $totalPaid;
        $depositTicketSubtotal = $netSubtotal;
        $remainingBalance = 0.00;

        if ($isLayaway) {
            $minPercent = (int)($event['partial_payment_min_percent'] ?? 25);
            $depositPercent = max($minPercent, (int)($data['deposit_percent'] ?? $minPercent));
            
            // Base ticket deposit portion
            $depositTicketSubtotal = round($netSubtotal * ($depositPercent / 100), 2);
            
            // Charges added to deposit at checkout: platform fee (if pass_fee) + extra service charge
            $chargedAmount = round($depositTicketSubtotal + $fee + $extraCharge, 2);
            if ($appliedCreditAmount > 0) {
                $chargedAmount = max(0.00, round($chargedAmount - $appliedCreditAmount, 2));
            }
            $remainingBalance = max(0, $netSubtotal - $depositTicketSubtotal);
        }

        // ── Direct / Offline Layaway or Deposit 100% Covered by Event Credit ─
        if ($isLayaway && ($chargedAmount <= 0.00 || $paymentMethod !== 'paystack')) {
            $currentUser = Application::$app->user;
            $userId = $currentUser ? $currentUser->id : null;
            $layawayService = new \App\Services\LayawayService();
            $result = $layawayService->createLayaway(
                $event, $name, $email, $qtyMap, $ticketTypes,
                $depositTicketSubtotal, $userId, $promoCode, $discountAmount, $refCode, $normalizedAttendees,
                $fee, $extraCharge
            );
            if ($result['success']) {
                // Finalize any event credits applied to deposit
                if (!empty($appliedCreditsList)) {
                    foreach ($appliedCreditsList as $crItem) {
                        $layawayService->applyCredit($crItem['credit_id'], $email, $crItem['deduct']);
                    }
                }
                $ref = $result['reference'] ?? '';
                $pmName = ($chargedAmount <= 0.00 && $appliedCreditAmount > 0) ? 'EVENT CREDIT (LAYAWAY)' : 'LAYAWAY DEPOSIT';
                Application::$app->session->set('order_success', [
                    'event_id' => $event['id'],
                    'event_name' => $event['name'],
                    'event_date' => $event['date'],
                    'event_location' => $event['location'] ?? '',
                    'attendee_name' => $name,
                    'attendee_email' => $email,
                    'payment_method' => $pmName,
                    'payment_reference' => $ref,
                    'total_amount' => $chargedAmount,
                    'deposit_ticket_amount' => $depositTicketSubtotal,
                    'fee_amount' => $fee,
                    'extra_charge_amount' => $extraCharge,
                    'is_layaway' => true,
                    'tickets' => $result['tickets'] ?? []
                ]);
                return redirect('/success' . (!empty($ref) ? '?ref=' . urlencode($ref) : ''));
            }
            Application::$app->session->setFlash('error', $result['message'] ?? 'Failed to initialize layaway plan.');
            return redirect('/checkout/' . $event['id']);
        }

        // ── Paystack Payment Gateway ────────────────────────────
        if ($paymentMethod === 'paystack') {
            return $this->initializePaystack(
                $event, $name, $email, $chargedAmount, $qtyMap, 
                $promoCode, $discountAmount, $refCode, $normalizedAttendees, 
                $isLayaway, $totalPaid, $depositTicketSubtotal, $remainingBalance,
                $phone, $whatsappDelivery, $selectedAddons,
                $appliedCreditAmount, $appliedCreditsList
            );
        }

        // ── Direct / Fallback (Stripe/Flutterwave placeholder) ──
        return $this->issueTicketsDirectly($event, $name, $email, $paymentMethod, $qtyMap, $ticketTypes, $promoCode, $discountAmount, $refCode, $normalizedAttendees, $phone, $whatsappDelivery, $selectedAddons);
    }

    /**
     * AJAX endpoint to validate a promo code during checkout
     */
    public function validatePromo(Request $request): string
    {
        $data = $request->getBody();
        $code = strtoupper(trim($data['code'] ?? ''));
        $eventId = (int)($data['event_id'] ?? 0);
        $subtotal = (float)($data['subtotal'] ?? 0);

        if (!headers_sent()) {
            header('Content-Type: application/json');
        }

        if (empty($code)) {
            return json_encode(['success' => false, 'message' => 'Please enter a coupon code.']);
        }

        $db = Application::$app->db->pdo;

        // 1. Check if this is an Event Trivia Reward code
        $triviaStmt = $db->prepare("
            SELECT * FROM event_trivia 
            WHERE event_id = :event_id 
            AND UPPER(reward_promo_code) = :code 
            AND status = 'active'
            LIMIT 1
        ");
        $triviaStmt->execute(['event_id' => $eventId, 'code' => $code]);
        $trivia = $triviaStmt->fetch();

        if ($trivia) {
            $payerEmail = strtolower(trim($data['email'] ?? ''));
            $currentUser = Application::$app->user ?? null;
            $userId = $currentUser ? (int)$currentUser->id : null;
            if (empty($payerEmail) && $currentUser && !empty($currentUser->email)) {
                $payerEmail = strtolower(trim($currentUser->email));
            }

            if (empty($payerEmail) && !$userId) {
                return json_encode([
                    'success' => false,
                    'needs_email' => true,
                    'message' => 'Please enter your email address in the contact details above so we can verify your trivia win.'
                ]);
            }

            // Check if user or email is a qualified winner
            $winnerStmt = $db->prepare("
                SELECT * FROM event_trivia_submissions 
                WHERE trivia_id = :trivia_id 
                AND is_winner = 1 
                AND (
                    (:user_id IS NOT NULL AND user_id = :user_id2) 
                    OR (:email_check != '' AND LOWER(player_email) = :email_match)
                )
                ORDER BY id DESC 
                LIMIT 1
            ");
            $winnerStmt->execute([
                'trivia_id' => $trivia['id'],
                'user_id' => $userId,
                'user_id2' => $userId,
                'email_check' => $payerEmail,
                'email_match' => $payerEmail
            ]);
            $winnerSubmission = $winnerStmt->fetch();

            if (!$winnerSubmission) {
                return json_encode([
                    'success' => false,
                    'message' => 'This promo code is exclusively reserved for winners of the Event Trivia challenge. Complete the game with a winning score to unlock it!'
                ]);
            }

            if (!empty($winnerSubmission['redeemed_at'])) {
                return json_encode([
                    'success' => false,
                    'message' => 'You have already redeemed your trivia winner reward for this event.'
                ]);
            }

            // Calculate trivia discount
            $discountType = $trivia['reward_discount_type'] ?? 'percentage';
            $discountVal = (float)($trivia['reward_discount_value'] ?? 10.00);

            if ($discountType === 'percentage') {
                $discount = $subtotal * ($discountVal / 100);
            } else {
                $discount = min($subtotal, $discountVal);
            }

            // Fetch event pass fee if applicable
            $eventStmt = $db->prepare("SELECT pass_fee FROM events WHERE id = :id");
            $eventStmt->execute(['id' => $eventId]);
            $eventData = $eventStmt->fetch();
            $platformFeePercent = (float)get_setting('platform_fee', 5);
            $netSubtotal = max(0, $subtotal - $discount);
            $fee = (!empty($eventData['pass_fee']) && $netSubtotal > 0) ? ($netSubtotal * ($platformFeePercent / 100)) : 0.00;
            $extraCharge = $netSubtotal > 0 ? (float)get_setting('extra_charge', 100.00) : 0.00;
            $newTotal = $netSubtotal > 0 ? max(0, $netSubtotal + $fee + $extraCharge) : 0.00;

            return json_encode([
                'success' => true,
                'code' => $trivia['reward_promo_code'],
                'discount' => round($discount, 2),
                'discount_amount' => round($discount, 2),
                'formatted_discount' => format_price($discount),
                'new_total' => round($newTotal, 2),
                'formatted_new_total' => format_price($newTotal),
                'is_free' => ($newTotal <= 0.00),
                'is_trivia' => true,
                'message' => '🏆 Trivia Winner Reward verified! ' . ($discountType === 'percentage' ? "{$discountVal}%" : format_price($discountVal)) . ' discount applied.'
            ]);
        }

        // 2. Standard promo code lookup
        $stmt = $db->prepare("
            SELECT p.* 
            FROM promo_codes p
            INNER JOIN events e ON e.id = :event_id
            WHERE p.code = :code AND p.status = 'active'
            AND (p.event_id = e.id OR (p.event_id IS NULL AND p.host_id = e.organizer_id))
            AND (p.expires_at IS NULL OR p.expires_at > NOW())
            AND p.used_count < p.max_uses
            LIMIT 1
        ");
        $stmt->execute(['code' => $code, 'event_id' => $eventId]);
        $promo = $stmt->fetch();

        if (!$promo) {
            return json_encode(['success' => false, 'message' => 'Invalid or expired coupon code.']);
        }

        $discount = 0.00;
        if ($promo['discount_type'] === 'percentage') {
            $discount = $subtotal * ((float)$promo['discount_value'] / 100);
        } else {
            $discount = min($subtotal, (float)$promo['discount_value']);
        }

        // Fetch event to calculate pass fee if applicable
        $eventStmt = $db->prepare("SELECT pass_fee FROM events WHERE id = :id");
        $eventStmt->execute(['id' => $eventId]);
        $eventData = $eventStmt->fetch();
        $platformFeePercent = (float)get_setting('platform_fee', 5);
        $netSubtotal = max(0, $subtotal - $discount);
        $fee = (!empty($eventData['pass_fee']) && $netSubtotal > 0) ? ($netSubtotal * ($platformFeePercent / 100)) : 0.00;
        $extraCharge = $netSubtotal > 0 ? (float)get_setting('extra_charge', 100.00) : 0.00;

        $newTotal = $netSubtotal > 0 ? max(0, $netSubtotal + $fee + $extraCharge) : 0.00;

        return json_encode([
            'success' => true,
            'code' => $promo['code'],
            'discount' => round($discount, 2),
            'discount_amount' => round($discount, 2),
            'formatted_discount' => format_price($discount),
            'new_total' => round($newTotal, 2),
            'formatted_new_total' => format_price($newTotal),
            'is_free' => ($newTotal <= 0.00),
            'message' => 'Coupon code applied successfully!'
        ]);
    }

    /**
     * AJAX endpoint to validate and preview applying event credits during checkout.
     */
    public function validateCreditAjax(Request $request): string
    {
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        $data = $request->getBody();
        $email = trim((string)($data['email'] ?? ''));
        $currentTotal = (float)($data['current_total'] ?? 0.00);

        $currentUser = Application::$app->user;
        if (empty($email) && $currentUser) {
            $email = $currentUser->email;
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return json_encode([
                'success' => false,
                'message' => 'Please enter a valid email address to check event credits.'
            ]);
        }

        $userId = ($currentUser && strtolower($currentUser->email) === strtolower($email)) ? (int)$currentUser->id : null;

        // Require OTP verification before revealing credit balance (unless logged-in user checking own email)
        $isOwnEmail = $currentUser && strtolower($currentUser->email) === strtolower($email);
        $otpVerified = Application::$app->session->get('credit_otp_verified') === true
            && strtolower(Application::$app->session->get('credit_otp_email') ?? '') === strtolower($email);

        if (!$isOwnEmail && !$otpVerified) {
            return json_encode([
                'success' => false,
                'requires_otp' => true,
                'message' => 'Email verification required to access event credits.'
            ]);
        }

        $credits = \App\Models\LayawayCredit::findAvailableByEmail($email, $userId);
        $totalBalance = \App\Models\LayawayCredit::getTotalAvailable($email, $userId);

        if ($totalBalance <= 0 || empty($credits)) {
            return json_encode([
                'success' => false,
                'message' => 'No available event credits found for ' . $email . '.'
            ]);
        }

        $appliedCredit = min($totalBalance, $currentTotal);
        $newTotal = max(0.00, round($currentTotal - $appliedCredit, 2));
        $isFree = ($newTotal <= 0.00);

        return json_encode([
            'success' => true,
            'email' => $email,
            'total_balance' => $totalBalance,
            'formatted_balance' => format_price($totalBalance),
            'applied_credit' => $appliedCredit,
            'formatted_discount' => format_price($appliedCredit),
            'new_total' => $newTotal,
            'formatted_new_total' => format_price($newTotal),
            'is_free' => $isFree,
            'message' => '✨ ' . format_price($appliedCredit) . ' event credit applied!'
        ]);
    }

    /**
     * Initialize Paystack Transaction and redirect user to Paystack hosted checkout.
     */
    private function initializePaystack(
        array $event, 
        string $name, 
        string $email, 
        float $totalAmount, 
        array $qtyMap, 
        ?string $promoCode = null, 
        float $discountAmount = 0.00, 
        ?string $refCode = null, 
        array $attendees = [], 
        bool $isLayaway = false, 
        float $totalFullAmount = 0.00,
        float $depositTicketAmount = 0.00,
        float $remainingBalance = 0.00,
        string $phone = '',
        bool $whatsappDelivery = false,
        array $selectedAddons = [],
        float $appliedCreditAmount = 0.00,
        array $appliedCreditsList = []
    )
    {
        try {
            $paystack = new PaystackService();

            // Generate a unique order reference
            $refPrefix = $isLayaway ? 'LAY-' : 'EVT-';
            $reference = $refPrefix . $event['id'] . '-' . strtoupper(bin2hex(random_bytes(6)));

            // Build callback URL
            $appUrl = rtrim($_ENV['APP_URL'] ?? 'http://localhost', '/');
            $callbackUrl = $appUrl . '/checkout/paystack/callback';

            // Save pending transaction record in transactions table
            $db = Application::$app->db->pdo;
            $currentUser = Application::$app->user;
            $userId = $currentUser ? $currentUser->id : null;
            $referralId = Application::$app->session->get('event_ref_' . $event['id']) ?: ($_COOKIE['event_ref_' . $event['id']] ?? null);
            if (!$referralId && !empty($refCode)) {
                $refStmt = $db->prepare("SELECT id FROM event_referrals WHERE event_id = :event_id AND referral_code = :code AND status = 'active' LIMIT 1");
                $refStmt->execute(['event_id' => $event['id'], 'code' => strtolower($refCode)]);
                $refRow = $refStmt->fetch();
                if ($refRow) {
                    $referralId = (int)$refRow['id'];
                }
            }

            $subtotal = 0.00;
            $stmt = $db->prepare("SELECT * FROM ticket_types WHERE event_id = :event_id");
            $stmt->execute(['event_id' => $event['id']]);
            $ticketTypes = $stmt->fetchAll() ?: [];

            $priceMap = [];
            foreach ($ticketTypes as $tt) {
                $qty = isset($qtyMap[$tt['id']]) ? (int)$qtyMap[$tt['id']] : 0;
                if ($qty > 0) {
                    $subtotal += (float)$tt['price'] * $qty;
                    $priceMap[$tt['id']] = (float)$tt['price'];
                }
            }

            // Calculate Add-Ons subtotal
            $addonsSubtotal = 0.00;
            foreach ($selectedAddons as $sa) {
                $addonsSubtotal += (float)($sa['total_price'] ?? 0.0);
            }
            $combinedSubtotal = $subtotal + $addonsSubtotal;

            $platformFeePercent = (float)site_setting('platform_fee', 5);
            $fee = !empty($event['pass_fee']) ? ($combinedSubtotal * ($platformFeePercent / 100)) : 0.00;
            $extraCharge = (float)site_setting('extra_charge', 100.00);

            // Prepare complete order payload for persistence in DB, Session, and Gateway Metadata
            $orderPayload = [
                'event_id' => (int)$event['id'],
                'event_name' => $event['name'],
                'event_date' => $event['date'],
                'event_location' => $event['location'] ?? '',
                'attendee_name' => $name,
                'attendee_email' => $email,
                'attendee_phone' => $phone,
                'payer_phone' => $phone,
                'whatsapp_delivery' => $whatsappDelivery,
                'total_amount' => $totalAmount,
                'subtotal' => $combinedSubtotal,
                'ticket_subtotal' => $subtotal,
                'addons_subtotal' => $addonsSubtotal,
                'selected_addons' => $selectedAddons,
                'qty_map' => $qtyMap,
                'price_map' => $priceMap,
                'attendees' => $attendees,
                'reference' => $reference,
                'pass_fee' => !empty($event['pass_fee']),
                'promo_code' => $promoCode,
                'discount_amount' => $discountAmount,
                'referral_id' => $referralId,
                'user_id' => $userId,
                'is_layaway' => $isLayaway,
                'deposit_amount' => $totalAmount,
                'deposit_ticket_amount' => $depositTicketAmount > 0 ? $depositTicketAmount : $totalAmount,
                'fee_amount' => $fee,
                'extra_charge_amount' => $extraCharge,
                'total_full_amount' => $totalFullAmount > 0 ? $totalFullAmount : $totalAmount,
                'remaining_balance' => $remainingBalance,
                'applied_credit_amount' => $appliedCreditAmount,
                'applied_credits_list' => $appliedCreditsList
            ];

            Application::$app->session->set('pending_order', $orderPayload);

            $trxSubtotal = $isLayaway ? ($depositTicketAmount > 0 ? $depositTicketAmount : $subtotal) : $subtotal;
            $storedPayloadJson = json_encode(['order_data' => $orderPayload, 'initialized_at' => date('Y-m-d H:i:s')]);

            $trxStmt = $db->prepare("
                INSERT INTO transactions (reference, event_id, user_id, payer_name, payer_email, payer_phone, type, payment_method, subtotal_amount, fee_amount, extra_charge_amount, referral_id, promo_code, discount_amount, total_amount, status, gateway_response, created_at, updated_at)
                VALUES (:reference, :event_id, :user_id, :payer_name, :payer_email, :payer_phone, 'payment', 'paystack', :subtotal_amount, :fee_amount, :extra_charge_amount, :referral_id, :promo_code, :discount_amount, :total_amount, 'pending', :gateway_response, NOW(), NOW())
                ON DUPLICATE KEY UPDATE 
                    event_id = VALUES(event_id),
                    user_id = VALUES(user_id),
                    payer_name = VALUES(payer_name),
                    payer_email = VALUES(payer_email),
                    payer_phone = VALUES(payer_phone),
                    subtotal_amount = VALUES(subtotal_amount),
                    fee_amount = VALUES(fee_amount),
                    extra_charge_amount = VALUES(extra_charge_amount),
                    referral_id = VALUES(referral_id),
                    promo_code = VALUES(promo_code),
                    discount_amount = VALUES(discount_amount),
                    total_amount = VALUES(total_amount),
                    status = 'pending',
                    gateway_response = VALUES(gateway_response),
                    updated_at = NOW()
            ");
            $trxStmt->execute([
                'reference' => $reference,
                'event_id' => $event['id'],
                'user_id' => $userId,
                'payer_name' => $name,
                'payer_email' => $email,
                'payer_phone' => $phone ?: null,
                'subtotal_amount' => $trxSubtotal,
                'fee_amount' => $fee,
                'extra_charge_amount' => $extraCharge,
                'referral_id' => $referralId,
                'promo_code' => $promoCode,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'gateway_response' => $storedPayloadJson
            ]);

            // Initialize Paystack transaction with embedded metadata
            $paystackData = $paystack->initializeTransaction($email, $totalAmount, $callbackUrl, $reference, $orderPayload);

            // Redirect to Paystack payment page
            redirect($paystackData['authorization_url']);
        } catch (\Exception $e) {
            Application::$app->session->setFlash('error', 'Payment initialization failed: ' . $e->getMessage());
            return redirect('/checkout/' . $event['id']);
        }
    }

    /**
     * Paystack Callback — Verify transaction and issue tickets.
     */
    public function paystackCallback(Request $request)
    {
        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }
        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        $data = $request->getBody();
        $reference = trim((string)($data['reference'] ?? ($data['trxref'] ?? '')));

        if (empty($reference)) {
            Application::$app->session->setFlash('error', 'Missing transaction reference from payment provider.');
            return redirect('/');
        }

        $paymentService = new \App\Services\PaymentService();
        $result = $paymentService->finalizeSuccessfulPayment($reference);

        // Check if transaction was initiated via API from an external host domain
        $externalCallback = null;
        if (!empty($result['transaction']['gateway_response'])) {
            $parsedTrx = json_decode($result['transaction']['gateway_response'], true);
            $externalCallback = $parsedTrx['order_data']['external_callback_url'] ?? ($parsedTrx['external_callback_url'] ?? null);
        }
        if (!$externalCallback && Application::$app->session) {
            $pending = Application::$app->session->get('pending_order');
            if (!empty($pending['external_callback_url'])) {
                $externalCallback = $pending['external_callback_url'];
            }
        }
        if (!$externalCallback) {
            $db = Application::$app->db->pdo;
            $txStmt = $db->prepare("SELECT gateway_response FROM transactions WHERE reference = :ref LIMIT 1");
            $txStmt->execute(['ref' => $reference]);
            $rawGw = $txStmt->fetchColumn();
            if ($rawGw) {
                $parsedGw = json_decode($rawGw, true);
                $externalCallback = $parsedGw['order_data']['external_callback_url'] ?? ($parsedGw['external_callback_url'] ?? null);
            }
        }

        if ($result['success']) {
            $event = $result['event'] ?? [];
            $eventId = $event['id'] ?? 0;
            $tx = $result['transaction'] ?? [];

            // Resolve attendee name and email with multi-layer fallback
            $attendeeName = !empty($result['attendee_name']) && $result['attendee_name'] !== 'Attendee' 
                ? $result['attendee_name'] 
                : (!empty($tx['payer_name']) && $tx['payer_name'] !== 'Attendee' ? $tx['payer_name'] : '');
            $attendeeEmail = !empty($result['attendee_email']) ? $result['attendee_email'] : ($tx['payer_email'] ?? '');
            $totalAmount = (float)(!empty($result['total_amount']) ? $result['total_amount'] : ($tx['total_amount'] ?? 0));

            // Session pending_order fallback
            $pending = Application::$app->session ? Application::$app->session->get('pending_order') : null;
            if (empty($attendeeName) && !empty($pending['attendee_name'])) {
                $attendeeName = $pending['attendee_name'];
            }
            if (empty($attendeeEmail) && !empty($pending['attendee_email'])) {
                $attendeeEmail = $pending['attendee_email'];
            }

            // Ticket rows fallback
            if (empty($attendeeName) && !empty($result['tickets'][0]['attendee_name'])) {
                $attendeeName = $result['tickets'][0]['attendee_name'];
            }
            if (empty($attendeeEmail) && !empty($result['tickets'][0]['attendee_email'])) {
                $attendeeEmail = $result['tickets'][0]['attendee_email'];
            }

            if (empty($attendeeName)) {
                $attendeeName = 'Attendee';
            }

            $attendeePhone = !empty($tx['payer_phone']) ? $tx['payer_phone'] : (!empty($pending['attendee_phone']) ? $pending['attendee_phone'] : (!empty($result['tickets'][0]['attendee_phone']) ? $result['tickets'][0]['attendee_phone'] : ''));

            Application::$app->session->set('order_success', [
                'event_id' => $eventId,
                'event_name' => $event['name'] ?? 'Event',
                'event_date' => $event['date'] ?? '',
                'event_location' => $event['location'] ?? '',
                'attendee_name' => $attendeeName,
                'attendee_email' => $attendeeEmail,
                'attendee_phone' => $attendeePhone,
                'payment_method' => 'PAYSTACK',
                'payment_reference' => $reference,
                'total_amount' => $totalAmount,
                'tickets' => $result['tickets'] ?? [],
                'addons' => $result['addons'] ?? []
            ]);

            // Redirect to external host domain if callback URL was specified and verified safe
            $isSafeCallback = function($url) {
                if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
                    return false;
                }
                $scheme = strtolower(parse_url($url, PHP_URL_SCHEME) ?? '');
                return in_array($scheme, ['http', 'https'], true);
            };

            if (!empty($externalCallback) && $isSafeCallback($externalCallback)) {
                $sep = str_contains($externalCallback, '?') ? '&' : '?';
                return redirect($externalCallback . $sep . 'reference=' . urlencode($reference) . '&status=success');
            }

            return redirect('/success?ref=' . urlencode($reference));
        }

        // Redirect to external host domain on failure if callback was specified and verified safe
        if (!empty($externalCallback) && isset($isSafeCallback) && $isSafeCallback($externalCallback)) {
            $sep = str_contains($externalCallback, '?') ? '&' : '?';
            return redirect($externalCallback . $sep . 'reference=' . urlencode($reference) . '&status=error&message=' . urlencode($result['message'] ?? 'Payment verification failed.'));
        }

        Application::$app->session->setFlash('error', $result['message'] ?? 'Payment verification failed.');
        return redirect('/');
    }

    /**
     * Public Self-Service Ticket Recovery View (Disconnection Protection)
     */
    public function verifyOrderView(Request $request, $reference = null)
    {
        $ref = $reference ?: ($request->getBody()['reference'] ?? '');
        return $this->render('checkout/verify-order', [
            'reference' => $ref
        ]);
    }

    /**
     * Public Self-Service Ticket Recovery Action
     */
    public function verifyOrderPost(Request $request)
    {
        $data = $request->getBody();
        $reference = trim((string)($data['reference'] ?? ''));
        $targetEmail = trim((string)($data['email'] ?? ''));

        if (empty($reference)) {
            Application::$app->session->setFlash('error', 'Please provide a valid payment reference.');
            return redirect('/order/verify');
        }

        $paymentService = new \App\Services\PaymentService();
        $result = $paymentService->reverifyTransaction($reference);

        if ($result['success']) {
            if (!empty($targetEmail)) {
                $paymentService->resendOrderTickets($reference, $targetEmail);
            }
            Application::$app->session->setFlash('success', 'Your payment was successfully verified! Your tickets have been activated and emailed to you.');
            return redirect('/order/verify/' . urlencode($reference));
        }

        Application::$app->session->setFlash('error', $result['message'] ?? 'Payment verification was not successful on Paystack.');
        return redirect('/order/verify/' . urlencode($reference));
    }

    /**
     * Public Self-Service Action: Resend ticket confirmation email to customer.
     */
    public function resendOrderEmail(Request $request)
    {
        $data = $request->getBody();
        $reference = trim((string)($data['reference'] ?? ''));
        $email = trim((string)($data['email'] ?? ''));

        if (empty($reference)) {
            Application::$app->session->setFlash('error', 'Please provide a valid payment reference.');
            return redirect('/order/verify');
        }

        $paymentService = new \App\Services\PaymentService();
        $res = $paymentService->resendOrderTickets($reference, $email ?: null);

        if ($res['success']) {
            Application::$app->session->setFlash('success', $res['message']);
        } else {
            Application::$app->session->setFlash('error', $res['message']);
        }

        return redirect('/order/verify/' . urlencode($reference));
    }

    /**
     * Direct GET link to re-dispatch ticket passes to buyer email.
     */
    public function resendOrderEmailGet(Request $request, $reference = null)
    {
        $ref = trim((string)($reference ?: ($request->getBody()['reference'] ?? '')));
        if (empty($ref)) {
            return redirect('/');
        }

        $paymentService = new \App\Services\PaymentService();
        $res = $paymentService->resendOrderTickets($ref);

        if ($res['success']) {
            Application::$app->session->setFlash('success', $res['message']);
        } else {
            Application::$app->session->setFlash('error', $res['message']);
        }

        return redirect('/success?ref=' . urlencode($ref));
    }

    /**
     * AJAX Endpoint: Generate & Dispatch WhatsApp Admission Pass with Scannable QR Link.
     */
    public function sendWhatsAppPass(Request $request)
    {
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        $data = $request->getBody();
        $reference = trim((string)($data['reference'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));

        if (empty($reference)) {
            echo json_encode(['success' => false, 'message' => 'Missing order reference or ticket code.']);
            exit;
        }

        $db = Application::$app->db->pdo;

        // 1. Resolve ticket(s) and transaction
        $tStmt = $db->prepare("
            SELECT t.*, tt.name as ticket_tier,
                   e.id as event_id, e.name as event_name, e.date as event_date, e.location as event_location, e.image as event_image
            FROM tickets t
            INNER JOIN events e ON t.event_id = e.id
            LEFT JOIN ticket_types tt ON t.ticket_type_id = tt.id
            WHERE t.id = :ref OR t.status_detail LIKE :ref_like
            ORDER BY t.id ASC
        ");
        $tStmt->execute([
            'ref' => $reference,
            'ref_like' => '%' . $reference . '%'
        ]);
        $tickets = $tStmt->fetchAll(\PDO::FETCH_ASSOC);

        // Fallback: check transactions table
        if (empty($tickets)) {
            $txStmt = $db->prepare("SELECT * FROM transactions WHERE reference = :ref LIMIT 1");
            $txStmt->execute(['ref' => $reference]);
            $tx = $txStmt->fetch(\PDO::FETCH_ASSOC);

            if ($tx) {
                if (empty($phone) && !empty($tx['payer_phone'])) {
                    $phone = $tx['payer_phone'];
                }
                $tStmt2 = $db->prepare("
                    SELECT t.*, tt.name as ticket_tier,
                           e.id as event_id, e.name as event_name, e.date as event_date, e.location as event_location, e.image as event_image
                    FROM tickets t
                    INNER JOIN events e ON t.event_id = e.id
                    LEFT JOIN ticket_types tt ON t.ticket_type_id = tt.id
                    WHERE t.event_id = :event_id AND LOWER(t.attendee_email) = :email
                    ORDER BY t.id ASC
                ");
                $tStmt2->execute([
                    'event_id' => $tx['event_id'],
                    'email' => strtolower(trim($tx['payer_email']))
                ]);
                $tickets = $tStmt2->fetchAll(\PDO::FETCH_ASSOC);
            }
        }

        if (empty($tickets)) {
            echo json_encode(['success' => false, 'message' => 'No tickets found for this order.']);
            exit;
        }

        $firstTicket = $tickets[0];
        $event = [
            'id' => $firstTicket['event_id'],
            'name' => $firstTicket['event_name'],
            'date' => $firstTicket['event_date'],
            'location' => $firstTicket['event_location']
        ];

        // If phone is provided or updated, save it to the tickets and transaction
        if (!empty($phone)) {
            $ticketIds = array_column($tickets, 'id');
            $placeholders = implode(',', array_fill(0, count($ticketIds), '?'));
            $uStmt = $db->prepare("UPDATE tickets SET attendee_phone = ? WHERE id IN ($placeholders)");
            $uStmt->execute(array_merge([$phone], $ticketIds));

            $db->prepare("UPDATE transactions SET payer_phone = :phone WHERE reference = :ref")
               ->execute(['phone' => $phone, 'ref' => $reference]);
        } else {
            $phone = $firstTicket['attendee_phone'] ?? '';
        }

        // Build WhatsApp Pass message
        $siteTitle = site_setting('site_title', 'Eventlyy');
        $message = \App\Services\WhatsAppService::buildTicketPassMessage($event, $firstTicket, $siteTitle);
        $dispatchRes = \App\Services\WhatsAppService::dispatch($phone, $message);

        echo json_encode([
            'success' => true,
            'whatsapp_url' => $dispatchRes['whatsapp_url'],
            'provider' => $dispatchRes['provider'],
            'phone' => $phone,
            'message' => 'WhatsApp ticket pass ready! Click below to send directly on WhatsApp.'
        ]);
        exit;
    }

    /**
     * Automated Cron: Reconcile any pending transactions
     */
    public function reconcilePaymentsCron(Request $request)
    {
        $paymentService = new \App\Services\PaymentService();
        $result = $paymentService->reconcilePendingTransactions(24);

        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode([
            'status' => true,
            'summary' => $result,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }

    /**
     * Automated Cron / Worker: Process queued background emails
     */
    public function processEmailQueueCron(Request $request)
    {
        $secret = trim((string) env('EMAIL_QUEUE_CRON_SECRET', ''));
        $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        $providedSecret = '';
        if (preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches)) {
            $providedSecret = trim($matches[1]);
        } elseif (!empty($_SERVER['HTTP_X_EMAIL_QUEUE_SECRET'])) {
            $providedSecret = trim($_SERVER['HTTP_X_EMAIL_QUEUE_SECRET']);
        }

        if ($secret === '' || $providedSecret === '' || !hash_equals($secret, $providedSecret)) {
            if (!headers_sent()) {
                header('Content-Type: application/json');
            }
            http_response_code($secret === '' ? 503 : 403);
            echo json_encode([
                'status' => false,
                'error' => $secret === '' ? 'Email queue worker is not configured.' : 'Unauthorized.'
            ]);
            exit;
        }

        $limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 30;
        $result = \Ace\EmailQueue::processQueue($limit);

        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode([
            'status' => true,
            'result' => $result,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }

    /**
     * Direct ticket issuance for non-gateway payments (Stripe placeholder, etc.)
     */
    private function issueTicketsDirectly(
        array $event, 
        string $name, 
        string $email, 
        string $paymentMethod, 
        array $qtyMap, 
        array $ticketTypes, 
        ?string $promoCode = null, 
        float $discountAmount = 0.00, 
        ?string $refCode = null, 
        array $attendees = [],
        ?string $phone = null,
        bool $whatsappDelivery = false,
        array $selectedAddons = []
    )
    {
        $db = Application::$app->db->pdo;
        $eventId = $event['id'];
        $currentUser = Application::$app->user;
        $userId = $currentUser ? $currentUser->id : null;

        $createdTickets = [];
        $subtotal = 0.00;

        // Calculate raw ticket subtotal
        foreach ($ticketTypes as $tt) {
            $ttId = $tt['id'];
            $qty = isset($qtyMap[$ttId]) ? (int)$qtyMap[$ttId] : 0;
            if ($qty > 0) {
                $subtotal += ((float)$tt['price'] * $qty);
            }
        }

        // Calculate proportional discount ratio to deduct promo code discount from ticket seat prices
        $discountRatio = ($subtotal > 0 && $discountAmount > 0)
            ? min(1.0, $discountAmount / $subtotal)
            : 0.0;

        $db->beginTransaction();
        try {
            foreach ($ticketTypes as $tt) {
                $ttId = $tt['id'];
                $qty = isset($qtyMap[$ttId]) ? (int)$qtyMap[$ttId] : 0;

                if ($qty > 0) {
                    $itemSubtotal = (float)$tt['price'] * $qty;
                    $discountedTierTotal = max(0.00, round($itemSubtotal * (1.0 - $discountRatio), 2));
                    $admits = max(1, (int)($tt['admits'] ?? 1));
                    $totalPassesForTier = $qty * $admits;
                    $remainingTierTotal = $discountedTierTotal;

                    for ($i = 0; $i < $totalPassesForTier; $i++) {
                        if ($i === $totalPassesForTier - 1) {
                            $seatPrice = max(0.00, round($remainingTierTotal, 2));
                        } else {
                            $seatPrice = max(0.00, round($discountedTierTotal / $totalPassesForTier, 2));
                            $remainingTierTotal -= $seatPrice;
                        }
                        $ticketCode = 'EV-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

                        $attName = $attendees[$ttId][$i]['name'] ?? ($attendees[$i]['name'] ?? $name);
                        $attEmail = $attendees[$ttId][$i]['email'] ?? ($attendees[$i]['email'] ?? $email);
                        $attPhone = $attendees[$ttId][$i]['phone'] ?? ($attendees[$i]['phone'] ?? $phone);
                        $attSeat = $attendees[$ttId][$i]['assigned_seat'] ?? ($attendees[$i]['assigned_seat'] ?? null);
                        $attRole = $attendees[$ttId][$i]['attendee_role'] ?? ($attendees[$i]['attendee_role'] ?? ($i === 0 ? 'primary' : 'group_member'));
                        if (!in_array($attRole, ['primary', 'plus_one', 'group_member'])) {
                            $attRole = 'primary';
                        }
                        if (($tt['ticket_kind'] ?? '') === 'duo' || $admits === 2) {
                            if ($i % 2 === 1) $attRole = 'plus_one';
                        }

                        // Auto-assign seat if not explicitly provided or missing seat number
                        $hasSeating = (!empty($tt['has_seating']) || !empty($tt['section_name']));
                        if ($hasSeating) {
                            $parsedNum = \App\Models\Ticket::parseSeatNumber($attSeat);
                            if (empty($attSeat) || $parsedNum === null) {
                                $start = (isset($tt['seat_start']) && is_numeric($tt['seat_start'])) ? (int)$tt['seat_start'] : 1;
                                $occupied = \App\Models\Ticket::getOccupiedSeatNumbers((int)$tt['id']);
                                $cursor = $start;
                                for ($step = 0; $step <= $i; $step++) {
                                    while (in_array($cursor, $occupied, true)) {
                                        $cursor++;
                                    }
                                    if ($step < $i) {
                                        $occupied[] = $cursor;
                                        $cursor++;
                                    }
                                }
                                $attSeat = \App\Models\Ticket::formatSeatString($tt, $cursor);
                            }
                        }

                        if (empty($attName)) $attName = $name;
                        if (empty($attEmail)) $attEmail = $email;
                        if (empty($attPhone)) $attPhone = $phone;

                        $seatLabel = $admits > 1 ? " (Guest " . ($i + 1) . " of " . $totalPassesForTier . ")" : "";
                        if (!empty($attSeat)) {
                            $seatLabel .= " | " . $attSeat;
                        }
                        $typeNameDisplay = $tt['name'] . $seatLabel;

                        $securityPin = str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
                        $ticketPassFee = !empty($event['pass_fee']) ? 1 : 0;
                        $insertStmt = $db->prepare("
                            INSERT INTO tickets (
                                id, event_id, ticket_type_id, user_id, attendee_name, attendee_email, 
                                attendee_phone, price, pass_fee, status, status_detail, security_pin, 
                                assigned_seat, attendee_role, purchase_date
                            ) VALUES (
                                :id, :event_id, :ticket_type_id, :user_id, :name, :email, 
                                :phone, :price, :pass_fee, 'Paid', :status_detail, :security_pin, 
                                :assigned_seat, :attendee_role, NOW()
                            )
                        ");
                        // Note: $reference is set after the loop; we'll update status_detail after reference is generated
                        $insertStmt->execute([
                            'id' => $ticketCode,
                            'event_id' => $eventId,
                            'ticket_type_id' => $ttId,
                            'user_id' => $userId,
                            'name' => $attName,
                            'email' => $attEmail,
                            'phone' => $attPhone ?: null,
                            'price' => $seatPrice,
                            'pass_fee' => $ticketPassFee,
                            'status_detail' => '', // placeholder, updated below after reference is generated
                            'security_pin' => $securityPin,
                            'assigned_seat' => $attSeat ?: null,
                            'attendee_role' => $attRole
                        ]);

                        $createdTickets[] = [
                            'ticket_code' => $ticketCode,
                            'attendee_name' => $attName,
                            'attendee_email' => $attEmail,
                            'attendee_phone' => $attPhone,
                            'ticket_type' => $typeNameDisplay,
                            'base_ticket_type' => $tt['name'],
                            'price' => $seatPrice,
                            'security_pin' => $securityPin,
                            'assigned_seat' => $attSeat ?: null,
                            'attendee_role' => $attRole,
                            'ticket_kind' => $tt['ticket_kind'] ?? 'standard',
                            'section_name' => $tt['section_name'] ?? null,
                            'row_name' => $tt['row_name'] ?? null,
                            'has_seating' => !empty($tt['has_seating']),
                            'admits' => (int)($tt['admits'] ?? 1)
                        ];
                    }
                }
            }

            if (empty($createdTickets)) {
                $db->rollBack();
                Application::$app->session->setFlash('error', 'Please select at least 1 ticket to complete purchase.');
                redirect(event_url($event));
                return;
            }

            // Calculate Add-Ons subtotal
            $addonsSubtotal = 0.00;
            foreach ($selectedAddons as $sa) {
                $addonsSubtotal += (float)($sa['total_price'] ?? 0.0);
            }
            $combinedSubtotal = $subtotal + $addonsSubtotal;

            $platformFeePercent = (float)get_setting('platform_fee', 5);
            $fee = (!empty($event['pass_fee']) && $combinedSubtotal > 0) ? ($combinedSubtotal * ($platformFeePercent / 100)) : 0.00;
            $netSubtotal = max(0, $combinedSubtotal - $discountAmount);
            $extraCharge = $netSubtotal > 0 ? (float)get_setting('extra_charge', 100.00) : 0.00;
            $totalPaid = $netSubtotal > 0 ? max(0, $netSubtotal + $fee + $extraCharge) : 0.00;
            $isFree = ($totalPaid <= 0.00);
            $paymentMethodStr = $isFree ? 'FREE' : strtoupper($paymentMethod);

            $referralId = Application::$app->session->get('event_ref_' . $eventId) ?: ($_COOKIE['event_ref_' . $eventId] ?? null);
            if (!$referralId && !empty($refCode)) {
                $refStmt = $db->prepare("SELECT id FROM event_referrals WHERE event_id = :event_id AND referral_code = :code AND status = 'active' LIMIT 1");
                $refStmt->execute(['event_id' => $eventId, 'code' => strtolower($refCode)]);
                $refRow = $refStmt->fetch();
                if ($refRow) {
                    $referralId = (int)$refRow['id'];
                }
            }

            $reference = 'EVT-' . $eventId . '-' . strtoupper(bin2hex(random_bytes(6)));

            // Link tickets to this transaction reference via status_detail
            $ticketIds = array_column($createdTickets, 'ticket_code');
            if (!empty($ticketIds)) {
                $placeholders = implode(',', array_fill(0, count($ticketIds), '?'));
                $statusDetailText = ($isFree ? 'Free' : ucfirst($paymentMethod)) . ' Ref: ' . $reference;
                $updateDetailStmt = $db->prepare("UPDATE tickets SET status_detail = ? WHERE id IN ($placeholders)");
                $updateDetailStmt->execute(array_merge([$statusDetailText], $ticketIds));
            }

            // Record completed transaction
            $trxStmt = $db->prepare("
                INSERT INTO transactions (reference, event_id, user_id, payer_name, payer_email, payer_phone, type, payment_method, subtotal_amount, fee_amount, extra_charge_amount, referral_id, promo_code, discount_amount, total_amount, status)
                VALUES (:reference, :event_id, :user_id, :payer_name, :payer_email, :payer_phone, 'payment', :payment_method, :subtotal_amount, :fee_amount, :extra_charge_amount, :referral_id, :promo_code, :discount_amount, :total_amount, 'completed')
            ");
            $trxStmt->execute([
                'reference' => $reference,
                'event_id' => $eventId,
                'user_id' => $userId,
                'payer_name' => $name,
                'payer_email' => $email,
                'payer_phone' => $phone ?: null,
                'payment_method' => strtolower($paymentMethodStr),
                'subtotal_amount' => $combinedSubtotal,
                'fee_amount' => $fee,
                'extra_charge_amount' => $extraCharge,
                'referral_id' => $referralId,
                'promo_code' => $promoCode,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalPaid
            ]);
            $insertedTxId = $db->lastInsertId();

            // Insert purchased add-ons if any
            if (!empty($selectedAddons) && is_array($selectedAddons)) {
                foreach ($selectedAddons as $sa) {
                    $addonId = (int)($sa['addon_id'] ?? 0);
                    $addonQty = (int)($sa['quantity'] ?? 0);
                    $addonUnitPrice = (float)($sa['unit_price'] ?? 0);
                    $addonTotalPrice = (float)($sa['total_price'] ?? ($addonUnitPrice * $addonQty));

                    if ($addonId > 0 && $addonQty > 0) {
                        $oaStmt = $db->prepare("
                            INSERT INTO order_addons (transaction_id, event_id, addon_id, user_id, buyer_name, buyer_email, quantity, unit_price, total_price, redemption_status, created_at)
                            VALUES (:tx_id, :event_id, :addon_id, :user_id, :buyer_name, :buyer_email, :quantity, :unit_price, :total_price, 'pending', NOW())
                        ");
                        $oaStmt->execute([
                            'tx_id' => $insertedTxId,
                            'event_id' => $eventId,
                            'addon_id' => $addonId,
                            'user_id' => $userId,
                            'buyer_name' => $name,
                            'buyer_email' => $email,
                            'quantity' => $addonQty,
                            'unit_price' => $addonUnitPrice,
                            'total_price' => $addonTotalPrice
                        ]);

                        // Increment sold_count in event_addons
                        $db->prepare("UPDATE event_addons SET sold_count = sold_count + :qty WHERE id = :addon_id")
                           ->execute(['qty' => $addonQty, 'addon_id' => $addonId]);
                    }
                }
            }

            // Attribute promo code or trivia reward code usage
            if (!empty($promoCode)) {
                $tSubStmt = $db->prepare("
                    SELECT s.id 
                    FROM event_trivia_submissions s
                    INNER JOIN event_trivia t ON t.id = s.trivia_id
                    WHERE t.event_id = :event_id 
                    AND UPPER(t.reward_promo_code) = :code 
                    AND s.is_winner = 1 
                    AND s.redeemed_at IS NULL
                    AND (
                        (:uid IS NOT NULL AND s.user_id = :uid2)
                        OR (:email_check != '' AND LOWER(s.player_email) = :email_match)
                    )
                    ORDER BY s.id DESC LIMIT 1
                ");
                $tSubStmt->execute([
                    'event_id' => $eventId,
                    'code' => $promoCode,
                    'uid' => $userId,
                    'uid2' => $userId,
                    'email_check' => strtolower(trim($email)),
                    'email_match' => strtolower(trim($email))
                ]);
                $tSubId = $tSubStmt->fetchColumn();

                if ($tSubId) {
                    $db->prepare("UPDATE event_trivia_submissions SET redeemed_at = NOW(), transaction_id = :tx_id WHERE id = :sub_id")
                       ->execute(['tx_id' => $insertedTxId, 'sub_id' => $tSubId]);
                } else {
                    $promoIncStmt = $db->prepare("UPDATE promo_codes SET used_count = used_count + 1 WHERE code = :code");
                    $promoIncStmt->execute(['code' => $promoCode]);
                }
            }

            // Attribute ticket sales to referral if present
            if (!empty($referralId)) {
                \App\Models\EventReferral::recordSale((int)$referralId, count($createdTickets), (float)$subtotal);
                Application::$app->session->remove('event_ref_' . $eventId);
                if (!headers_sent()) {
                    @setcookie('event_ref_' . $eventId, '', time() - 3600, '/');
                    @setcookie('event_ref_code_' . $eventId, '', time() - 3600, '/');
                }
            }

            $db->commit();

            (new \App\Services\HostPurchaseNotificationService())->notifyOfTicketPurchase(
                $event,
                $createdTickets,
                $name,
                $email,
                $totalPaid,
                $reference,
                $paymentMethodStr
            );

            // ── Queue confirmation emails for background delivery ──────────
            $formattedDate = !empty($event['date']) ? date('D, M d, Y • g:i A', strtotime($event['date'])) : 'TBA';
            $emailMessages = [];

            // Primary buyer confirmation
            $emailMessages[] = [
                'to' => $email,
                'name' => $name,
                'subject' => 'Your Ticket Confirmation - ' . $event['name'],
                'view' => 'emails/ticket_confirmation',
                'params' => [
                    'attendee_name' => $name,
                    'event_name' => $event['name'],
                    'event_date' => $formattedDate,
                    'event_location' => $event['location'] ?? 'Venue TBA',
                    'payment_method' => $paymentMethodStr,
                    'total_amount' => $totalPaid,
                    'tickets' => $createdTickets,
                    'addons' => $selectedAddons
                ]
            ];

            // Individual guest passes
            $guestPassesByEmail = [];
            foreach ($createdTickets as $ticket) {
                $gEmail = strtolower(trim($ticket['attendee_email'] ?? ''));
                if (!empty($gEmail) && filter_var($gEmail, FILTER_VALIDATE_EMAIL) && $gEmail !== strtolower($email)) {
                    $guestPassesByEmail[$gEmail][] = $ticket;
                }
            }
            foreach ($guestPassesByEmail as $gEmail => $gTickets) {
                $gName = $gTickets[0]['attendee_name'] ?? 'Valued Guest';
                $emailMessages[] = [
                    'to' => $gEmail,
                    'name' => $gName,
                    'subject' => 'Your Admission Pass for ' . $event['name'],
                    'view' => 'emails/issued_ticket',
                    'params' => [
                        'header_title' => 'Your Event Admission Pass',
                        'header_subtitle' => 'Official admission pass reserved by ' . ($name ?: 'a friend'),
                        'greeting_text' => 'An admission pass for <strong>' . e($event['name']) . '</strong> has been reserved for you by <strong>' . e($name) . '</strong>. Your scannable pass and admission details are below.',
                        'attendee_name' => $gName,
                        'event_name' => $event['name'],
                        'event_date' => $formattedDate,
                        'event_location' => $event['location'] ?? 'Venue TBA',
                        'payment_method' => $paymentMethodStr,
                        'tickets' => $gTickets
                    ]
                ];
            }

            // Queue all emails and schedule background processing
            try {
                \Ace\EmailQueue::queueMessages($emailMessages, $reference, 5);
                \Ace\EmailQueue::processAfterResponse();
            } catch (\Throwable $queueErr) {
                // Fallback: try direct send if queue is unavailable (e.g. table doesn't exist yet)
                error_log("EmailQueue unavailable, falling back to direct send: " . $queueErr->getMessage());
                try {
                    \Ace\Mail::sendMessages($emailMessages);
                } catch (\Throwable $mailErr) {
                    error_log("Direct mail fallback also failed: " . $mailErr->getMessage());
                }
            }

            Application::$app->session->set('order_success', [
                'event_id' => $event['id'],
                'event_name' => $event['name'],
                'event_date' => $event['date'],
                'event_location' => $event['location'],
                'attendee_name' => $name,
                'attendee_email' => $email,
                'attendee_phone' => $phone,
                'payment_method' => $paymentMethodStr,
                'payment_reference' => $reference,
                'total_amount' => $totalPaid,
                'tickets' => $createdTickets,
                'addons' => $selectedAddons
            ]);

            return redirect('/success?ref=' . urlencode($reference));
        } catch (\Exception $e) {
            $db->rollBack();
            Application::$app->session->setFlash('error', 'Checkout processing failed: ' . $e->getMessage());
            return redirect('/checkout/' . $eventId);
        }
    }

    /**
     * Render Order Success Confirmation Page.
     */
    public function success(Request $request): string
    {
        $order = Application::$app->session->get('order_success');
        $ref = trim((string)($_GET['ref'] ?? ($order['payment_reference'] ?? '')));

        $db = Application::$app->db->pdo;

        // If order in session is missing or has placeholder 'Attendee', restore from database
        if (!empty($ref) && (!$order || empty($order['attendee_name']) || $order['attendee_name'] === 'Attendee')) {
            $txStmt = $db->prepare("SELECT * FROM transactions WHERE reference = :ref LIMIT 1");
            $txStmt->execute(['ref' => $ref]);
            $tx = $txStmt->fetch(\PDO::FETCH_ASSOC);

            // If not found in transactions, check if $ref is a ticket code (EV-XXXXXXXX)
            if (!$tx) {
                $tCodeStmt = $db->prepare("SELECT * FROM tickets WHERE id = :id LIMIT 1");
                $tCodeStmt->execute(['id' => $ref]);
                $tMatch = $tCodeStmt->fetch(\PDO::FETCH_ASSOC);
                if ($tMatch) {
                    if (!empty($tMatch['status_detail']) && preg_match('/(?:Ref:\s*)([A-Za-z0-9\-_]+)/i', $tMatch['status_detail'], $mRef)) {
                        $txStmt->execute(['ref' => trim($mRef[1])]);
                        $tx = $txStmt->fetch(\PDO::FETCH_ASSOC);
                    }
                    if (!$tx) {
                        $tx = [
                            'reference' => $tMatch['id'],
                            'event_id' => $tMatch['event_id'],
                            'payer_name' => $tMatch['attendee_name'],
                            'payer_email' => $tMatch['attendee_email'],
                            'payment_method' => 'FREE',
                            'total_amount' => (float)$tMatch['price']
                        ];
                    }
                }
            }

            if ($tx) {
                // Fetch event
                $eventStmt = $db->prepare("SELECT * FROM events WHERE id = :event_id LIMIT 1");
                $eventStmt->execute(['event_id' => $tx['event_id']]);
                $event = $eventStmt->fetch(\PDO::FETCH_ASSOC) ?: [];

                // Fetch tickets with ticket_type name
                $resolvedRef = $tx['reference'] ?? $ref;
                $tStmt = $db->prepare("
                    SELECT t.*, tt.name as ticket_type, t.id as ticket_code,
                           tt.ticket_kind, tt.admits, tt.section_name, tt.row_name, 
                           tt.seat_prefix, tt.seat_start, tt.seat_end, tt.has_seating, 
                           tt.description as ticket_description
                    FROM tickets t 
                    LEFT JOIN ticket_types tt ON t.ticket_type_id = tt.id 
                    WHERE t.status_detail LIKE :ref1 OR t.status_detail LIKE :ref2 OR t.id = :ref3
                    ORDER BY t.id ASC
                ");
                $tStmt->execute([
                    'ref1' => '%' . $resolvedRef . '%',
                    'ref2' => '%' . $ref . '%',
                    'ref3' => $ref
                ]);
                $tickets = $tStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

                // Fallback for older free tickets without status_detail
                if (empty($tickets) && !empty($tx['event_id']) && !empty($tx['payer_email'])) {
                    $fbTStmt = $db->prepare("
                        SELECT t.*, tt.name as ticket_type, t.id as ticket_code,
                               tt.ticket_kind, tt.admits, tt.section_name, tt.row_name, 
                               tt.seat_prefix, tt.seat_start, tt.seat_end, tt.has_seating, 
                               tt.description as ticket_description
                        FROM tickets t 
                        LEFT JOIN ticket_types tt ON t.ticket_type_id = tt.id 
                        WHERE t.event_id = :event_id AND LOWER(t.attendee_email) = :email
                        ORDER BY t.id ASC
                    ");
                    $fbTStmt->execute([
                        'event_id' => $tx['event_id'],
                        'email' => strtolower(trim($tx['payer_email']))
                    ]);
                    $tickets = $fbTStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
                }

                $payerName = !empty($tx['payer_name']) && $tx['payer_name'] !== 'Attendee' 
                    ? $tx['payer_name'] 
                    : (!empty($tickets[0]['attendee_name']) && $tickets[0]['attendee_name'] !== 'Attendee' ? $tickets[0]['attendee_name'] : 'Attendee');
                $payerEmail = !empty($tx['payer_email']) ? $tx['payer_email'] : (!empty($tickets[0]['attendee_email']) ? $tickets[0]['attendee_email'] : '');
                $payerPhone = !empty($tx['payer_phone']) ? $tx['payer_phone'] : (!empty($tickets[0]['attendee_phone']) ? $tickets[0]['attendee_phone'] : ($order['attendee_phone'] ?? ''));

                $order = [
                    'event_id' => $tx['event_id'],
                    'event_name' => $event['name'] ?? 'Event',
                    'event_date' => $event['date'] ?? '',
                    'event_location' => $event['location'] ?? '',
                    'attendee_name' => $payerName,
                    'attendee_email' => $payerEmail,
                    'attendee_phone' => $payerPhone,
                    'payment_method' => strtoupper($tx['payment_method'] ?? 'PAYSTACK'),
                    'payment_reference' => $resolvedRef,
                    'total_amount' => (float)($tx['total_amount'] ?? 0),
                    'tickets' => !empty($tickets) ? $tickets : ($order['tickets'] ?? [])
                ];

                Application::$app->session->set('order_success', $order);
            }
        }

        if ($order) {
            // Ensure every ticket in order has full seating, section, row, and ticket_kind details
            if (!empty($order['tickets'])) {
                foreach ($order['tickets'] as &$ot) {
                    $code = $ot['ticket_code'] ?? ($ot['id'] ?? '');
                    if ($code && (empty($ot['assigned_seat']) || empty($ot['ticket_kind']) || empty($ot['section_name']))) {
                        $rowStmt = $db->prepare("
                            SELECT t.assigned_seat, t.attendee_role, tt.ticket_kind, tt.admits, 
                                   tt.section_name, tt.row_name, tt.seat_prefix, tt.has_seating, 
                                   tt.description as ticket_description 
                            FROM tickets t 
                            LEFT JOIN ticket_types tt ON t.ticket_type_id = tt.id 
                            WHERE t.id = :code LIMIT 1
                        ");
                        $rowStmt->execute(['code' => $code]);
                        $dbRow = $rowStmt->fetch(\PDO::FETCH_ASSOC);
                        if ($dbRow) {
                            if (empty($ot['assigned_seat']) && !empty($dbRow['assigned_seat'])) {
                                $ot['assigned_seat'] = $dbRow['assigned_seat'];
                            }
                            if (empty($ot['attendee_role']) && !empty($dbRow['attendee_role'])) {
                                $ot['attendee_role'] = $dbRow['attendee_role'];
                            }
                            if (empty($ot['ticket_kind']) && !empty($dbRow['ticket_kind'])) {
                                $ot['ticket_kind'] = $dbRow['ticket_kind'];
                            }
                            if (empty($ot['section_name']) && !empty($dbRow['section_name'])) {
                                $ot['section_name'] = $dbRow['section_name'];
                            }
                            if (empty($ot['row_name']) && !empty($dbRow['row_name'])) {
                                $ot['row_name'] = $dbRow['row_name'];
                            }
                            if (!isset($ot['has_seating'])) {
                                $ot['has_seating'] = !empty($dbRow['has_seating']);
                            }
                            if (empty($ot['admits']) && !empty($dbRow['admits'])) {
                                $ot['admits'] = (int)$dbRow['admits'];
                            }
                        }
                    }
                }
                unset($ot);
            }

            if (empty($order['event_image']) || empty($order['event_slug'])) {
                $evStmt = null;
                if (!empty($order['event_id'])) {
                    $evStmt = $db->prepare("SELECT id, name, slug, custom_url, image, category, flyer_page_enabled FROM events WHERE id = :id LIMIT 1");
                    $evStmt->execute(['id' => $order['event_id']]);
                } elseif (!empty($order['event_name'])) {
                    $evStmt = $db->prepare("SELECT id, name, slug, custom_url, image, category, flyer_page_enabled FROM events WHERE name = :name ORDER BY id DESC LIMIT 1");
                    $evStmt->execute(['name' => $order['event_name']]);
                }
                if ($evStmt) {
                    $ev = $evStmt->fetch(\PDO::FETCH_ASSOC);
                    if ($ev) {
                        $order['event_id'] = $ev['id'];
                        $order['event_image'] = !empty($ev['image']) ? $ev['image'] : '';
                        $order['event_slug'] = !empty($ev['custom_url']) ? $ev['custom_url'] : ($ev['slug'] ?? $ev['id']);
                        $order['event_category'] = $ev['category'] ?? '';
                        $order['flyer_page_enabled'] = $ev['flyer_page_enabled'] ?? 0;
                        Application::$app->session->set('order_success', $order);
                    }
                }
            }
        }

        if (!$order) {
            redirect('/');
            return '';
        }

        return $this->render('success', [
            'title' => 'Purchase Success - ' . ($order['event_name'] ?? 'Event'),
            'order' => $order
        ]);
    }

    /**
     * Resolve the target event or active recurring occurrence by ID or slug.
     * Guarantees active/upcoming occurrences are selected over expired past occurrences.
     */
    protected function resolveCheckoutEvent($eventId): ?array
    {
        $db = (Application::$app && Application::$app->db) ? Application::$app->db->pdo : null;
        if (!$db) {
            $rootDir = defined('ROOT_DIR') ? ROOT_DIR : (Application::$ROOT_DIR ?: dirname(__DIR__, 2));
            $dbConfig = require $rootDir . '/config/database.php';
            $db = (new \Ace\Database($dbConfig))->pdo;
        }
        $completionHours = function_exists('event_completion_hours') ? event_completion_hours() : 12;
        $occSeq = isset($_GET['occ']) && is_numeric($_GET['occ']) ? (int)$_GET['occ'] : (isset($_POST['occ']) && is_numeric($_POST['occ']) ? (int)$_POST['occ'] : null);
        $occId = isset($_GET['occ_id']) && is_numeric($_GET['occ_id']) ? (int)$_GET['occ_id'] : (isset($_POST['occ_id']) && is_numeric($_POST['occ_id']) ? (int)$_POST['occ_id'] : (isset($_POST['event_id']) && is_numeric($_POST['event_id']) ? (int)$_POST['event_id'] : null));

        if ($occId && $occId > 0) {
            $stmt = $db->prepare("SELECT e.*, u.name as organizer_name, u.email as organizer_email FROM events e INNER JOIN users u ON e.organizer_id = u.id WHERE e.id = :id LIMIT 1");
            $stmt->execute(['id' => $occId]);
            $ev = $stmt->fetch();
            if ($ev) return $ev;
        }

        if (is_numeric($eventId) && (int)$eventId > 0) {
            $stmt = $db->prepare("SELECT e.*, u.name as organizer_name, u.email as organizer_email FROM events e INNER JOIN users u ON e.organizer_id = u.id WHERE e.id = :id LIMIT 1");
            $stmt->execute(['id' => (int)$eventId]);
            $ev = $stmt->fetch();
            if ($ev) return $ev;
        }

        if ($occSeq !== null) {
            $stmt = $db->prepare("
                SELECT e.*, u.name as organizer_name, u.email as organizer_email 
                FROM events e 
                INNER JOIN users u ON e.organizer_id = u.id 
                WHERE (e.slug = :slug OR e.custom_url = :custom_url)
                  AND e.recurrence_sequence = :occ
                LIMIT 1
            ");
            $stmt->execute(['slug' => $eventId, 'custom_url' => $eventId, 'occ' => $occSeq]);
            $ev = $stmt->fetch();
            if ($ev) return $ev;
        }

        // Prioritize active/upcoming occurrences for recurring events
        $stmt = $db->prepare("
            SELECT e.*, u.name as organizer_name, u.email as organizer_email
            FROM events e
            INNER JOIN users u ON e.organizer_id = u.id
            WHERE e.slug = :slug OR e.custom_url = :custom_url
            ORDER BY 
                CASE 
                    WHEN e.status = 'published' AND e.date >= NOW() - INTERVAL {$completionHours} HOUR THEN 0 
                    WHEN e.status = 'published' THEN 1
                    ELSE 2 
                END ASC,
                CASE WHEN e.date >= NOW() - INTERVAL {$completionHours} HOUR THEN e.date END ASC,
                e.date DESC
            LIMIT 1
        ");
        $stmt->execute(['slug' => $eventId, 'custom_url' => $eventId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * AJAX: Send a 6-digit OTP to the email owner for credit verification.
     */
    public function sendCreditOtpAjax(Request $request): string
    {
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        $data = $request->getBody();
        $email = trim((string)($data['email'] ?? ''));

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return json_encode(['success' => false, 'message' => 'Please provide a valid email address.']);
        }

        // Rate limit: max 5 OTP sends per session
        $sendCount = (int)Application::$app->session->get('credit_otp_send_count');
        if ($sendCount >= 5) {
            return json_encode(['success' => false, 'message' => 'Too many OTP requests. Please try again later.']);
        }

        $otpCode = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        Application::$app->session->set('credit_otp_code', $otpCode);
        Application::$app->session->set('credit_otp_email', strtolower($email));
        Application::$app->session->set('credit_otp_expires', time() + 600); // 10 min
        Application::$app->session->set('credit_otp_verified', false);
        Application::$app->session->set('credit_otp_attempts', 0);
        Application::$app->session->set('credit_otp_send_count', $sendCount + 1);

        // Send OTP email
        try {
            \Ace\Mail::send(
                $email,
                'Your Event Credit Verification Code - ' . site_setting('site_title', 'Eventlyy'),
                'emails/credit_otp',
                ['otpCode' => $otpCode]
            );
        } catch (\Throwable $e) {
            return json_encode(['success' => false, 'message' => 'Failed to send verification email. Please try again.']);
        }

        $masked = preg_replace('/(?<=.{2}).(?=.*@)/', '*', $email);
        return json_encode([
            'success' => true,
            'message' => 'Verification code sent to ' . $masked,
            'masked_email' => $masked
        ]);
    }

    /**
     * AJAX: Verify the 6-digit OTP for credit authorization.
     */
    public function verifyCreditOtpAjax(Request $request): string
    {
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        $data = $request->getBody();
        $otp = trim((string)($data['otp'] ?? ''));

        $storedCode = Application::$app->session->get('credit_otp_code');
        $storedEmail = Application::$app->session->get('credit_otp_email');
        $expires = (int)Application::$app->session->get('credit_otp_expires');
        $attempts = (int)Application::$app->session->get('credit_otp_attempts');

        if ($attempts >= 5) {
            return json_encode(['success' => false, 'message' => 'Too many failed attempts. Please request a new code.', 'locked' => true]);
        }

        if (empty($storedCode) || empty($storedEmail)) {
            return json_encode(['success' => false, 'message' => 'No OTP session found. Please request a new code.']);
        }

        if (time() > $expires) {
            return json_encode(['success' => false, 'message' => 'Verification code has expired. Please request a new code.', 'expired' => true]);
        }

        if ($otp !== $storedCode) {
            Application::$app->session->set('credit_otp_attempts', $attempts + 1);
            $remaining = 5 - ($attempts + 1);
            return json_encode(['success' => false, 'message' => "Invalid code. {$remaining} attempt(s) remaining."]);
        }

        // OTP verified successfully
        Application::$app->session->set('credit_otp_verified', true);
        return json_encode([
            'success' => true,
            'message' => 'Email verified! Credits authorized.',
            'email' => $storedEmail
        ]);
    }
}
