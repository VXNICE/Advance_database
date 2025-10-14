<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? null;
$errors = [];
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'assets/images/';
            $tmpName = $_FILES['image']['tmp_name'];
            $originalName = basename($_FILES['image']['name']);
            $targetFile = $uploadDir . $originalName;

            if (move_uploaded_file($tmpName, $targetFile)) {
                $image_path = $targetFile;
            } else {
                $errors[] = 'Failed to upload image.';
            }
        } else {
            $errors[] = 'Image is required.';
        }

        if (!$name || !$description) {
            $errors[] = 'All fields are required.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT id FROM cities WHERE name = ?');
            $stmt->execute([$name]);
            if ($stmt->fetch()) {
                $errors[] = 'City name already exists.';
            } else {
                $location_link = trim($_POST['location_link'] ?? '');
                $stmt = $pdo->prepare('INSERT INTO cities (name, description, image_path, filename, location_link) VALUES (?, ?, ?, ?, ?)');
                if ($stmt->execute([$name, $description, $image_path, strtolower($name) . '.php', $location_link])) {
                    $success = 'City added successfully.';
                } else {
                    $errors[] = 'Failed to add city.';
                }
            }
        }
    } elseif ($action === 'edit' && $id) {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');


        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'assets/images/';
            $tmpName = $_FILES['image']['tmp_name'];
            $originalName = basename($_FILES['image']['name']);
            $targetFile = $uploadDir . $originalName;

            if (move_uploaded_file($tmpName, $targetFile)) {
                $image_path = $targetFile;
            } else {
                $errors[] = 'Failed to upload image.';
            }
        } else {
            $stmt = $pdo->prepare('SELECT image_path FROM cities WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            $image_path = $row['image_path'] ?? '';
        }

        if (!$name || !$description) {
            $errors[] = 'All fields are required.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT id FROM cities WHERE name = ? AND id != ?');
            $stmt->execute([$name, $id]);
            if ($stmt->fetch()) {
                $errors[] = 'City name already exists.';
            } else {
                $location_link = trim($_POST['location_link'] ?? '');
                $stmt = $pdo->prepare('UPDATE cities SET name = ?, description = ?, image_path = ?, filename = ?, location_link = ? WHERE id = ?');
                if ($stmt->execute([$name, $description, $image_path, strtolower($name) . '.php', $location_link, $id])) {
                    $_SESSION['success'] = 'City updated successfully.';
                    header('Location: admin.php');
                    exit;
                } else {
                    $errors[] = 'Failed to update city.';
                }
            }
        }
    }
}

if ($action === 'delete' && $id) {
    $stmt = $pdo->prepare('DELETE FROM cities WHERE id = ?');
    if ($stmt->execute([$id])) {
        $success = 'City deleted successfully.';
    } else {
        $errors[] = 'Failed to delete city.';
    }
}

$stmt = $pdo->query('SELECT COUNT(*) as total_cities FROM cities');
$total_cities = $stmt->fetch()['total_cities'];

$stmt = $pdo->query('SELECT COUNT(*) as total_users FROM users');
$total_users = $stmt->fetch()['total_users'];

$stmt = $pdo->query('SELECT COUNT(*) as active_users FROM users WHERE role IS NULL OR role != "admin"');
$active_users = $stmt->fetch()['active_users'];

$stmt = $pdo->query('SELECT * FROM cities ORDER BY name');
$cities = $stmt->fetchAll();

