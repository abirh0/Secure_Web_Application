<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>FIFA Esports 2025 - Access Logs (List)</title>
  <link rel="stylesheet" href="/kit214-a1-abirh0/styles/styles.css">
</head>
<body>
  <div style="max-width: 1000px; margin: 40px auto; padding: 20px;">
    <h2 style="color:#00ff88; text-align:center;">⚽ Access Logs (List View)</h2>

    <!-- Filter form -->
    <form method="GET" class="filter-form">
      <input type="text" name="ip" placeholder="Filter by IP" value="<?= htmlspecialchars($filter_ip) ?>">
      <select name="view">
        <option value="table">Table</option>
        <option value="list" selected>List</option>
        <option value="json">JSON</option>
        <option value="xml">XML</option>
      </select>
      <input type="submit" value="Apply">
    </form>

    <!-- Styled List -->
    <ul class="styled-list">
      <?php foreach ($logs as $log): ?>
        <li>
          <span class="timestamp">[<?= htmlspecialchars($log['timestamp']) ?>]</span>
          <span class="ip"><?= htmlspecialchars($log['ip_address']) ?></span> →
          <span class="url"><?= htmlspecialchars($log['url']) ?></span>
          (<span class="user"><?= htmlspecialchars($log['username'] ?? 'GUEST') ?></span>,
          <?= $log['allowed'] ? '<span class="allowed">✅ Allowed</span>' : '<span class="denied">❌ Denied</span>' ?>)
        </li>
      <?php endforeach; ?>
    </ul>

    <p style="margin-top:20px; text-align:center;">
      <a href="/kit214-a1-abirh0/home.php" class="popup-btn">⬅ Back to Home</a>
    </p>
  </div>
</body>
</html>
