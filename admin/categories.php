<?php
$pageTitle = 'Manage Categories';
require_once 'includes/auth.php';

$allCats = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

require_once 'includes/header.php';
?>
<div class="dashboard-header"><h1>Categories</h1><p>Manage book categories</p></div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:25px;">
    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Add New Category</h3>
        <form onsubmit="event.preventDefault(); addCategory(this)">
            <div class="form-group"><label>Name</label><input type="text" name="name" required></div>
            <div class="form-group"><label>Slug</label><input type="text" name="slug" placeholder="Auto-generated" style="color:var(--text-light);"></div>
            <div class="form-group"><label>Description</label><textarea name="description" rows="2"></textarea></div>
            <button type="submit" class="btn btn-primary">Add Category</button>
        </form>
    </div>
    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Existing Categories</h3>
        <?php if ($allCats): ?>
        <div style="display:flex;flex-direction:column;gap:8px;">
            <?php foreach ($allCats as $cat): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:var(--bg);border-radius:8px;">
                <div>
                    <strong style="font-size:.85rem;"><?= htmlspecialchars($cat['name']) ?></strong>
                    <span style="font-size:.75rem;color:var(--text-light);margin-left:8px;">/<?= htmlspecialchars($cat['slug']) ?></span>
                    <span class="status-badge <?= $cat['is_active'] ? 'active' : 'inactive' ?>" style="margin-left:8px;"><?= $cat['is_active'] ? 'Active' : 'Inactive' ?></span>
                </div>
                <div style="display:flex;gap:6px;">
                    <button onclick="toggleCategory(<?= $cat['id'] ?>, <?= $cat['is_active'] ?>)" class="btn btn-sm <?= $cat['is_active'] ? 'btn-danger' : 'btn-primary' ?>"><?= $cat['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                    <button onclick="deleteCategory(<?= $cat['id'] ?>)" class="btn btn-sm btn-danger">Delete</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p style="color:var(--text-light);">No categories yet.</p>
        <?php endif; ?>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
