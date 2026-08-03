<?php
// Hide the module tiles whose companion services are not part of the
// Docker deployment: DataPost (satellite mail infrastructure on real
// RACHEL hardware) and Moodle (not included). Run once by first-run.sh;
// tiles can be re-enabled any time from the admin panel.
//
// The homepage lists modules from the filesystem and overlays
// hidden/position from the modules table, whose rows are normally
// created by the admin panel — so insert the row if it doesn't exist.
$db = new SQLite3("/var/www/html/admin/admin.sqlite");
foreach (["en-datapost", "en-moodle"] as $moddir) {
    $stmt = $db->prepare("SELECT module_id FROM modules WHERE moddir = :m");
    $stmt->bindValue(":m", $moddir);
    $exists = $stmt->execute()->fetchArray();
    $stmt = $db->prepare(
        $exists ? "UPDATE modules SET hidden = 1 WHERE moddir = :m"
                : "INSERT INTO modules (moddir, position, hidden) VALUES (:m, 9999, 1)"
    );
    $stmt->bindValue(":m", $moddir);
    $stmt->execute();
    echo "hidden: $moddir\n";
}