$edit_city = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM cities WHERE id = ?');
    $stmt->execute([$id]);
    $edit_city = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const table = document.getElementById('citiesTable');
            const headers = table.querySelectorAll('th[data-sort]');
            const searchInput = document.getElementById('searchInput');
            let sortDirection = {};

            headers.forEach(header => {
                header.addEventListener('click', function() {
                    const sortBy = this.getAttribute('data-sort');
                    const tbody = table.querySelector('tbody');
                    const rows = Array.from(tbody.querySelectorAll('tr'));

                    sortDirection[sortBy] = sortDirection[sortBy] === 'asc' ? 'desc' : 'asc';

                    rows.sort((a, b) => {
                        const aVal = a.querySelector(`td[data-${sortBy}]`).getAttribute(`data-${sortBy}`);
                        const bVal = b.querySelector(`td[data-${sortBy}]`).getAttribute(`data-${sortBy}`);

                        if (sortDirection[sortBy] === 'asc') {
                            return aVal.localeCompare(bVal);
                        } else {
                            return bVal.localeCompare(aVal);
                        }
                    });

                    rows.forEach(row => tbody.appendChild(row));
                });
            });

            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const tbody = table.querySelector('tbody');
                const rows = tbody.querySelectorAll('tr');

                rows.forEach(row => {
                    const name = row.querySelector('td[data-name]').getAttribute('data-name');
                    const description = row.querySelector('td[data-description]').getAttribute('data-description');

                    if (name.includes(searchTerm) || description.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        });
    </script>

</head>
<body class="min-h-screen flex">
    <div class="w-64 bg-gradient-to-b from-purple-800 to-blue-900 text-white shadow-lg">
        <div class="p-6">
            <div class="flex justify-between items-center mb-8">
                <h2 class="text-2xl font-bold">Admin Panel</h2>
            </div>
            <nav class="space-y-4">
                <a href="admin.php" class="block py-2 px-4 rounded-lg bg-purple-700 hover:bg-purple-600 transition-colors">Dashboard</a>
                <a href="admin_register.php" class="block py-2 px-4 rounded-lg bg-purple-700 hover:bg-purple-600 transition-colors">Register Admin</a>
                <a href="index.php" class="block py-2 px-4 rounded-lg bg-purple-700 hover:bg-purple-600 transition-colors">View Site</a>
            </nav>
        </div>
        <div class="absolute bottom-0 w-64 p-6">
            <form method="post" action="logout.php">
                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white py-2 px-4 rounded-lg transition-colors">Logout</button>
            </form>
        </div>
    </div>
    <div class="flex-1 bg-white p-10 rounded-xl shadow-2xl mt-5 mx-5">
        <h1 class="text-center text-4xl font-light text-gray-800 mb-10">Admin Dashboard</h1>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white p-6 rounded-lg shadow-lg">
                <h3 class="text-lg font-semibold mb-2">Total Cities</h3>
                <p class="text-3xl font-bold"><?=$total_cities?></p>
            </div>
            <div class="bg-gradient-to-r from-green-500 to-green-600 text-white p-6 rounded-lg shadow-lg">
                <h3 class="text-lg font-semibold mb-2">Total Users</h3>
                <p class="text-3xl font-bold"><?=$total_users?></p>
            </div>
            <div class="bg-gradient-to-r from-purple-500 to-purple-600 text-white p-6 rounded-lg shadow-lg">
                <h3 class="text-lg font-semibold mb-2">Active Users</h3>
                <p class="text-3xl font-bold"><?=$active_users?></p>
            </div>
        </div>
        <form method="post" enctype="multipart/form-data" action="admin.php?action=<?= $action === 'edit' ? 'edit&id=' . htmlspecialchars($id) : 'add' ?>" class="mb-8 bg-gray-100 p-8 rounded-lg shadow-md">
            <h2 class="text-gray-700 mb-5 text-xl"><?= $action === 'edit' ? 'Edit City' : 'Add New City' ?></h2>
            <?php if ($errors): ?>
                <div class="text-red-600 mb-5 bg-red-100 border border-red-300 p-3 rounded">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?=htmlspecialchars($error)?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="text-green-800 mb-5 bg-green-100 border border-green-300 p-3 rounded"><?=htmlspecialchars($success)?></div>
            <?php endif; ?>
            <label for="name" class="block mt-4 mb-2 text-gray-700 font-medium">City Name:</label>
            <input type="text" id="name" name="name" required value="<?= htmlspecialchars($edit_city['name'] ?? '') ?>" class="w-full p-3 border-2 border-gray-300 rounded-lg text-lg focus:outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-200">
            <label for="description" class="block mt-4 mb-2 text-gray-700 font-medium">Description:</label>
            <textarea id="description" name="description" rows="4" required class="w-full p-3 border-2 border-gray-300 rounded-lg text-lg focus:outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-200 resize-vertical min-h-24"><?= htmlspecialchars($edit_city['description'] ?? '') ?></textarea>
            <label for="image" class="block mt-4 mb-2 text-gray-700 font-medium">Image:</label>
            <input type="file" id="image" name="image" <?= $action === 'add' ? 'required' : '' ?> class="w-full p-3 border-2 border-gray-300 rounded-lg text-lg focus:outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-200">
            <label for="location_link" class="block mt-4 mb-2 text-gray-700 font-medium">Location Link (optional, e.g., Google Maps URL):</label>
            <input type="url" id="location_link" name="location_link" value="<?= htmlspecialchars($edit_city['location_link'] ?? '') ?>" placeholder="https://maps.google.com/..." class="w-full p-3 border-2 border-gray-300 rounded-lg text-lg focus:outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-200">
            <?php if ($action === 'edit' && !empty($edit_city['image_path'])): ?>
                <p class="mt-4">Current Image: <img src="<?= htmlspecialchars($edit_city['image_path']) ?>" alt="Current Image" class="max-w-40 rounded-lg"></p>
            <?php endif; ?>
            <input type="submit" value="<?= $action === 'edit' ? 'Update City' : 'Add City' ?>" class="mt-4 bg-gradient-to-r from-purple-500 to-blue-500 text-white border-none py-2 px-5 rounded-full cursor-pointer font-medium transition-all duration-300 shadow-lg hover:shadow-xl hover:-translate-y-1">
            <?php if ($action === 'edit'): ?>
                <a href="admin.php" class="ml-3 text-purple-500 no-underline font-medium hover:underline">Cancel</a>
            <?php endif; ?>
        </form>

        <div class="mb-6">
            <input type="text" id="searchInput" placeholder="Search cities by name or description..." class="w-full p-3 border-2 border-gray-300 rounded-lg text-lg focus:outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-200">
        </div>

        <table id="citiesTable" class="w-full border-collapse mb-8 rounded-lg overflow-hidden shadow-lg">
            <thead>
                <tr>
                    <th class="p-4 text-left bg-gradient-to-r from-purple-500 to-blue-500 text-white font-semibold uppercase tracking-wide cursor-pointer hover:bg-purple-600" data-sort="name">City</th>
                    <th class="p-4 text-left bg-gradient-to-r from-purple-500 to-blue-500 text-white font-semibold uppercase tracking-wide cursor-pointer hover:bg-purple-600" data-sort="description">Description</th>
                    <th class="p-4 text-left bg-gradient-to-r from-purple-500 to-blue-500 text-white font-semibold uppercase tracking-wide">Image</th>
                    <th class="p-4 text-left bg-gradient-to-r from-purple-500 to-blue-500 text-white font-semibold uppercase tracking-wide">View Location</th>
                    <th class="p-4 text-left bg-gradient-to-r from-purple-500 to-blue-500 text-white font-semibold uppercase tracking-wide">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cities as $city): ?>
                <tr class="even:bg-gray-50 hover:bg-gray-100 transition-colors duration-300">
                    <td class="p-4 border-b border-gray-200" data-name="<?=htmlspecialchars(strtolower($city['name']))?>"><?=htmlspecialchars($city['name'])?></td>
                    <td class="p-4 border-b border-gray-200" data-description="<?=htmlspecialchars(strtolower($city['description']))?>"><?=htmlspecialchars($city['description'])?></td>
                    <td class="p-4 border-b border-gray-200"><img src="<?=htmlspecialchars($city['image_path'])?>" alt="<?=htmlspecialchars($city['name'])?>" class="max-w-24 rounded-lg transition-transform duration-300 hover:scale-105"></td>
                    <td class="p-4 border-b border-gray-200"><?php if (!empty($city['location_link'])): ?><a href="<?=htmlspecialchars($city['location_link'])?>" target="_blank" class="text-purple-500 no-underline font-medium hover:underline">View Location</a><?php else: ?>No Link<?php endif; ?></td>
                    <td class="p-4 border-b border-gray-200 flex gap-2">
                        <a href="admin.php?action=edit&id=<?= $city['id'] ?>"><button class="bg-gradient-to-r from-purple-500 to-blue-500 text-white border-none py-2 px-5 rounded-full cursor-pointer font-medium transition-all duration-300 shadow-lg hover:shadow-xl hover:-translate-y-1">Edit</button></a>
                        <a href="admin.php?action=delete&id=<?= $city['id'] ?>" onclick="return confirm('Are you sure you want to delete this city?');"><button class="bg-gradient-to-r from-red-500 to-orange-500 text-white border-none py-2 px-5 rounded-full cursor-pointer font-medium transition-all duration-300 shadow-lg hover:shadow-xl hover:-translate-y-1">Delete</button></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
