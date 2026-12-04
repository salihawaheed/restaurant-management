<?php
declare(strict_types=1);

$pageTitle = 'Manage Menu & Categories | Admin Panel';
require_once __DIR__ . '/../includes/header.php';

$menuNotice = '';
$menuError = '';
$editDish = null;

/**
 * Handles optional image file upload into assets/images/ and returns relative path,
 * or falls back to provided URL/existing path.
 */
function resolveDishImagePath(string $fallbackPath, ?string &$uploadError): string
{
    $uploadError = null;
    if (empty($_FILES['dish_image_file']['name'])) {
        return $fallbackPath;
    }

    if ((int) $_FILES['dish_image_file']['error'] !== UPLOAD_ERR_OK) {
        $uploadError = 'Image upload failed with error code ' . (int) $_FILES['dish_image_file']['error'];
        return $fallbackPath;
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $tmpName = (string) $_FILES['dish_image_file']['tmp_name'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $tmpName) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    if (!isset($allowedMime[$mime])) {
        $uploadError = 'Only JPG, PNG, and WEBP images are allowed.';
        return $fallbackPath;
    }

    $uploadDir = __DIR__ . '/../assets/images/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $filename = 'dish_' . time() . '_' . random_int(1000, 9999) . '.' . $allowedMime[$mime];
    $destFull = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($tmpName, $destFull)) {
        $uploadError = 'Could not move uploaded image file to assets/images/uploads.';
        return $fallbackPath;
    }

    return 'assets/images/uploads/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['menu_action'] ?? '');

    // Add New Dish
    if ($action === 'add_dish') {
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $pricePkr = (float) ($_POST['price_pkr'] ?? 0);
        $imageUrlInput = trim((string) ($_POST['image_url'] ?? ''));
        $isPopular = isset($_POST['is_popular']) ? 1 : 0;
        $isSpecial = isset($_POST['is_special_offer']) ? 1 : 0;
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        $defaultImg = 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=900&q=80';
        $uploadErr = null;
        $resolvedImage = resolveDishImagePath($imageUrlInput !== '' ? $imageUrlInput : $defaultImg, $uploadErr);

        if ($categoryId <= 0 || $name === '' || $description === '' || $pricePkr <= 0) {
            $menuError = 'Please select a category, enter dish name, description, and a valid PKR price greater than 0.';
        } elseif ($uploadErr !== null) {
            $menuError = $uploadErr;
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO menu_items (category_id, name, description, price_pkr, image_url, is_popular, is_special_offer, is_available)
                     VALUES (:category_id, :name, :description, :price_pkr, :image_url, :is_popular, :is_special_offer, :is_available)'
                );
                $stmt->execute([
                    ':category_id'      => $categoryId,
                    ':name'             => $name,
                    ':description'      => $description,
                    ':price_pkr'        => round($pricePkr, 2),
                    ':image_url'        => $resolvedImage,
                    ':is_popular'       => $isPopular,
                    ':is_special_offer' => $isSpecial,
                    ':is_available'     => $isAvailable,
                ]);
                $menuNotice = 'New dish "' . $name . '" added to the menu.';
            } catch (PDOException $e) {
                error_log('Add Dish Error: ' . $e->getMessage());
                $menuError = 'Could not add dish to database.';
            }
        }
    }

    // Update Existing Dish
    elseif ($action === 'update_dish') {
        $dishId = (int) ($_POST['dish_id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $pricePkr = (float) ($_POST['price_pkr'] ?? 0);
        $existingImage = trim((string) ($_POST['existing_image'] ?? ''));
        $isPopular = isset($_POST['is_popular']) ? 1 : 0;
        $isSpecial = isset($_POST['is_special_offer']) ? 1 : 0;
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        $uploadErr = null;
        $resolvedImage = resolveDishImagePath($existingImage, $uploadErr);

        if ($dishId <= 0 || $categoryId <= 0 || $name === '' || $pricePkr <= 0) {
            $menuError = 'Invalid dish details or price.';
        } elseif ($uploadErr !== null) {
            $menuError = $uploadErr;
        } else {
            try {
                $stmt = $pdo->prepare(
                    'UPDATE menu_items
                     SET category_id = :category_id,
                         name = :name,
                         description = :description,
                         price_pkr = :price_pkr,
                         image_url = :image_url,
                         is_popular = :is_popular,
                         is_special_offer = :is_special_offer,
                         is_available = :is_available
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':category_id'      => $categoryId,
                    ':name'             => $name,
                    ':description'      => $description,
                    ':price_pkr'        => round($pricePkr, 2),
                    ':image_url'        => $resolvedImage,
                    ':is_popular'       => $isPopular,
                    ':is_special_offer' => $isSpecial,
                    ':is_available'     => $isAvailable,
                    ':id'               => $dishId,
                ]);
                $menuNotice = 'Dish "' . $name . '" updated successfully.';
            } catch (PDOException $e) {
                error_log('Update Dish Error: ' . $e->getMessage());
                $menuError = 'Failed to update dish.';
            }
        }
    }

    // Delete Dish
    elseif ($action === 'delete_dish') {
        $dishId = (int) ($_POST['dish_id'] ?? 0);
        if ($dishId > 0) {
            try {
                $stmt = $pdo->prepare('DELETE FROM menu_items WHERE id = :id');
                $stmt->execute([':id' => $dishId]);
                $menuNotice = 'Dish removed from menu.';
            } catch (PDOException $e) {
                error_log('Delete Dish Error: ' . $e->getMessage());
                $menuError = 'Cannot delete dish because it is referenced by existing order history.';
            }
        }
    }

    // Add Category
    elseif ($action === 'add_category') {
        $catName = trim((string) ($_POST['category_name'] ?? ''));
        $catDesc = trim((string) ($_POST['category_description'] ?? ''));
        if ($catName === '') {
            $menuError = 'Please enter a category name.';
        } else {
            $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $catName), '-'));
            if ($slug === '') {
                $slug = 'category-' . time();
            }
            try {
                $orderNum = (int) $pdo->query('SELECT COALESCE(MAX(display_order), 0) + 1 FROM categories')->fetchColumn();
                $stmt = $pdo->prepare(
                    'INSERT INTO categories (name, slug, description, display_order)
                     VALUES (:name, :slug, :description, :display_order)'
                );
                $stmt->execute([
                    ':name'         => $catName,
                    ':slug'         => $slug,
                    ':description'  => $catDesc !== '' ? $catDesc : 'Curated dishes prepared fresh to order.',
                    ':display_order'=> $orderNum,
                ]);
                $menuNotice = 'Category "' . $catName . '" added.';
            } catch (PDOException $e) {
                error_log('Add Category Error: ' . $e->getMessage());
                $menuError = 'Could not add category (slug or name may already exist).';
            }
        }
    }
}

