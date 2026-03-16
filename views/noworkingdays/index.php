<?php
/** @var array $availableYears */
/** @var int $currentYear */
/** @var bool $showHolidays */
/** @var array $days */
/** @var array $publicHolidays */
?>
<div class="page-header">
    <h1>Meine arbeitsfreien Tage</h1>
    <div class="page-header-actions">
        <button id="openModalBtn" class="btn btn-primary">Neuen Zeitraum erfassen</button>
    </div>
    <form id="filterForm" method="GET" action="/noworkingdays" class="filter-form">
        <div class="filter-group">
            <label for="filter_year" class="filter-label">Jahr:</label>
            <select name="year" id="filter_year" class="filter-select">
                <?php
                $thisYear = (int)date('Y');
                $nextYear = $thisYear + 1;
                $years = $availableYears;
                if (!in_array($thisYear, $years)) $years[] = $thisYear;
                if (!in_array($nextYear, $years)) $years[] = $nextYear;
                sort($years);
                $years = array_reverse($years);

                foreach ($years as $y):
                    $label = (string)$y;
                    if ($y === $thisYear) $label .= ' (aktuelles Jahr)';
                    if ($y === $nextYear) $label .= ' (kommendes Jahr)';
                    ?>
                    <option value="<?= $y ?>" <?= $y === $currentYear ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label class="checkbox-label">
                <input type="checkbox" id="show_holidays_toggle" name="show_holidays" value="1" <?= $showHolidays ? 'checked' : '' ?>>
                Feiertage anzeigen
            </label>
            <input type="hidden" name="filter_submitted" value="1">
        </div>
    </form>
</div>



<?php if (isset($_SESSION['error'])): ?>
    <div class="flash flash-error">
        <?= htmlspecialchars($_SESSION['error']) ?>
        <?php unset($_SESSION['error']); ?>
    </div>
<?php endif; ?>

<div id="noWorkingDayModal" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h2 id="modalTitle" class="modal-title-mt0">Neuen Zeitraum erfassen</h2>
        <div id="modalError" class="flash flash-error modal-error-flash"></div>
        <form action="/noworkingdays" method="POST" id="noWorkingDayForm">
            <input type="hidden" id="day_id" name="id">
            <div class="form-group-mb1">
                <label for="start_date" class="form-label-block">Startdatum *</label>
                <input type="date" id="start_date" name="start_date" required class="form-input-full">
            </div>
            <div class="form-group-mb1">
                <label for="end_date" class="form-label-block">Enddatum (optional)</label>
                <input type="date" id="end_date" name="end_date" class="form-input-full">
            </div>
            <div class="form-group-mb1">
                <label for="type" class="form-label-block">Typ</label>
                <select id="type" name="type" required class="form-input-full">
                    <option value="vacation">Urlaub</option>
                    <option value="illness">Krankheit</option>
                    <option value="overtimeReduction">Überstundenabbau</option>
                </select>
            </div>
            <div class="form-actions-mt15">
                <button type="submit" class="btn btn-primary btn-full">Speichern</button>
            </div>
        </form>
    </div>
</div>

<div id="deleteConfirmModal" class="modal">
    <div class="modal-content modal-delete-confirm">
        <h2 class="modal-title-mt0">Wirklich löschen?</h2>
        <p>Möchten Sie diesen Eintrag wirklich unwiderruflich löschen?</p>
        <div class="modal-actions-mt2">
            <button id="cancelDeleteBtn" class="btn btn-cancel">Abbrechen</button>
            <form id="deleteConfirmForm" method="POST" class="mb-0">
                <button type="submit" class="btn btn-danger btn-delete">Löschen</button>
            </form>
        </div>
    </div>
</div>


<script src="/js/noworkingdays.js"></script>

<div class="admin-table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Typ</th>
                <th>Von</th>
                <th>Bis</th>
                <th>Aktionen</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($days) && empty($publicHolidays)): ?>
                <tr>
                    <td colspan="4" class="table-text-center">Bisher keine arbeitsfreien Tage erfasst.</td>
                </tr>
            <?php else: ?>
                <?php 
                $types = [
                    'vacation' => 'Urlaub',
                    'illness' => 'Krankheit',
                    'overtimeReduction' => 'Überstundenabbau',
                    'publicHoliday' => 'Gesetzlicher Feiertag'
                ];

                // Combine personal days and public holidays
                $allDays = [];
                foreach ($days as $day) {
                    $allDays[] = [
                        'type' => $day['type'],
                        'start_date' => $day['start_date'],
                        'end_date' => $day['end_date'],
                        'id' => $day['id'],
                        'is_public' => false
                    ];
                }
                foreach ($publicHolidays as $ph) {
                    $allDays[] = [
                        'type' => 'publicHoliday',
                        'start_date' => $ph['date'],
                        'end_date' => null,
                        'name' => $ph['name'],
                        'is_public' => true
                    ];
                }

                // Sort combined list by date descending
                usort($allDays, function($a, $b) {
                    return strcmp($b['start_date'], $a['start_date']);
                });
                ?>
                <?php foreach ($allDays as $day): ?>
                    <tr class="<?= $day['is_public'] ? 'tr-public-holiday' : '' ?>">
                        <td>
                            <?= htmlspecialchars($types[$day['type']] ?? $day['type']) ?>
                            <?= $day['is_public'] ? ' (' . htmlspecialchars($day['name']) . ')' : '' ?>
                        </td>
                        <td><?= htmlspecialchars(date('d.m.Y', strtotime($day['start_date']))) ?></td>
                        <td><?= $day['end_date'] ? htmlspecialchars(date('d.m.Y', strtotime($day['end_date']))) : '' ?></td>
                        <td>
                            <?php if (!$day['is_public']): ?>
                                <button class="btn btn-small edit-btn"
                                        data-id="<?= $day['id'] ?>" 
                                        data-start="<?= $day['start_date'] ?>" 
                                        data-end="<?= $day['end_date'] ?? '' ?>" 
                                        data-type="<?= $day['type'] ?>"
                                        >
                                    Bearbeiten
                                </button>
                                <button type="button" class="btn btn-small btn-danger delete-btn"
                                        data-id="<?= $day['id'] ?>"
                                        >
                                    Löschen
                                </button>
                            <?php else: ?>
                                <span class="text-italic-small">Gesetzt</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
