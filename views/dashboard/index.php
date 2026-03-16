<?php
/** @var array $availableYears */
/** @var int $currentYear */
/** @var array $workTimes */
?>
<div class="page-header">
    <h1>Meine Arbeitszeiten</h1>
    <form id="filterForm" method="GET" action="/dashboard" class="filter-form">
        <div class="filter-group">
            <label for="filter_year" class="filter-label">Jahr:</label>
            <select name="year" id="filter_year" class="filter-select">
                <?php
                $thisYear = (int)date('Y');
                $years = $availableYears;
                if (!in_array($thisYear, $years)) $years[] = $thisYear;
                sort($years);
                $years = array_reverse($years);

                foreach ($years as $y):
                    $label = (string)$y;
                    if ($y === $thisYear) $label .= ' (aktuelles Jahr)';
                    ?>
                    <option value="<?= $y ?>" <?= $y === $currentYear ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<div class="admin-table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Ort</th>
                <th>Datum</th>
                <th>Beginn</th>
                <th>Ende</th>
                <th>Pausen</th>
                <th>Brutto</th>
                <th>Netto</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($workTimes)): ?>
                <tr>
                    <td colspan="7" class="table-text-center">Bisher keine Arbeitszeiten erfasst.</td>
                </tr>
<?php else: ?>
                <?php foreach ($workTimes as $wt): ?>
                    <?php
                    $start = new DateTime($wt['start_time']);
                    $end = $wt['end_time'] ? new DateTime($wt['end_time']) : null;
                    
                    $bruttoSeconds = 0;
                    if ($end) {
                        $bruttoSeconds = $end->getTimestamp() - $start->getTimestamp();
                    }
                    
                    $pauseSeconds = (int)($wt['pause_duration_seconds'] ?? 0);
                    $nettoSeconds = max(0, $bruttoSeconds - $pauseSeconds);
                    
                    $formatDuration = function($seconds) {
                        if ($seconds <= 0) return '00:00:00';
                        $h = floor($seconds / 3600);
                        $m = floor(($seconds % 3600) / 60);
                        $s = $seconds % 60;
                        return sprintf('%02d:%02d:%02d', $h, $m, $s);
                    };
                    ?>
                    <tr>
                        <td>
                            <?php if ($wt['location_icon']): ?>
                                <span class="material-icons" title="<?= htmlspecialchars($wt['location_name']) ?>"><?= htmlspecialchars($wt['location_icon']) ?></span>
                            <?php else: ?>
                                <span class="material-icons" title="Unbekannter Ort">place</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $start->format('d.m.Y') ?></td>
                        <td><?= $start->format('H:i') ?></td>
                        <td><?= $end ? $end->format('H:i') : '-' ?></td>
                        <td><?= $wt['pause_count'] ?></td>
                        <td><?= $end ? $formatDuration($bruttoSeconds) : '-' ?></td>
                        <td><?= $end ? $formatDuration($nettoSeconds) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