if (isset($_GET['edit_id'])) {
    $editId = (int) $_GET['edit_id'];
    if ($editId > 0) {
        $eStmt = $pdo->prepare('SELECT * FROM menu_items WHERE id = :id');
        $eStmt->execute([':id' => $editId]);
        $editDish = $eStmt->fetch() ?: null;
    }
}

$categories = getAllCategories($pdo);
$menuItems = getAllMenuItems($pdo);
?>

<div class="admin-shell">
    <?php require_once __DIR__ . '/_admin_nav.php'; ?>

    <main class="admin-main">
        <div class="admin-top-bar">
            <div>
                <span class="section-eyebrow" style="margin-bottom: 2px;">Catalog &amp; Pricing</span>
                <h1 style="font-size: 2.2rem; margin: 0;">Manage Menu &amp; Categories (<?= count($menuItems) ?> Items)</h1>
            </div>
            <a href="../menu.php" class="btn btn-outline-emerald btn-sm">Preview Public Menu</a>
        </div>

        <?php if ($menuNotice !== ''): ?>
            <div class="alert alert-success"><?= e($menuNotice) ?></div>
        <?php endif; ?>
        <?php if ($menuError !== ''): ?>
            <div class="alert alert-error"><?= e($menuError) ?></div>
        <?php endif; ?>

        <div class="grid-2" style="margin-bottom: 32px; align-items: start;">
            <!-- Add or Edit Dish Form -->
            <div class="form-panel">
                <span class="section-eyebrow"><?= $editDish ? 'Edit Mode' : 'New Dish Entry' ?></span>
                <h2 style="font-size: 1.7rem; margin-bottom: 14px;">
                    <?= $editDish ? 'Edit Dish: ' . e($editDish['name']) : 'Add New Dish' ?>
                </h2>

                <form method="POST" action="manage-menu.php" enctype="multipart/form-data">
                    <input type="hidden" name="menu_action" value="<?= $editDish ? 'update_dish' : 'add_dish' ?>">
                    <?php if ($editDish): ?>
                        <input type="hidden" name="dish_id" value="<?= (int) $editDish['id'] ?>">
                        <input type="hidden" name="existing_image" value="<?= e($editDish['image_url']) ?>">
                    <?php endif; ?>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="dish_category">Category *</label>
                            <select id="dish_category" name="category_id" class="form-control" required>
                                <?php foreach ($categories as $cat): ?>
                                    <?php $sel = $editDish ? ((int) $editDish['category_id'] === (int) $cat['id']) : false; ?>
                                    <option value="<?= (int) $cat['id'] ?>" <?= $sel ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="dish_price">Price (PKR) *</label>
                            <input
                                type="number"
                                step="0.01"
                                min="1"
                                id="dish_price"
                                name="price_pkr"
                                class="form-control"
                                value="<?= e($editDish ? (string) $editDish['price_pkr'] : '') ?>"
                                placeholder="e.g., 1250.00"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="dish_name">Dish Name *</label>
                        <input
                            type="text"
                            id="dish_name"
                            name="name"
                            class="form-control"
                            value="<?= e($editDish['name'] ?? '') ?>"
                            placeholder="e.g., Royal Saffron Dum Biryani"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="dish_description">Description *</label>
                        <textarea
                            id="dish_description"
                            name="description"
                            class="form-control"
                            style="min-height: 76px;"
                            required
                        ><?= e($editDish['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="dish_image_url">Image URL</label>
                            <input
                                type="text"
                                id="dish_image_url"
                                name="image_url"
                                class="form-control"
                                value="<?= e($editDish['image_url'] ?? '') ?>"
                                placeholder="https://..."
                            >
                        </div>

                        <div class="form-group">
                            <label for="dish_image_file">Upload Food Image (JPG/PNG/WEBP)</label>
                            <input type="file" id="dish_image_file" name="dish_image_file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        </div>
                    </div>

                    <div style="display: flex; gap: 18px; flex-wrap: wrap; margin-bottom: 18px; font-size: 0.9rem;">
                        <label><input type="checkbox" name="is_popular" value="1" <?= !empty($editDish['is_popular']) ? 'checked' : '' ?>> Popular Dish</label>
                        <label><input type="checkbox" name="is_special_offer" value="1" <?= !empty($editDish['is_special_offer']) ? 'checked' : '' ?>> Special Offer</label>
                        <label><input type="checkbox" name="is_available" value="1" <?= (!isset($editDish['is_available']) || (int) $editDish['is_available'] === 1) ? 'checked' : '' ?>> Available</label>
                    </div>

                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <button type="submit" class="btn btn-primary">
                            <?= $editDish ? 'Save Dish Changes' : '+ Add Dish to Menu' ?>
                        </button>
                        <?php if ($editDish): ?>
                            <a href="manage-menu.php" class="btn btn-outline-emerald">Cancel Edit</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Manage Categories Form -->
            <div class="form-panel">
                <span class="section-eyebrow">Menu Structure</span>
                <h2 style="font-size: 1.7rem; margin-bottom: 14px;">Manage Categories (<?= count($categories) ?>)</h2>

                <form method="POST" action="manage-menu.php" style="margin-bottom: 20px; padding-bottom: 18px; border-bottom: 1px solid var(--border-soft);">
                    <input type="hidden" name="menu_action" value="add_category">
                    <div class="form-group">
                        <label for="category_name">New Category Name *</label>
                        <input type="text" id="category_name" name="category_name" class="form-control" placeholder="e.g., Mocktails & Smoothies" required>
                    </div>
                    <div class="form-group">
                        <label for="category_description">Category Description</label>
                        <input type="text" id="category_description" name="category_description" class="form-control" placeholder="Short description of this food category">
                    </div>
                    <button type="submit" class="btn btn-olive btn-sm">+ Add Category</button>
                </form>

                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    <?php foreach ($categories as $c): ?>
                        <span class="category-count-tag"><?= e($c['name']) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Menu Items Table -->
        <div class="form-panel">
            <h2 style="font-size: 1.7rem; margin-bottom: 14px;">All Menu Items</h2>
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Dish</th>
                            <th>Category</th>
                            <th>Price (PKR)</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($menuItems as $m): ?>
                            <tr>
                                <td>#<?= (int) $m['id'] ?></td>
                                <td><strong><?= e($m['name']) ?></strong></td>
                                <td><?= e($m['category_name']) ?></td>
                                <td><strong><?= formatPKR($m['price_pkr']) ?></strong></td>
                                <td>
                                    <?php if ((int) $m['is_available'] === 1): ?>
                                        <span class="status-pill status-confirmed">Available</span>
                                    <?php else: ?>
                                        <span class="status-pill status-cancelled">Unavailable</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 8px; align-items: center;">
                                        <a href="manage-menu.php?edit_id=<?= (int) $m['id'] ?>" class="btn btn-outline-emerald btn-sm">Edit</a>
                                        <form method="POST" action="manage-menu.php" onsubmit="return confirm('Delete this dish permanently?');">
                                            <input type="hidden" name="menu_action" value="delete_dish">
                                            <input type="hidden" name="dish_id" value="<?= (int) $m['id'] ?>">
                                            <button type="submit" class="btn btn-sm" style="background: var(--terracotta-soft); color: var(--terracotta-hover); border: 1px solid #DDA594;">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>