<?php
declare(strict_types=1);

$pageTitle = 'Table Availability & Reservations | Zayvora';
require_once __DIR__ . '/includes/header.php';

/**
 * Normalizes a time input (e.g., "19:30" or "00:00") into seconds from start of day
 * for overlap comparison across a 2-hour dining block (7200 seconds).
 * Midnight (00:00) is treated as 24:00 (86400s) for evening/closing booking slots.
 */
function timeToDaySeconds(string $timeStr): int
{
    $timeStr = trim($timeStr);
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', $timeStr, $m)) {
        return -1;
    }
    $h = (int) $m[1];
    $min = (int) $m[2];
    if ($h === 0 && $min === 0) {
        return 86400; // 12:00 AM Midnight closing slot
    }
    return ($h * 3600) + ($min * 60);
}

/**
 * Formats 24h time (e.g. "19:30:00" or "00:00:00") into 12h AM/PM display.
 */
function formatTime12h(string $timeStr): string
{
    $trimmed = substr(trim($timeStr), 0, 5);
    if ($trimmed === '00:00') {
        return '12:00 AM (Midnight)';
    }
    $dt = DateTime::createFromFormat('H:i', $trimmed);
    return $dt ? $dt->format('g:i A') : $trimmed;
}

$todayDate = date('Y-m-d');
$selectedDate = trim((string) ($_POST['booking_date'] ?? $_GET['booking_date'] ?? $todayDate));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = $todayDate;
}

$selectedTime = trim((string) ($_POST['booking_time'] ?? $_GET['booking_time'] ?? '19:00'));
if (!isWithinOpeningHours($selectedTime)) {
    $selectedTime = '19:00';
}

$selectedGuests = (int) ($_POST['guests_count'] ?? $_GET['guests_count'] ?? 4);
if ($selectedGuests < 1 || $selectedGuests > 20) {
    $selectedGuests = 4;
}

$selectedTableId = (int) ($_POST['table_id'] ?? $_GET['table_id'] ?? 0);

$formValues = [
    'customer_name'    => trim((string) ($_POST['customer_name'] ?? '')),
    'phone'            => trim((string) ($_POST['phone'] ?? '')),
    'email'            => trim((string) ($_POST['email'] ?? '')),
    'special_requests' => trim((string) ($_POST['special_requests'] ?? '')),
];

$reservationSuccess = null;
$reservationErrors = [];
$availabilityNotice = '';

/**
 * Computes availability status for every restaurant table on a given date, time, and guest count.
 * Prevents double bookings by treating any active (non-cancelled) reservation within a +/- 2 hour
 * window (7200 seconds) on the same date as a conflict for that table.
 *
 * @return array<int, array<string, mixed>>
 */
function evaluateTablesAvailability(PDO $pdo, string $dateStr, string $timeStr, int $guestsCount): array
{
    $tablesStmt = $pdo->query(
        'SELECT id, table_number, area_name, seating_capacity, status, description
         FROM restaurant_tables
         ORDER BY seating_capacity ASC, id ASC'
    );
    $tables = $tablesStmt->fetchAll();

    $resStmt = $pdo->prepare(
        "SELECT table_id, booking_time, status
         FROM reservations
         WHERE booking_date = :booking_date
           AND status IN ('Pending', 'Confirmed')"
    );
    $resStmt->execute([':booking_date' => $dateStr]);
    $existingBookings = $resStmt->fetchAll();

    $targetSec = timeToDaySeconds($timeStr);
    $windowSec = 7200; // 2-hour seating block

    $bookedTableIds = [];
    foreach ($existingBookings as $bRow) {
        $bookedSec = timeToDaySeconds((string) $bRow['booking_time']);
        if ($targetSec >= 0 && $bookedSec >= 0 && abs($targetSec - $bookedSec) < $windowSec) {
            $bookedTableIds[(int) $bRow['table_id']] = true;
        }
    }

    $evaluated = [];
    foreach ($tables as $tbl) {
        $tId = (int) $tbl['id'];
        $cap = (int) $tbl['seating_capacity'];
        $dbStatus = (string) $tbl['status'];

        $isAvailable = true;
        $reason = 'Available';

        if ($dbStatus === 'Maintenance') {
            $isAvailable = false;
            $reason = 'Under Maintenance';
        } elseif ($dbStatus === 'Reserved' || isset($bookedTableIds[$tId])) {
            $isAvailable = false;
            $reason = 'Booked for Selected Slot';
        } elseif ($cap < $guestsCount) {
            $isAvailable = false;
            $reason = 'Seats ' . $cap . ' (Need ' . $guestsCount . ')';
        }

        $tbl['is_available_for_slot'] = $isAvailable;
        $tbl['availability_reason'] = $reason;
        $evaluated[] = $tbl;
    }

    return $evaluated;
}

