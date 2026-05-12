<?php
require_once 'includes/db.php';
$user      = requireLogin();
$pageTitle = 'New Ticket';
$activePage= 'new-ticket';

$errors = [];
$vals   = [];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $title       = trim($_POST['title']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $category    = $_POST['category']         ?? '';
    $priority    = $_POST['priority']         ?? 'medium';
    $vals        = compact('title','description','category','priority');

    if (!$title)       $errors[] = 'Title is required.';
    if (!$description) $errors[] = 'Description is required.';
    if (!$category)    $errors[] = 'Please select a category.';
    $allowed_p = ['low','medium','high','critical'];
    if (!in_array($priority, $allowed_p)) $priority = 'medium';

    // Handle file attachment name
    $attachment = null;
    if (!empty($_FILES['attachment']['name'])) {
        $attachment = basename($_FILES['attachment']['name']);
        // In a real deployment, you'd move the file here
    }

    if (!$errors) {
        $db = getDB();

        // Auto-assign to a technician
        $techRow = $db->query("SELECT id FROM users WHERE role='technician' ORDER BY RANDOM() LIMIT 1")->fetch();
        $assignTo = $techRow ? $techRow['id'] : null;

        $ins = $db->prepare("INSERT INTO tickets (title,description,category,priority,status,user_id,assigned_to,attachment)
                             VALUES (?,?,?,?,'open',?,?,?)");
        $ins->execute([$title,$description,$category,$priority,$user['id'],$assignTo,$attachment]);
        $newId = $db->lastInsertId();

        // Notifications
        addNotif($user['id'], "Your ticket '$title' has been submitted.", 'ticket', $newId);
        if ($assignTo) addNotif($assignTo, "New ticket assigned to you: $title", 'ticket', $newId);

        $_SESSION['flash_success'] = "Ticket #$newId submitted successfully!";
        header("Location: ticket.php?id=$newId"); exit;
    }
}

require_once 'includes/header.php';
?>

<div class="form-page-wrap">
  <div class="form-page-header">
    <h2>Submit a Support Request</h2>
    <p>Describe your issue clearly so our team can help you faster.</p>
  </div>

  <?php if ($errors): ?>
    <div class="alert alert-error">
      <?php foreach ($errors as $e): ?><div>• <?= h($e) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" class="big-form">

    <div class="form-grid-2">
      <div class="field">
        <label>Issue Title *</label>
        <input type="text" name="title" placeholder="Brief summary of the problem" required
               value="<?= h($vals['title'] ?? '') ?>">
      </div>
      <div class="field">
        <label>Category *</label>
        <select name="category" required>
          <option value="">Select a category…</option>
          <?php foreach (['Hardware','Software','Network','Account','Email','Printer','Other'] as $cat): ?>
          <option value="<?= $cat ?>" <?= ($vals['category']??'')===$cat?'selected':'' ?>><?= $cat ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="field">
      <label>Priority</label>
      <div class="priority-picker" id="priority-picker">
        <?php foreach (['low','medium','high','critical'] as $p):
          $sel = ($vals['priority'] ?? 'medium') === $p;
        ?>
        <label class="priority-opt <?= $sel?'selected':'' ?> pri-opt-<?= $p ?>">
          <input type="radio" name="priority" value="<?= $p ?>" <?= $sel?'checked':'' ?> hidden>
          <?= ucfirst($p) ?>
        </label>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="field">
      <label>Detailed Description *</label>
      <textarea name="description" rows="6" required
        placeholder="Describe the problem in detail. When did it start? What error messages do you see? What have you already tried?"><?= h($vals['description'] ?? '') ?></textarea>
    </div>

    <div class="field">
      <label>Attachment <small>(optional — screenshot, document)</small></label>
      <div class="file-zone" onclick="document.getElementById('file-inp').click()">
        <input type="file" name="attachment" id="file-inp" hidden
               accept="image/*,.pdf,.doc,.docx" onchange="updateFileLabel(this)">
        <span class="file-zone-icon">📎</span>
        <span id="file-zone-lbl">Click to attach a file</span>
      </div>
    </div>

    <div class="form-actions">
      <a href="dashboard.php" class="btn-secondary">Cancel</a>
      <button type="submit" class="btn-primary">Submit Ticket →</button>
    </div>

  </form>
</div>

<script>
function updateFileLabel(inp) {
  document.getElementById('file-zone-lbl').textContent = inp.files[0] ? '📎 ' + inp.files[0].name : 'Click to attach a file';
}
// Priority picker styling
document.querySelectorAll('.priority-opt input').forEach(radio => {
  radio.addEventListener('change', () => {
    document.querySelectorAll('.priority-opt').forEach(l => l.classList.remove('selected'));
    radio.closest('.priority-opt').classList.add('selected');
  });
});
</script>

<?php require_once 'includes/footer.php'; ?>
