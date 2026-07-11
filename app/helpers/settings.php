<?php
// app/helpers/settings.php — Platform settings helpers.
// PHASE B: moved out of config.php verbatim. Same names, params, return
// values, and side effects as before the split.

function get_setting($key, $default = null) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM admin_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $result = $stmt->fetch();

        return $result ? $result['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

function update_setting($key, $value) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO admin_settings (setting_key, setting_value, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()
        ");
        $stmt->execute([$key, $value, $value]);
        return true;
    } catch (Exception $e) {
        app_log("Failed to update setting: " . $e->getMessage(), 'ERROR');
        return false;
    }
}
