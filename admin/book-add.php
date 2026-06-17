<?php
$pageTitle = 'Add Book';
require_once 'includes/auth.php';

$allCategories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();
$publishers = $db->query("SELECT id, name FROM publishers ORDER BY name")->fetchAll();

require_once 'includes/header.php';
?>
<div class="dashboard-header">
    <a href="/egpbooks/admin/books.php" style="font-size:.85rem;color:var(--gold);text-decoration:none;font-weight:600;">← Back to Books</a>
    <h1 style="margin-top:8px;">Add New Book</h1>
</div>
<div class="form-card" style="max-width:800px;">
    <form onsubmit="event.preventDefault(); adminAddBook(this)">
        <div class="form-group"><label>Publisher</label>
            <select name="publisher_id" required>
                <option value="">Select Publisher</option>
                <?php foreach ($publishers as $p): ?>
                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
            <div class="form-group"><label>Title</label><input type="text" name="title" required></div>
            <div class="form-group"><label>Author</label><input type="text" name="author" required></div>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="4"></textarea></div>
        <div class="form-group">
            <label>Categories</label>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;">
                <?php foreach ($allCategories as $cat): ?>
                <label style="display:flex;align-items:center;gap:6px;padding:6px 10px;background:var(--bg);border-radius:6px;border:1px solid var(--border);cursor:pointer;font-size:.8rem;">
                    <input type="checkbox" name="categories[]" value="<?= $cat['id'] ?>" style="accent-color:var(--gold);"> <?= htmlspecialchars($cat['name']) ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
            <div class="form-group"><label>Price (₦)</label><input type="number" name="price" step="0.01" required></div>
            <div class="form-group"><label>Discount Price</label><input type="number" name="discount_price" step="0.01"></div>
            <div class="form-group"><label>Language</label><input type="text" name="language" value="English"></div>
        </div>
        <div class="form-group"><label>Cover Image URL</label><input type="text" name="cover_image" placeholder="/uploads/books/cover.jpg"></div>
        <div class="form-group"><label>File URL</label><input type="text" name="file_url" placeholder="/uploads/books/file.pdf"></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
            <div class="form-group"><label>File Format</label><select name="file_format"><option value="pdf">PDF</option><option value="epub">EPUB</option><option value="mobi">MOBI</option><option value="mp3">MP3</option><option value="mp4">MP4</option></select></div>
            <div class="form-group"><label>Stock</label><input type="number" name="stock" min="0" value="0"></div>
        </div>
        <button type="submit" class="btn btn-primary">Add Book</button>
    </form>
</div>
<?php require_once 'includes/footer.php'; ?>
