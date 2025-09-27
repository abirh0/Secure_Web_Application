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
  <title>FIFA Esports 2025 - Access Logs</title>
  <link rel="stylesheet" href="/kit214-a1-abirh0/styles/styles.css">
</head>
<body>
  <div style="max-width: 1000px; margin: 40px auto; padding: 20px;">
    <h2 style="color:#00ff88; text-align:center;">Access Logs</h2>

    <!-- Filter form -->
    <form method="GET" class="filter-form">
      <input type="text" name="ip" placeholder="Filter by IP" value="<?= htmlspecialchars($filter_ip) ?>">
      <select name="view">
        <option value="table" <?= $view=='table'?'selected':'' ?>>Table</option>
        <option value="list" <?= $view=='list'?'selected':'' ?>>List</option>
        <option value="json" <?= $view=='json'?'selected':'' ?>>JSON</option>
        <option value="xml" <?= $view=='xml'?'selected':'' ?>>XML</option>
      </select>
      <input type="submit" value="Apply">
    </form>

    <!-- Styled Table -->
    <table class="styled-table">
      <thead>
        <tr>
          <th>Timestamp</th>
          <th>IP</th>
          <th>URL</th>
          <th>User</th>
          <th>Allowed</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($logs as $log): ?>

        <tr>
          <td><?= htmlspecialchars($log['timestamp']) ?></td>
          <td><?= htmlspecialchars($log['ip_address']) ?></td>
          <td><?= htmlspecialchars($log['url']) ?></td>
          <td><?= htmlspecialchars($log['username'] ?? 'GUEST') ?></td>
          <td><?= $log['allowed'] ? '✅' : '❌' ?></td>
          
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <p style="margin-top:20px; text-align:center;">
      <a href="/kit214-a1-abirh0/home.php" class="popup-btn">⬅ Back to Home</a>
    </p>
  </div>
</body>
</html>
