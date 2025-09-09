<?php
require_once '../config/db.php';

$defaultTypeId = 3; // For example: Hotel = 3 (change as needed)

$stmt = $pdo->query("SELECT id, name FROM drop_locations WHERE type_id IS NULL OR type_id NOT IN (SELECT id FROM types)");
$missingTypes = $stmt->fetchAll();

if (!$missingTypes) {
  echo "🎉 All drop-off locations have valid types.";
  exit;
}

foreach ($missingTypes as $item) {
  $pdo->prepare("UPDATE drop_locations SET type_id = ? WHERE id = ?")->execute([$defaultTypeId, $item['id']]);
  echo "✅ Fixed: {$item['name']} (ID: {$item['id']})<br>";
}

echo "<br>🔁 All missing types updated to Type ID: $defaultTypeId";
?>
