<?php
ob_start();
require_once '../../config/db.php';
if (!checkSession() || $_SESSION['user_type'] !== 'admin') {
    ob_end_clean();
    redirectToAdminLogin();
}

$pdo->exec("CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$seedStmt = $pdo->query("SELECT DISTINCT TRIM(category) AS category_name FROM products WHERE category IS NOT NULL AND TRIM(category) <> ''");
$seedCategories = $seedStmt ? $seedStmt->fetchAll(PDO::FETCH_ASSOC) : [];
if (!empty($seedCategories)) {
    $seedInsert = $pdo->prepare('INSERT IGNORE INTO categories (name, is_active) VALUES (?, 1)');
    foreach ($seedCategories as $row) {
        $seedInsert->execute([(string)$row['category_name']]);
    }
}

$notice = '';
$noticeType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create') {
            $name = trim((string)($_POST['name'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            if ($name === '') {
                throw new RuntimeException('Category name is required');
            }

            $stmt = $pdo->prepare('INSERT INTO categories (name, description, is_active) VALUES (?, ?, 1)');
            $stmt->execute([$name, $description !== '' ? $description : null]);
            $notice = 'Category added successfully.';
        }

        if ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));

            if ($id <= 0 || $name === '') {
                throw new RuntimeException('Invalid category update payload');
            }

            $oldStmt = $pdo->prepare('SELECT name FROM categories WHERE id = ? LIMIT 1');
            $oldStmt->execute([$id]);
            $old = $oldStmt->fetch(PDO::FETCH_ASSOC);
            if (!$old) {
                throw new RuntimeException('Category not found');
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
            $stmt->execute([$name, $description !== '' ? $description : null, $id]);

            if ((string)$old['name'] !== $name) {
                $mapStmt = $pdo->prepare('UPDATE products SET category = ? WHERE category = ?');
                $mapStmt->execute([$name, (string)$old['name']]);
            }

            $pdo->commit();
            $notice = 'Category updated successfully.';
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid category id');
            }

            $nameStmt = $pdo->prepare('SELECT name FROM categories WHERE id = ? LIMIT 1');
            $nameStmt->execute([$id]);
            $row = $nameStmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new RuntimeException('Category not found');
            }

            $countStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category = ? AND is_active = 1');
            $countStmt->execute([(string)$row['name']]);
            $linkedProducts = (int)$countStmt->fetchColumn();
            if ($linkedProducts > 0) {
                throw new RuntimeException('Cannot delete category with linked products. Reassign products first.');
            }

            $stmt = $pdo->prepare('UPDATE categories SET is_active = 0 WHERE id = ?');
            $stmt->execute([$id]);
            $notice = 'Category archived successfully.';
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $notice = $e->getMessage();
        $noticeType = 'error';
    }
}

