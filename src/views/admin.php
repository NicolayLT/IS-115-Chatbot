<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Music bot</title>
    <link rel="stylesheet" href="assets/css/stylesheet.slim.css">
</head>

<body>
    <div class="admin-container">
        <!-- Admin Header -->
        <header class="admin-header">
            <div class="admin-header-left">
                <h1>Admin Panel</h1>
                <span class="admin-badge">Administrator</span>
            </div>
            <div class="admin-header-right">
                <span>Logged in as: <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></strong></span>
                <a href="index.php" class="btn">Back to Chat</a>
                <a href="index.php?logout=true" class="btn btn-secondary">Logout</a>
            </div>
        </header>

        <!-- Admin Content -->
        <main class="admin-main">
            <?php if (isset($adminError)): ?>
                <div class="admin-alert admin-alert-error">
                    <?php echo htmlspecialchars($adminError); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($adminSuccess)): ?>
                <div class="admin-alert admin-alert-success">
                    <?php echo htmlspecialchars($adminSuccess); ?>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="admin-stats">
                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value"><?php echo $totalUsers ?? 0; ?></span>
                        <span class="stat-label">Total Users</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value"><?php echo $adminUsers ?? 0; ?></span>
                        <span class="stat-label">Administrators</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value"><?php echo $totalSessions ?? 0; ?></span>
                        <span class="stat-label">Chat Sessions</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="20" x2="18" y2="10"/>
                            <line x1="12" y1="20" x2="12" y2="4"/>
                            <line x1="6" y1="20" x2="6" y2="14"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value"><?php echo $totalMessages ?? 0; ?></span>
                        <span class="stat-label">Total Messages</span>
                    </div>
                </div>
            </div>

            <!-- Users Table -->
            <div class="admin-section">
                <div class="admin-section-header">
                    <h2>All Users</h2>
                    <div class="admin-filters">
                        <label for="role-filter">Filter by role:</label>
                        <select id="role-filter" class="admin-select" onchange="filterByRole(this.value)">
                            <option value="all" <?php echo ($roleFilter ?? 'all') === 'all' ? 'selected' : ''; ?>>All Users</option>
                            <option value="admin" <?php echo ($roleFilter ?? '') === 'admin' ? 'selected' : ''; ?>>Admins Only</option>
                            <option value="user" <?php echo ($roleFilter ?? '') === 'user' ? 'selected' : ''; ?>>Users Only</option>
                        </select>
                        <span class="filter-count">Showing <?php echo count($users ?? []); ?> of <?php echo $filteredTotal ?? 0; ?> users</span>
                    </div>
                </div>
                <?php if (!empty($users)): ?>
                    <div class="admin-table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Created</th>
                                    <th>Last Updated</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['id']); ?></td>
                                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span <?php echo $user['role'] === 'admin' ? 'class="role-admin"' : 'class="role-user"'; ?>>
                                                <?php echo htmlspecialchars(ucfirst($user['role'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y H:i', strtotime($user['created_at'])); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($user['updated_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="admin-empty">No users found.</p>
                <?php endif; ?>
                
                <?php if (isset($totalPages) && $totalPages > 1): ?>
                <!-- Pagination -->
                <div class="admin-pagination">
                    <?php if ($currentPage > 1): ?>
                        <a href="?page=admin&role=<?php echo htmlspecialchars($roleFilter); ?>&p=1" class="pagination-btn" title="First page">&laquo;</a>
                        <a href="?page=admin&role=<?php echo htmlspecialchars($roleFilter); ?>&p=<?php echo $currentPage - 1; ?>" class="pagination-btn" title="Previous page">&lsaquo;</a>
                    <?php endif; ?>
                    
                    <?php
                    // Show page numbers
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($totalPages, $currentPage + 2);
                    
                    if ($startPage > 1): ?>
                        <span class="pagination-ellipsis">...</span>
                    <?php endif;
                    
                    for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <a href="?page=admin&role=<?php echo htmlspecialchars($roleFilter); ?>&p=<?php echo $i; ?>" 
                           class="pagination-btn <?php echo $i === $currentPage ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor;
                    
                    if ($endPage < $totalPages): ?>
                        <span class="pagination-ellipsis">...</span>
                    <?php endif; ?>
                    
                    <?php if ($currentPage < $totalPages): ?>
                        <a href="?page=admin&role=<?php echo htmlspecialchars($roleFilter); ?>&p=<?php echo $currentPage + 1; ?>" class="pagination-btn" title="Next page">&rsaquo;</a>
                        <a href="?page=admin&role=<?php echo htmlspecialchars($roleFilter); ?>&p=<?php echo $totalPages; ?>" class="pagination-btn" title="Last page">&raquo;</a>
                    <?php endif; ?>
                    
                    <span class="pagination-info">Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?></span>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function filterByRole(role) {
            window.location.href = '?page=admin&role=' + role + '&p=1';
        }
    </script>
    <script src="assets/js/main.js"></script>
</body>
</html>