// Handle Confirm Reservation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_reservation') {
    $customerName = $formValues['customer_name'];
    $phone = $formValues['phone'];
    $email = $formValues['email'];
    $specialRequests = $formValues['special_requests'];

    if ($customerName === '' || mb_strlen($customerName) < 2) {
        $reservationErrors[] = 'Please enter your full name.';
    }
    if ($phone === '' || mb_strlen($phone) < 7) {
        $reservationErrors[] = 'Please enter a valid phone number.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $reservationErrors[] = 'Please enter a valid email address.';
    }

    $dateObj = DateTime::createFromFormat('Y-m-d', $selectedDate);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $selectedDate) {
        $reservationErrors[] = 'Please choose a valid booking date.';
    } elseif ($selectedDate < $todayDate) {
        $reservationErrors[] = 'Booking date cannot be in the past. Please select today or a future date.';
    }

    if (!isWithinOpeningHours($selectedTime)) {
        $reservationErrors[] = 'Reservations are accepted only between 10:00 AM and 12:00 AM (Midnight).';
    }

    if ($selectedGuests < 1 || $selectedGuests > 20) {
        $reservationErrors[] = 'Number of guests must be between 1 and 20.';
    }

    if ($selectedTableId <= 0) {
        $reservationErrors[] = 'Please select an available table from the table selector.';
    }

    if (empty($reservationErrors)) {
        $checkedTables = evaluateTablesAvailability($pdo, $selectedDate, $selectedTime, $selectedGuests);
        $chosenTable = null;
        foreach ($checkedTables as $t) {
            if ((int) $t['id'] === $selectedTableId) {
                $chosenTable = $t;
                break;
            }
        }

        if (!$chosenTable) {
            $reservationErrors[] = 'Selected restaurant table does not exist.';
        } elseif (!$chosenTable['is_available_for_slot']) {
            $reservationErrors[] = 'Table ' . $chosenTable['table_number'] . ' is no longer available (' . $chosenTable['availability_reason'] . '). Please choose another available table.';
        } else {
            try {
                $pdo->beginTransaction();

                // Re-check inside transaction to prevent race conditions / double bookings
                $lockStmt = $pdo->prepare(
                    "SELECT id, booking_time
                     FROM reservations
                     WHERE table_id = :table_id
                       AND booking_date = :booking_date
                       AND status IN ('Pending', 'Confirmed')
                     FOR UPDATE"
                );
                $lockStmt->execute([
                    ':table_id'     => $selectedTableId,
                    ':booking_date' => $selectedDate,
                ]);
                $lockedRows = $lockStmt->fetchAll();

                $targetSec = timeToDaySeconds($selectedTime);
                $hasConflict = false;
                foreach ($lockedRows as $lRow) {
                    $bSec = timeToDaySeconds((string) $lRow['booking_time']);
                    if ($targetSec >= 0 && $bSec >= 0 && abs($targetSec - $bSec) < 7200) {
                        $hasConflict = true;
                        break;
                    }
                }

                if ($hasConflict) {
                    $pdo->rollBack();
                    $reservationErrors[] = 'Sorry, Table ' . $chosenTable['table_number'] . ' was just booked for an overlapping time slot.';
                } else {
                    // Upsert customer
                    $cStmt = $pdo->prepare('SELECT id FROM customers WHERE email = :email OR phone = :phone ORDER BY id DESC LIMIT 1');
                    $cStmt->execute([':email' => $email, ':phone' => $phone]);
                    $existingCust = $cStmt->fetch();

                    if ($existingCust) {
                        $customerId = (int) $existingCust['id'];
                        $uStmt = $pdo->prepare('UPDATE customers SET full_name = :full_name, phone = :phone, email = :email WHERE id = :id');
                        $uStmt->execute([
                            ':full_name' => $customerName,
                            ':phone'     => $phone,
                            ':email'     => $email,
                            ':id'        => $customerId,
                        ]);
                    } else {
                        $iStmt = $pdo->prepare('INSERT INTO customers (full_name, email, phone) VALUES (:full_name, :email, :phone)');
                        $iStmt->execute([
                            ':full_name' => $customerName,
                            ':email'     => $email,
                            ':phone'     => $phone,
                        ]);
                        $customerId = (int) $pdo->lastInsertId();
                    }

                    $resCode = generateReferenceCode('RES');
                    $normalizedTime = strlen($selectedTime) === 5 ? ($selectedTime . ':00') : $selectedTime;

                    $insResStmt = $pdo->prepare(
                        'INSERT INTO reservations (
                            reservation_code, customer_id, table_id, booking_date,
                            booking_time, guests_count, special_requests, status
                         ) VALUES (
                            :reservation_code, :customer_id, :table_id, :booking_date,
                            :booking_time, :guests_count, :special_requests, :status
                         )'
                    );
                    $insResStmt->execute([
                        ':reservation_code' => $resCode,
                        ':customer_id'      => $customerId,
                        ':table_id'         => $selectedTableId,
                        ':booking_date'     => $selectedDate,
                        ':booking_time'     => $normalizedTime,
                        ':guests_count'     => $selectedGuests,
                        ':special_requests' => $specialRequests !== '' ? $specialRequests : null,
                        ':status'           => 'Confirmed',
                    ]);

                    $pdo->commit();

                    $reservationSuccess = [
                        'reservation_code' => $resCode,
                        'customer_name'    => $customerName,
                        'phone'            => $phone,
                        'email'            => $email,
                        'table_number'     => $chosenTable['table_number'],
                        'area_name'        => $chosenTable['area_name'],
                        'booking_date'     => $selectedDate,
                        'booking_time'     => formatTime12h($normalizedTime),
                        'guests_count'     => $selectedGuests,
                        'special_requests' => $specialRequests,
                    ];

                    $formValues = [
                        'customer_name'    => '',
                        'phone'            => '',
                        'email'            => '',
                        'special_requests' => '',
                    ];
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Reservation Error: ' . $e->getMessage());
                $reservationErrors[] = 'Could not save reservation due to a database error.';
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'check_availability') {
    if (!isWithinOpeningHours($selectedTime)) {
        $reservationErrors[] = 'Please choose a time between 10:00 AM and 12:00 AM (Midnight).';
    } else {
        $availabilityNotice = 'Showing live table availability for ' . $selectedDate . ' at ' . formatTime12h($selectedTime) . ' for ' . $selectedGuests . ' guest(s).';
    }
}

$tablesEvaluated = evaluateTablesAvailability($pdo, $selectedDate, $selectedTime, $selectedGuests);

// Auto-select first available table if current selection is unavailable
$currentSelectionValid = false;
foreach ($tablesEvaluated as $tItem) {
    if ((int) $tItem['id'] === $selectedTableId && $tItem['is_available_for_slot']) {
        $currentSelectionValid = true;
        break;
    }
}
if (!$currentSelectionValid) {
    $selectedTableId = 0;
    foreach ($tablesEvaluated as $tItem) {
        if ($tItem['is_available_for_slot']) {
            $selectedTableId = (int) $tItem['id'];
            break;
        }
    }
}

// Time slots from 10:00 AM to 12:00 AM (Midnight)
$timeSlots = [
    '10:00' => '10:00 AM',
    '11:00' => '11:00 AM',
    '12:00' => '12:00 PM',
    '13:00' => '1:00 PM',
    '14:00' => '2:00 PM',
    '15:00' => '3:00 PM',
    '16:00' => '4:00 PM',
    '17:00' => '5:00 PM',
    '18:00' => '6:00 PM',
    '19:00' => '7:00 PM',
    '20:00' => '8:00 PM',
    '21:00' => '9:00 PM',
    '22:00' => '10:00 PM',
    '23:00' => '11:00 PM',
    '00:00' => '12:00 AM (Midnight)',
];
?>

<style>
    .reservation-layout {
        display: grid;
        grid-template-columns: 1.1fr 0.9fr;
        gap: 30px;
        align-items: start;
    }

    .tables-choice-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 14px;
        margin-top: 14px;
    }

    .table-slot-card {
        border: 1.5px solid var(--champagne-dark);
        border-radius: var(--radius-md);
        padding: 15px;
        background-color: var(--cream);
        transition: var(--transition);
        cursor: pointer;
        display: block;
    }

    .table-slot-card.is-available:hover {
        border-color: var(--emerald-deep);
        background-color: var(--ivory);
        transform: translateY(-2px);
    }

    .table-slot-card.is-selected {
        border-color: var(--emerald-deep);
        background-color: #E5F1EA;
        box-shadow: 0 0 0 3px rgba(20, 54, 40, 0.14);
    }

    .table-slot-card.is-unavailable {
        opacity: 0.65;
        background-color: #EFE8DC;
        border-style: dashed;
        cursor: not-allowed;
    }

    .slot-badge-avail {
        display: inline-block;
        padding: 3px 10px;
        border-radius: var(--radius-pill);
        font-size: 0.74rem;
        font-weight: 700;
        background-color: var(--emerald-deep);
        color: var(--ivory);
    }

    .slot-badge-unavail {
        display: inline-block;
        padding: 3px 10px;
        border-radius: var(--radius-pill);
        font-size: 0.74rem;
        font-weight: 700;
        background-color: var(--terracotta);
        color: var(--ivory);
    }

    @media (max-width: 980px) {
        .reservation-layout {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .tables-choice-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<section class="page-banner">
    <div class="container">
        <span class="section-eyebrow" style="color: var(--champagne);">Open Daily: 10:00 AM – 12:00 AM (Midnight)</span>
        <h1>Table Availability &amp; Reservations</h1>
        <p>
            Check real-time table availability from MySQL, pick your dining space, and reserve your table with instant confirmation.
        </p>
        <div class="breadcrumb-trail">
            <a href="index.php">Home</a>
            <span>/</span>
            <span>Online Table Reservation</span>
        </div>
    </div>
</section>

<section class="section-padding bg-cream">
    <div class="container">
        <?php if ($reservationSuccess !== null): ?>
            <div class="form-panel" style="margin-bottom: 32px; border-left: 5px solid var(--emerald-deep);">
                <span class="section-eyebrow">Reservation Confirmed</span>
                <h2 style="font-size: 2rem; margin-bottom: 8px;">
                    Your Table is Reserved, <?= e($reservationSuccess['customer_name']) ?>!
                </h2>
                <p style="color: var(--ink-muted); margin-bottom: 14px;">
                    Confirmation Code: <strong style="color: var(--emerald-deep);"><?= e($reservationSuccess['reservation_code']) ?></strong>
                </p>
                <div class="grid-4" style="gap: 14px; background: var(--cream); padding: 16px; border-radius: var(--radius-sm);">
                    <div>
                        <small style="color: var(--ink-muted); display: block;">Table &amp; Zone</small>
                        <strong><?= e($reservationSuccess['table_number']) ?> (<?= e($reservationSuccess['area_name']) ?>)</strong>
                    </div>
                    <div>
                        <small style="color: var(--ink-muted); display: block;">Date &amp; Time</small>
                        <strong><?= e($reservationSuccess['booking_date']) ?> at <?= e($reservationSuccess['booking_time']) ?></strong>
                    </div>
                    <div>
                        <small style="color: var(--ink-muted); display: block;">Guests</small>
                        <strong><?= (int) $reservationSuccess['guests_count'] ?> Guest(s)</strong>
                    </div>
                    <div>
                        <small style="color: var(--ink-muted); display: block;">Contact</small>
                        <strong><?= e($reservationSuccess['phone']) ?></strong>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($availabilityNotice !== ''): ?>
            <div class="alert alert-success"><?= e($availabilityNotice) ?></div>
        <?php endif; ?>

        <?php if (!empty($reservationErrors)): ?>
            <div class="alert alert-error" role="alert">
                <strong>Please review the following:</strong>
                <ul style="margin: 6px 0 0 18px; padding: 0;">
                    <?php foreach ($reservationErrors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="reservation-layout">
            <!-- Left: Slot Check + Table Selection + Guest Form -->
            <div class="form-panel">
                <span class="section-eyebrow">Step 1 &amp; 2 • Slot &amp; Guest Details</span>
                <h2 style="font-size: 1.95rem; margin-bottom: 14px;">Reserve a Dining Table</h2>

                <!-- Check Availability Form -->
                <form method="POST" action="reservation.php" id="availabilityForm" style="background: var(--cream); padding: 18px; border-radius: var(--radius-md); border: 1px solid var(--border-soft); margin-bottom: 24px;">
                    <input type="hidden" name="action" value="check_availability">
                    <div class="form-grid-2" style="grid-template-columns: repeat(3, 1fr); gap: 12px;">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label for="avail_date">Booking Date *</label>
                            <input
                                type="date"
                                id="avail_date"
                                name="booking_date"
                                class="form-control"
                                min="<?= e($todayDate) ?>"
                                value="<?= e($selectedDate) ?>"
                                required
                            >
                        </div>

                        <div class="form-group" style="margin-bottom: 10px;">
                            <label for="avail_time">Booking Time *</label>
                            <select id="avail_time" name="booking_time" class="form-control" required>
                                <?php foreach ($timeSlots as $val => $label): ?>
                                    <option value="<?= e($val) ?>" <?= $selectedTime === $val ? 'selected' : '' ?>>
                                        <?= e($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group" style="margin-bottom: 10px;">
                            <label for="avail_guests">Guests *</label>
                            <input
                                type="number"
                                id="avail_guests"
                                name="guests_count"
                                class="form-control"
                                min="1"
                                max="20"
                                value="<?= (int) $selectedGuests ?>"
                                required
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn btn-olive btn-sm">Check Availability</button>
                </form>

                <!-- Confirm Reservation Form -->
                <form method="POST" action="reservation.php" id="confirmReservationForm" data-validate="true" novalidate>
                    <input type="hidden" name="action" value="confirm_reservation">
                    <input type="hidden" name="booking_date" id="resBookingDate" value="<?= e($selectedDate) ?>">
                    <input type="hidden" name="booking_time" id="resBookingTime" value="<?= e($selectedTime) ?>">
                    <input type="hidden" name="guests_count" id="resGuestsCount" value="<?= (int) $selectedGuests ?>">
                    <input type="hidden" name="table_id" id="resTableIdInput" value="<?= (int) $selectedTableId ?>">

                    <div class="form-group">
                        <label for="res_customer_name">Customer Name *</label>
                        <input
                            type="text"
                            id="res_customer_name"
                            name="customer_name"
                            class="form-control"
                            placeholder="e.g., Usman Tariq"
                            value="<?= e($formValues['customer_name']) ?>"
                            required
                        >
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="res_phone">Phone Number *</label>
                            <input
                                type="tel"
                                id="res_phone"
                                name="phone"
                                class="form-control"
                                placeholder="e.g., +92 301 5550144"
                                value="<?= e($formValues['phone']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="res_email">Email Address *</label>
                            <input
                                type="email"
                                id="res_email"
                                name="email"
                                class="form-control"
                                placeholder="e.g., usman@example.com"
                                value="<?= e($formValues['email']) ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="res_special_requests">Special Requests (Optional)</label>
                        <textarea
                            id="res_special_requests"
                            name="special_requests"
                            class="form-control"
                            style="min-height: 82px;"
                            placeholder="e.g., High chair for toddler, quiet corner, anniversary cake note..."
                        ><?= e($formValues['special_requests']) ?></textarea>
                    </div>

                    <div style="margin-bottom: 16px; padding: 12px 14px; background: var(--cream); border-radius: var(--radius-sm); font-size: 0.88rem; color: var(--emerald-deep);">
                        <strong>Selected Slot:</strong> <span id="summarySlotText"><?= e($selectedDate) ?> at <?= e(formatTime12h($selectedTime)) ?> for <?= (int) $selectedGuests ?> guest(s)</span>
                    </div>

                    <button type="submit" id="confirmResBtn" class="btn btn-primary" style="width: 100%;" <?= $selectedTableId <= 0 ? 'disabled' : '' ?>>
                        Confirm Reservation
                    </button>
                </form>
            </div>

            <!-- Right: Live Table Availability Matrix -->
            <div class="form-panel">
                <span class="section-eyebrow">Live Database Status</span>
                <h3 style="font-size: 1.8rem; margin-bottom: 6px;">Available &amp; Unavailable Tables</h3>
                <p style="color: var(--ink-muted); font-size: 0.9rem; margin-bottom: 12px;">
                    Click an <strong>Available</strong> table card to select it for your booking. Overlapping time slots and smaller tables are marked unavailable automatically.
                </p>

                <div class="tables-choice-grid" id="tablesMatrixGrid">
                    <?php foreach ($tablesEvaluated as $tbl): ?>
                        <?php
                        $tId = (int) $tbl['id'];
                        $isAvail = (bool) $tbl['is_available_for_slot'];
                        $isSelected = ($tId === $selectedTableId && $isAvail);
                        $cardClasses = 'table-slot-card ' . ($isAvail ? 'is-available' : 'is-unavailable') . ($isSelected ? ' is-selected' : '');
                        ?>
                        <label
                            class="<?= e($cardClasses) ?>"
                            data-table-id="<?= $tId ?>"
                            data-available="<?= $isAvail ? '1' : '0' ?>"
                        >
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 6px;">
                                <strong style="font-size: 1.05rem; color: var(--emerald-deep);">
                                    <input
                                        type="radio"
                                        name="picked_table_radio"
                                        value="<?= $tId ?>"
                                        <?= $isSelected ? 'checked' : '' ?>
                                        <?= $isAvail ? '' : 'disabled' ?>
                                        style="margin-right: 6px;"
                                    >
                                    <?= e($tbl['table_number']) ?>
                                </strong>
                                <span class="<?= $isAvail ? 'slot-badge-avail' : 'slot-badge-unavail' ?>">
                                    <?= e($isAvail ? 'Available' : 'Unavailable') ?>
                                </span>
                            </div>
                            <div style="font-size: 0.86rem; font-weight: 600; color: var(--olive-dark); margin-bottom: 4px;">
                                <?= e($tbl['area_name']) ?> &bull; Up to <?= (int) $tbl['seating_capacity'] ?> Guests
                            </div>
                            <div style="font-size: 0.78rem; color: var(--ink-muted);">
                                <?= e($isAvail ? ($tbl['description'] ?: 'Ready for reservation') : $tbl['availability_reason']) ?>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    document.addEventListener('DOMContentLoaded', function () {
        const grid = document.getElementById('tablesMatrixGrid');
        const tableIdInput = document.getElementById('resTableIdInput');
        const confirmBtn = document.getElementById('confirmResBtn');

        const availDate = document.getElementById('avail_date');
        const availTime = document.getElementById('avail_time');
        const availGuests = document.getElementById('avail_guests');

        const resDate = document.getElementById('resBookingDate');
        const resTime = document.getElementById('resBookingTime');
        const resGuests = document.getElementById('resGuestsCount');
        const summarySlotText = document.getElementById('summarySlotText');

        function syncHiddenSlotInputs() {
            if (resDate && availDate) resDate.value = availDate.value;
            if (resTime && availTime) resTime.value = availTime.value;
            if (resGuests && availGuests) resGuests.value = availGuests.value;

            if (summarySlotText && availDate && availTime && availGuests) {
                const timeLabel = availTime.options[availTime.selectedIndex]?.text || availTime.value;
                summarySlotText.textContent = `${availDate.value} at ${timeLabel} for ${availGuests.value} guest(s)`;
            }
        }

        [availDate, availTime, availGuests].forEach((el) => {
            if (el) {
                el.addEventListener('change', syncHiddenSlotInputs);
            }
        });

        if (grid && tableIdInput) {
            grid.addEventListener('click', function (event) {
                const card = event.target.closest('.table-slot-card');
                if (!card) return;
                const isAvail = card.getAttribute('data-available') === '1';
                if (!isAvail) return;

                const chosenId = Number(card.getAttribute('data-table-id'));
                tableIdInput.value = String(chosenId);

                grid.querySelectorAll('.table-slot-card').forEach((c) => {
                    c.classList.remove('is-selected');
                    const radio = c.querySelector('input[type="radio"]');
                    if (radio) radio.checked = false;
                });

                card.classList.add('is-selected');
                const selectedRadio = card.querySelector('input[type="radio"]');
                if (selectedRadio) selectedRadio.checked = true;
                if (confirmBtn) confirmBtn.disabled = false;
            });
        }
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>