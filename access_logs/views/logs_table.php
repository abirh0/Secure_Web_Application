<!DOCTYPE html>
<html>
<head>
  <title>Access Logs - Table</title>
  <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
<div class="form-container">
  <h2>Access Logs (Table View)</h2>
  <form method="GET">
    <input type="text" name="ip" placeholder="Filter by IP" value="<?= htmlspecialchars($filter_ip) ?>">
    <select name="view">
      <option value="table" selected>Table</option>
      <option value="list">List</option>
      <option value="json">JSON</option>
      <option value="xml">XML</option>
    </select>
    <input type="submit" value="Apply">
  </form>

  <table border="1" style="margin-top:20px;width:100%;">
    <tr><th>Timestamp</th><th>IP</th><th>URL</th><th>User</th><th>Allowed</th></tr>
    <?php foreach ($logs as $log): ?>
      <tr>
        <td><?= $log['timestamp'] ?></td>
        <td><?= $log['ip_address'] ?></td>
        <td><?= $log['url'] ?></td>
        <td><?= $log['username'] ?? 'NULL' ?></td>
        <td><?= $log['allowed'] ? '✅' : '❌' ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
</body>
</html>
