<?php if (isset($success)): ?>
    <div class="flash flash-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card card-wide">
    <h3>Profil bearbeiten</h3>
    <p>Hier können Sie Ihren Namen ändern und ein Profilbild hochladen.</p>

    <div class="profile-container">
        <form action="/profile" method="POST" id="profileForm" enctype="multipart/form-data">
            <input type="hidden" name="cropped_image" id="cropped_image">
            
            <div class="grid-dashboard">
                <div class="profile-card-section">
                    <div class="profile-form-group">
                        <label class="profile-label">Vorname</label>
                        <input type="text" name="first_name" id="first_name" value="<?= htmlspecialchars($user['first_name'] ?? ''); ?>" class="profile-input">
                    </div>
                    
                    <div class="profile-form-group">
                        <label class="profile-label">Nachname</label>
                        <input type="text" name="last_name" id="last_name" value="<?= htmlspecialchars($user['last_name'] ?? ''); ?>" class="profile-input">
                    </div>

                    <div class="profile-form-group">
                        <label class="profile-label">Bundesland (für Feiertage)</label>
                        <select name="county" class="profile-input">
                            <option value="">-- Bitte wählen --</option>
                            <?php 
                            $counties = [
                                'BW' => 'Baden-Württemberg', 'BY' => 'Bayern', 'BE' => 'Berlin', 'BB' => 'Brandenburg',
                                'HB' => 'Bremen', 'HH' => 'Hamburg', 'HE' => 'Hessen', 'MV' => 'Mecklenburg-Vorpommern',
                                'NI' => 'Niedersachsen', 'NW' => 'Nordrhein-Westfalen', 'RP' => 'Rheinland-Pfalz',
                                'SL' => 'Saarland', 'SN' => 'Sachsen', 'ST' => 'Sachsen-Anhalt', 'SH' => 'Schleswig-Holstein',
                                'TH' => 'Thüringen'
                            ];
                            $currentCounty = $currentState['county'] ?? '';
                            foreach ($counties as $code => $name): ?>
                                <option value="<?= $code ?>" <?= $currentCounty === $code ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($currentCounty): ?>
                            <p class="profile-valid-since">Gültig seit: <?= date('d.m.Y', strtotime($currentState['valid_from'])) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="profile-form-group">
                        <label class="profile-label">Aktueller Avatar</label>
                        <div class="avatar-edit-container">
                            <div class="avatar-container-large">
                                <?php if (!empty($user['avatar_path'])): ?>
                                    <img src="/media/<?= htmlspecialchars($user['avatar_path']); ?>" alt="Avatar">
                                <?php else: ?>
                                    <div class="avatar-placeholder">?</div>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($user['avatar_path'])): ?>
                                <div class="profile-form-group">
                                    <label class="remove-avatar-label">
                                        <input type="checkbox" name="remove_avatar" value="1" class="remove-avatar-checkbox"> Avatar entfernen
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="profile-card-section">
                    <div id="cropperContainer" class="cropper-wrapper">
                        <div class="cropper-box">
                            <img id="imageToCrop" class="cropper-img">
                        </div>
                        <p class="auth-notice">Ziehen Sie das Bild zum Verschieben und nutzen Sie das Mausrad zum Zoomen.</p>
                    </div>
                    <label class="profile-label">Neues Profilbild hochladen</label>
                    <input type="file" id="avatarInput" accept="image/*" class="avatar-upload-input">
                    

                </div>
            </div>

            <div class="profile-submit-mt2">
                <button type="submit" class="btn profile-btn-save">Profil speichern</button>
            </div>
        </form>
    </div>
</div>

<script src="/js/profile.js"></script>
