<?php
$pageTitle = 'Edit Book';
require_once 'includes/auth.php';

$editId = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$editId]);
$editBook = $stmt->fetch();

require_once 'includes/header.php';
if (!$editBook):
?>
<div class="empty-state"><h3>Book not found</h3><a href="/egpbooks/admin/books.php" class="btn btn-primary">Back</a></div>
<?php else:
$allCategories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();
$bookCats = $db->prepare("SELECT category_id FROM book_categories WHERE book_id = ?");
$bookCats->execute([$editId]);
$bookCatIds = array_column($bookCats->fetchAll(), 'category_id');
?>
<div class="dashboard-header">
    <a href="/egpbooks/admin/books.php" style="font-size:.85rem;color:var(--gold);text-decoration:none;font-weight:600;">← Back to Books</a>
    <h1 style="margin-top:8px;">Edit Book: <?= htmlspecialchars($editBook['title']) ?></h1>
</div>
<div class="form-card" style="max-width:800px;">
    <form onsubmit="event.preventDefault(); adminEditBook(this, <?= $editId ?>)">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
            <div class="form-group"><label>Title</label><input type="text" name="title" value="<?= htmlspecialchars($editBook['title']) ?>" required></div>
            <div class="form-group"><label>Author</label><input type="text" name="author" value="<?= htmlspecialchars($editBook['author']) ?>" required></div>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="4"><?= htmlspecialchars($editBook['description'] ?? '') ?></textarea></div>
        <div class="form-group">
            <label>Categories</label>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;">
                <?php foreach ($allCategories as $cat): ?>
                <label style="display:flex;align-items:center;gap:6px;padding:6px 10px;background:var(--bg);border-radius:6px;border:1px solid var(--border);cursor:pointer;font-size:.8rem;">
                    <input type="checkbox" name="categories[]" value="<?= $cat['id'] ?>" <?= in_array($cat['id'], $bookCatIds) ? 'checked' : '' ?> style="accent-color:var(--gold);"> <?= htmlspecialchars($cat['name']) ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
            <div class="form-group"><label>Price (₦)</label><input type="number" name="price" step="0.01" value="<?= $editBook['price'] ?>" required></div>
            <div class="form-group"><label>Discount Price</label><input type="number" name="discount_price" step="0.01" value="<?= $editBook['discount_price'] ?? '' ?>"></div>
            <div class="form-group"><label>Language</label><input type="text" name="language" value="<?= htmlspecialchars($editBook['language'] ?? 'English') ?>"></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
            <div class="form-group"><label>Featured</label><select name="is_featured"><option value="0" <?= !$editBook['is_featured'] ? 'selected' : '' ?>>No</option><option value="1" <?= $editBook['is_featured'] ? 'selected' : '' ?>>Yes</option></select></div>
            <div class="form-group"><label>Stock</label><input type="number" name="stock" min="0" value="<?= $editBook['stock'] ?? 0 ?>"></div>
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>
<?php endif; ?>
<?php require_once 'includes/footer.php'; ?>
