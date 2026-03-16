<h1>Benutzerverwaltung</h1>

<div class="card card-admin">
    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Benutzername</th>
                    <th>E-Mail</th>
                    <th>Status</th>
                    <th>Rolle</th>
                    <th class="admin-actions-cell">Aktionen</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['email'] ?? '-') ?></td>
                        <td>
                            <?php if (!$user['is_approved']): ?>
                                <span class="badge badge-danger">Wartet auf Freigabe</span>
                            <?php elseif (!$user['is_active']): ?>
                                <span class="badge badge-danger">Inaktiv</span>
                            <?php else: ?>
                                <span class="badge badge-success">Aktiv</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                                $role = \App\Enums\UserRole::tryFrom($user['role'] ?? '');
                                echo htmlspecialchars($role ? $role->label() : ($user['role'] ?? '-'));
                            ?>
                        </td>
                        <td class="admin-actions-cell">
                            <div class="admin-actions-container">
                                <?php if (!$user['is_approved']): ?>
                                    <form action="/admin/users/<?= $user['id'] ?>/approve" method="post">
                                        <button type="submit" class="btn-small">Freigeben</button>
                                    </form>
                                <?php endif; ?>
                                
                                <form action="/admin/users/<?= $user['id'] ?>/toggle-active" method="post">
                                    <button type="submit" class="btn-small btn-warn">
                                        <?= $user['is_active'] ? 'Sperren' : 'Aktivieren' ?>
                                    </button>
                                </form>
                                <?php if ($user['role'] !== 'superadmin'): ?>
                                    <form action="/admin/users/<?= $user['id'] ?>/delete" method="post" class="confirm-delete" data-confirm-message="Benutzer wirklich löschen?">
                                        <button type="submit" class="btn-small btn-danger">Löschen</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
