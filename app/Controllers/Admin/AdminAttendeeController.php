<?php

/**
 * AdminAttendeeController
 *
 * This controller handles admin attendee and ticket buyer directory routes.
 *
 * @package Evently
 * @subpackage Controllers/Admin
 * @author Celio Natti
 * @license MIT License
 * @version 1.0.0
 */

namespace App\Controllers\Admin;

use Ace\Controller;
use Ace\Request;
use App\Middlewares\AdminMiddleware;
use App\Services\AdminAttendeeService;
use App\Services\ExcelExportService;

class AdminAttendeeController extends Controller
{
    protected AdminAttendeeService $attendeeService;

    public function __construct()
    {
        $this->registerMiddleware(new AdminMiddleware());
        $this->attendeeService = new AdminAttendeeService();
    }

    public function index(Request $request)
    {
        $stats = $this->attendeeService->getAttendeeStats();

        $search = $request->getBody()['q'] ?? '';
        $type = $request->getBody()['type'] ?? '';
        $eventId = $request->getBody()['event_id'] ?? '';
        $includeFinance = $this->wantsFinance($request);
        $page = (int)($request->getBody()['page'] ?? 1);
        if ($page < 1) $page = 1;
        $limit = 15;

        $paginated = $this->attendeeService->getFilteredAttendees($search, $type, $eventId, $page, $limit);
        $attendees = $paginated['items'];
        $totalPages = $paginated['totalPages'];
        $events = $this->attendeeService->getEventsForFilter();

        return $this->render('admin/attendees', array_merge($stats, [
            'attendees' => $attendees,
            'search' => $search,
            'type' => $type,
            'eventId' => $eventId,
            'includeFinance' => $includeFinance,
            'page' => $page,
            'totalPages' => $totalPages,
            'events' => $events
        ]));
    }

    public function exportCsv(Request $request)
    {
        $search = $request->getBody()['q'] ?? '';
        $type = $request->getBody()['type'] ?? '';
        $eventId = $request->getBody()['event_id'] ?? '';
        $includeFinance = $this->wantsFinance($request);

        $attendees = $this->attendeeService->getAllAttendeesForExport($search, $type, $eventId);

        $eventSlug = 'all_events';
        $sheetTitle = 'Attendee Contacts';
        if (!empty($eventId)) {
            $db = \Ace\Application::$app->db->pdo;
            $evtStmt = $db->prepare("SELECT name FROM events WHERE id = :id LIMIT 1");
            $evtStmt->execute(['id' => $eventId]);
            $evtName = $evtStmt->fetchColumn();
            if ($evtName) {
                $eventSlug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', strtolower($evtName));
                $sheetTitle = (string)$evtName;
            }
        }

        $headers = [
            'First Name',
            'Last Name',
            'Full Name',
            'Email Address',
            'Phone / WhatsApp',
            'Account Type',
            'Marketing Segment',
            'Events Attended',
            'Event Categories',
            'Total Tickets',
            'Events Count',
            'First Purchase',
            'Last Purchase'
        ];

        if ($includeFinance) {
            $headers[] = 'Total Spent';
        }

        $rows = [];
        foreach ($attendees as $row) {
            $fullName = trim((string)($row['attendee_name'] ?? ''));
            $parts = preg_split('/\s+/', $fullName, 2) ?: [''];
            $firstName = $parts[0] ?? '';
            $lastName = $parts[1] ?? '';
            $totalEvents = (int)($row['total_events'] ?? 0);
            $totalTickets = (int)($row['total_tickets'] ?? 0);
            $segment = ($totalEvents > 1 || $totalTickets >= 3)
                ? 'VIP / Repeat Buyer'
                : (($row['attendee_type'] ?? '') === 'Registered User' ? 'Registered Member' : 'Guest Lead');

            $excelRow = [
                $firstName,
                $lastName,
                $fullName,
                (string)($row['attendee_email'] ?? ''),
                (string)($row['attendee_phone'] ?? ''),
                (string)($row['attendee_type'] ?? 'Guest Attendee'),
                $segment,
                (string)($row['event_names'] ?? ''),
                (string)($row['event_categories'] ?? ''),
                $totalTickets,
                $totalEvents,
                !empty($row['first_purchase_date']) ? date('Y-m-d', strtotime($row['first_purchase_date'])) : '',
                !empty($row['last_purchase_date']) ? date('Y-m-d H:i', strtotime($row['last_purchase_date'])) : ''
            ];

            if ($includeFinance) {
                $excelRow[] = round((float)($row['total_spent'] ?? 0), 2);
            }

            $rows[] = $excelRow;
        }

        $filenamePrefix = $includeFinance ? 'eventlyy_attendee_finance_' : 'eventlyy_marketing_contacts_';
        $filename = $filenamePrefix . trim($eventSlug, '_') . '_' . date('Y-m-d') . '.xlsx';
        ExcelExportService::downloadXlsx($filename, $sheetTitle, $headers, $rows);
    }

    public function exportPdf(Request $request)
    {
        $search = $request->getBody()['q'] ?? '';
        $type = $request->getBody()['type'] ?? '';
        $eventId = $request->getBody()['event_id'] ?? '';
        $includeFinance = $this->wantsFinance($request);

        $db = \Ace\Application::$app->db->pdo;
        $event = null;
        $host = null;

        if (!empty($eventId)) {
            $evtStmt = $db->prepare("SELECT * FROM events WHERE id = :id LIMIT 1");
            $evtStmt->execute(['id' => $eventId]);
            $eventRow = $evtStmt->fetch(\PDO::FETCH_ASSOC);
            if ($eventRow) {
                $event = (object)$eventRow;
                $hostStmt = $db->prepare("SELECT name, email FROM users WHERE id = :id LIMIT 1");
                $hostStmt->execute(['id' => $event->organizer_id]);
                $host = $hostStmt->fetch(\PDO::FETCH_ASSOC) ?: [];
            }
        }

        if ($includeFinance && !empty($eventId)) {
            $stmt = $db->prepare("
                SELECT t.id, t.attendee_name, t.attendee_email, t.attendee_phone,
                       tt.name as ticket_tier, t.price, t.status, t.status_detail, t.checked_in,
                       t.checked_in_at, t.purchase_date
                FROM tickets t
                LEFT JOIN ticket_types tt ON t.ticket_type_id = tt.id
                WHERE t.event_id = :event_id
                ORDER BY t.purchase_date DESC
            ");
            $stmt->execute(['event_id' => $eventId]);
            $attendees = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } else {
            $attendees = $this->attendeeService->getAllAttendeesForExport($search, $type, $eventId);
        }

        return $this->render('reports/attendee-pdf', [
            'event' => $event,
            'attendees' => $attendees,
            'host' => $host,
            'search' => $search,
            'type' => $type,
            'eventId' => $eventId,
            'includeFinance' => $includeFinance
        ]);
    }

    private function wantsFinance(Request $request): bool
    {
        $value = strtolower(trim((string)($request->getBody()['finance'] ?? '')));
        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }
}
