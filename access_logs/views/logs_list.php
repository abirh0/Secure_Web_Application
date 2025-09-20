<!DOCTYPE html>
<html>
<head>
  <title>Access Logs - List</title>
  <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
<div class="form-container">
  <h2>Access Logs (List View)</h2>
  <form method="GET">
    <input type="text" name="ip" placeholder="Filter by IP" value="<?= htmlspecialchars($filter_ip) ?>">
    <select name="view">
      <option value="table">Table</option>
      <option value="list" selected>List</option>
      <option value="json">JSON</option>
      <option value="xml">XML</option>
    </select>
    <input type="submit" value="Apply">
  </form>

  <ul>
    <?php foreach ($logs as $log): ?>
      <li>[<?= $log['timestamp'] ?>] <?= $log['ip_address'] ?> → <?= $log['url'] ?> 
          (<?= $log['username'] ?? 'NULL' ?>, <?= $log['allowed'] ? 'Allowed' : 'Denied' ?>)</li>
    <?php endforeach; ?>
  </ul>
</div>
</body>
</html>
