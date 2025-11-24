<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('login.php');
}

$message = '';
$error = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $delete_query = "DELETE FROM products WHERE product_id = $id";
    if (mysqli_query($conn, $delete_query)) {
        $message = 'Produk berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus produk!';
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $category_id = (int)$_POST['category_id'];
    $product_name = cleanInput($_POST['product_name']);
    $description = cleanInput($_POST['description']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $spicy_level = cleanInput($_POST['spicy_level']);
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    
    if ($product_id > 0) {
        // Update
        $update_query = "UPDATE products SET 
                        category_id = $category_id,
                        product_name = '$product_name',
                        description = '$description',
                        price = $price,
                        stock = $stock,
                        spicy_level = '$spicy_level',
                        is_available = $is_available
                        WHERE product_id = $product_id";
        if (mysqli_query($conn, $update_query)) {
            $message = 'Produk berhasil diupdate!';
        } else {
            $error = 'Gagal mengupdate produk!';
        }
    } else {
        // Insert
        $insert_query = "INSERT INTO products (category_id, product_name, description, price, stock, spicy_level, is_available) 
                        VALUES ($category_id, '$product_name', '$description', $price, $stock, '$spicy_level', $is_available)";
        if (mysqli_query($conn, $insert_query)) {
            $message = 'Produk berhasil ditambahkan!';
        } else {
            $error = 'Gagal menambahkan produk!';
        }
    }
}

// Fetch products
$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';
$where_clause = $search ? "WHERE product_name LIKE '%$search%'" : '';

$products_query = "SELECT p.*, c.category_name FROM products p 
                   LEFT JOIN categories c ON p.category_id = c.category_id 
                   $where_clause
                   ORDER BY p.product_id DESC";
$products_result = mysqli_query($conn, $products_query);

// Fetch categories for dropdown
$categories_query = "SELECT * FROM categories ORDER BY category_name";
$categories_result = mysqli_query($conn, $categories_query);

// Edit mode
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_query = "SELECT * FROM products WHERE product_id = $edit_id";
    $edit_result = mysqli_query($conn, $edit_query);
    $edit_product = mysqli_fetch_assoc($edit_result);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - Admin Korean Food</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        
        .admin-layout {
            display: grid;
            grid-template-columns: 250px 1fr;
            min-height: 100vh;
        }
        
        .sidebar {
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            position: fixed;
            width: 250px;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 0 1.5rem;
            margin-bottom: 2rem;
        }
        
        .sidebar-header h2 {
            font-size: 1.5rem;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 0.8rem 1.5rem;
            color: white;
            text-decoration: none;
            transition: background 0.3s;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-menu a span:first-child {
            margin-right: 0.8rem;
            font-size: 1.2rem;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }
        
        .top-bar {
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .top-bar h1 {
            color: #333;
            font-size: 2rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 600;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            font-family: inherit;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
        }
        
        .btn-success {
            background: #4caf50;
            color: white;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .search-box {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .search-box input {
            flex: 1;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            text-align: left;
            padding: 1rem;
            background: #f8f9fa;
            color: #666;
            font-weight: 600;
        }
        
        .table td {
            padding: 1rem;
            border-bottom: 1px solid #f0f0f0;
            color: #333;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-small {
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>🇰🇷 Admin Panel</h2>
                <p style="font-size: 0.9rem; opacity: 0.9;">Korean Food</p>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><span>📊</span> Dashboard</a></li>
                <li><a href="products.php" class="active"><span>🍜</span> Produk</a></li>
                <li><a href="orders.php"><span>📦</span> Pesanan</a></li>
                <li><a href="customers.php"><span>👥</span> Pelanggan</a></li>
                <li><a href="delivery-boys.php"><span>🚚</span> Kurir</a></li>
                <li><a href="promotions.php"><span>🎁</span> Promosi</a></li>
                <li><a href="categories.php"><span>📁</span> Kategori</a></li>
                <li><a href="../index.php"><span>🏠</span> Ke Website</a></li>
                <li><a href="../logout.php"><span>🚪</span> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1>Manajemen Produk</h1>
                <button class="btn btn-primary" onclick="window.location.href='products.php'">+ Tambah Produk</button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Add/Edit Form -->
            <div class="card">
                <h2 style="margin-bottom: 1.5rem;"><?php echo $edit_product ? 'Edit Produk' : 'Tambah Produk Baru'; ?></h2>
                
                <form method="POST" action="">
                    <?php if ($edit_product): ?>
                        <input type="hidden" name="product_id" value="<?php echo $edit_product['product_id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="product_name">Nama Produk *</label>
                            <input type="text" name="product_name" id="product_name" required
                                   value="<?php echo $edit_product ? htmlspecialchars($edit_product['product_name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="category_id">Kategori *</label>
                            <select name="category_id" id="category_id" required>
                                <option value="">Pilih Kategori</option>
                                <?php 
                                mysqli_data_seek($categories_result, 0);
                                while ($cat = mysqli_fetch_assoc($categories_result)): 
                                ?>
                                    <option value="<?php echo $cat['category_id']; ?>"
                                            <?php echo ($edit_product && $edit_product['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['category_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="price">Harga *</label>
                            <input type="number" name="price" id="price" required min="0" step="1000"
                                   value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="stock">Stok *</label>
                            <input type="number" name="stock" id="stock" required min="0"
                                   value="<?php echo $edit_product ? $edit_product['stock'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="spicy_level">Level Pedas *</label>
                            <select name="spicy_level" id="spicy_level" required>
                                <option value="tidak pedas" <?php echo ($edit_product && $edit_product['spicy_level'] == 'tidak pedas') ? 'selected' : ''; ?>>Tidak Pedas</option>
                                <option value="sedikit pedas" <?php echo ($edit_product && $edit_product['spicy_level'] == 'sedikit pedas') ? 'selected' : ''; ?>>Sedikit Pedas</option>
                                <option value="pedas" <?php echo ($edit_product && $edit_product['spicy_level'] == 'pedas') ? 'selected' : ''; ?>>Pedas</option>
                                <option value="sangat pedas" <?php echo ($edit_product && $edit_product['spicy_level'] == 'sangat pedas') ? 'selected' : ''; ?>>Sangat Pedas</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="checkbox-group">
                                <input type="checkbox" name="is_available" value="1" 
                                       <?php echo (!$edit_product || $edit_product['is_available']) ? 'checked' : ''; ?>>
                                <span>Produk Tersedia</span>
                            </label>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="description">Deskripsi *</label>
                            <textarea name="description" id="description" required><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem;">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_product ? 'Update Produk' : 'Tambah Produk'; ?>
                        </button>
                        <?php if ($edit_product): ?>
                            <a href="products.php" class="btn btn-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Products List -->
            <div class="card">
                <div class="card-header">
                    <h2>Daftar Produk</h2>
                </div>
                
                <form method="GET" action="" class="search-box">
                    <input type="text" name="search" placeholder="Cari produk..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary">Cari</button>
                    <?php if ($search): ?>
                        <a href="products.php" class="btn btn-secondary">Reset</a>
                    <?php endif; ?>
                </form>
                
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Produk</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Level Pedas</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($product = mysqli_fetch_assoc($products_result)): ?>
                                <tr>
                                    <td><?php echo $product['product_id']; ?></td>
                                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                    <td><?php echo formatRupiah($product['price']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $product['stock'] < 10 ? 'badge-danger' : 'badge-success'; ?>">
                                            <?php echo $product['stock']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo ucfirst($product['spicy_level']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $product['is_available'] ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo $product['is_available'] ? 'Tersedia' : 'Tidak Tersedia'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="products.php?edit=<?php echo $product['product_id']; ?>" 
                                               class="btn btn-primary btn-small">Edit</a>
                                            <a href="products.php?delete=<?php echo $product['product_id']; ?>" 
                                               class="btn btn-danger btn-small"
                                               onclick="return confirm('Yakin ingin menghapus produk ini?')">Hapus</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>