$categories = [];
$stmt = $pdo->query("SELECT c.id, c.name, c.description, c.created_at, COUNT(p.id) AS product_count
                     FROM categories c
                     LEFT JOIN products p ON p.category = c.name AND p.is_active = 1
                     WHERE c.is_active = 1
                     GROUP BY c.id, c.name, c.description, c.created_at
                     ORDER BY c.name ASC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Manson Chua Motor Parts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../css/main.css" rel="stylesheet">
</head>
<body class="bg-gray-50 dark:bg-gray-900">
<nav class="fixed top-0 left-0 right-0 z-50 bg-white dark:bg-gray-800 shadow-lg border-b-4 border-red-600 h-16 flex items-center">
    <div class="max-w-full px-4 w-full">
        <div class="flex justify-between items-center h-16">
            <button id="sidebarToggle" class="md:hidden p-2 text-gray-700 dark:text-white"><i class="fas fa-bars text-2xl"></i></button>
            <div class="flex items-center gap-2">
                <div class="bg-red-600 text-white p-2 rounded-lg font-bold"><i class="fas fa-tag"></i></div>
                <h1 class="text-xl font-bold text-black dark:text-white hidden sm:block">Categories</h1>
            </div>
        </div>
    </div>
</nav>

<?php require_once __DIR__ . '/../../includes/admin-sidebar.php'; ?>

<main class="admin-main-content px-8">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold text-black dark:text-white">Categories Management</h1>
            <p class="text-gray-600 dark:text-gray-400">Add, edit, and delete product categories</p>
        </div>
    </div>

    <?php if ($notice !== ''): ?>
        <div class="mb-4 px-4 py-3 rounded-lg <?php echo $noticeType === 'error' ? 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-200' : 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-200'; ?>">
            <?php echo htmlspecialchars($notice); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-5 mb-6">
        <h2 class="text-lg font-bold text-black dark:text-white mb-3" id="formTitle">Add Category</h2>
        <form method="POST" id="categoryForm" class="grid md:grid-cols-3 gap-3">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="categoryId" value="">
            <input type="text" name="name" id="categoryName" placeholder="Category name" required class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500">
            <input type="text" name="description" id="categoryDescription" placeholder="Description (optional)" class="w-full px-3 py-2 border-2 border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:border-red-500">
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg font-bold hover:bg-red-700">Save</button>
                <button type="button" id="cancelEditBtn" class="px-4 py-2 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 rounded-lg font-bold hidden">Cancel</button>
            </div>
        </form>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-100 dark:bg-gray-700">
                <tr>
                    <th class="px-4 py-3 text-left text-gray-700 dark:text-gray-300 font-bold">Name</th>
                    <th class="px-4 py-3 text-left text-gray-700 dark:text-gray-300 font-bold">Description</th>
                    <th class="px-4 py-3 text-left text-gray-700 dark:text-gray-300 font-bold">Products</th>
                    <th class="px-4 py-3 text-left text-gray-700 dark:text-gray-300 font-bold">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">No categories found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categories as $cat): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-4 py-3 font-semibold text-black dark:text-white"><?php echo htmlspecialchars($cat['name']); ?></td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300"><?php echo htmlspecialchars((string)($cat['description'] ?? '')); ?></td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300"><?php echo (int)$cat['product_count']; ?></td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <button
                                        type="button"
                                        class="edit-category-btn px-3 py-1 bg-blue-600 text-white text-xs rounded hover:bg-blue-700"
                                        data-id="<?php echo (int)$cat['id']; ?>"
                                        data-name="<?php echo htmlspecialchars((string)$cat['name']); ?>"
                                        data-description="<?php echo htmlspecialchars((string)($cat['description'] ?? '')); ?>"
                                    >Edit</button>
                                    <form method="POST" onsubmit="return confirm('Delete this category?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$cat['id']; ?>">
                                        <button type="submit" class="px-3 py-1 bg-red-600 text-white text-xs rounded hover:bg-red-700">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="../../js/main.js"></script>
<script>
function startEdit(id, name, description) {
    document.getElementById('formTitle').textContent = 'Edit Category';
    document.getElementById('formAction').value = 'update';
    document.getElementById('categoryId').value = String(id);
    document.getElementById('categoryName').value = name || '';
    document.getElementById('categoryDescription').value = description || '';
    document.getElementById('cancelEditBtn').classList.remove('hidden');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function resetForm() {
    document.getElementById('formTitle').textContent = 'Add Category';
    document.getElementById('formAction').value = 'create';
    document.getElementById('categoryId').value = '';
    document.getElementById('categoryName').value = '';
    document.getElementById('categoryDescription').value = '';
    document.getElementById('cancelEditBtn').classList.add('hidden');
}

document.getElementById('cancelEditBtn').addEventListener('click', resetForm);

document.querySelectorAll('.edit-category-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        const id = Number(btn.dataset.id || 0);
        const name = btn.dataset.name || '';
        const description = btn.dataset.description || '';
        startEdit(id, name, description);
    });
});
</script>
</body>
</html>
