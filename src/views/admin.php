<?php
// Admin panel view - displays user statistics and management
require_once __DIR__ . '/../../config/lang.php'; loadLanguage();
require_once __DIR__ . '/../../src/controllers/AuthController.php';
$authController = new AuthController();
$authController->requireAdmin();
?>

<!DOCTYPE html>
<html lang="<?php echo getHtmlLang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php _e('admin_panel'); ?> - <?php _e('app_name'); ?></title>
    <link rel="stylesheet" href="assets/css/stylesheet.slim.css">
</head>

<body>
    <div class="admin-container">
        <!-- Admin Header -->
        <header class="admin-header">
            <div class="admin-header-left">
                <h1><?php _e('admin_panel'); ?></h1>
                <span class="admin-badge"><?php _e('administrator'); ?></span>
            </div>
            <div class="admin-header-right">
                <span><?php _e('logged_in_as'); ?>: <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></strong></span>
                <a href="index.php" class="btn"><?php _e('back_to_chat'); ?></a>
                <a href="index.php?logout=true" class="btn btn-secondary"><?php _e('logout'); ?></a>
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
                        <span class="stat-label"><?php _e('total_users'); ?></span>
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
                        <span class="stat-label"><?php _e('chat_sessions'); ?></span>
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
                        <span class="stat-label"><?php _e('total_messages'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Admin User Table -->
            <div class="admin-section">
                <div class="admin-section-header">
                    <h2><?php _e('administrator'); ?></h2>
                </div>
                <?php if ($adminUser): ?>
                    <div class="admin-table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th><?php _e('id'); ?></th>
                                    <th><?php _e('username'); ?></th>
                                    <th><?php _e('email'); ?></th>
                                    <th><?php _e('created'); ?></th>
                                    <th><?php _e('last_updated'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="admin-row">
                                    <td><?php echo htmlspecialchars($adminUser['id']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($adminUser['username']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($adminUser['email']); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($adminUser['created_at'])); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($adminUser['updated_at'])); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="admin-empty"><?php _e('no_admin_found'); ?></p>
                <?php endif; ?>
            </div>

            <!-- Users Table -->
            <div class="admin-section">
                <div class="admin-section-header">
                    <h2><?php _e('all_users'); ?></h2>
                    <div class="page-count">
                        <span class="page-count"><?php _e('showing'); ?> <?php echo count($users ?? []); ?> <?php _e('of'); ?> <?php echo $totalRegularUsers ?? 0; ?> <?php _e('users'); ?></span>
                    </div>
                </div>
                <?php if (!empty($users)): ?>
                    <div class="admin-table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th><?php _e('id'); ?></th>
                                    <th><?php _e('username'); ?></th>
                                    <th><?php _e('email'); ?></th>
                                    <th><?php _e('messages'); ?></th>
                                    <th><?php _e('created'); ?></th>
                                    <th><?php _e('last_updated'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['id']); ?></td>
                                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo $user['message_count']; ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($user['created_at'])); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($user['updated_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="admin-empty"><?php _e('no_users_found'); ?></p>
                <?php endif; ?>
                
                <?php if (isset($totalPages) && $totalPages > 1): ?>
                <!-- Pagination -->
                <div class="admin-pagination">
                    <?php if ($currentPage > 1): ?>
                        <a href="?page=admin&p=1" class="pagination-btn" title="<?php _e('first_page'); ?>">&laquo;</a>
                        <a href="?page=admin&p=<?php echo $currentPage - 1; ?>" class="pagination-btn" title="<?php _e('previous_page'); ?>">&lsaquo;</a>
                    <?php endif; ?>
                    
                    <?php
                    // Show page numbers
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($totalPages, $currentPage + 2);
                    
                    if ($startPage > 1): ?>
                        <span class="pagination-ellipsis">...</span>
                    <?php endif;
                    
                    for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <a href="?page=admin&p=<?php echo $i; ?>" 
                           class="pagination-btn <?php echo $i === $currentPage ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor;
                    
                    if ($endPage < $totalPages): ?>
                        <span class="pagination-ellipsis">...</span>
                    <?php endif; ?>
                    
                    <?php if ($currentPage < $totalPages): ?>
                        <a href="?page=admin&p=<?php echo $currentPage + 1; ?>" class="pagination-btn" title="<?php _e('next_page'); ?>">&rsaquo;</a>
                        <a href="?page=admin&p=<?php echo $totalPages; ?>" class="pagination-btn" title="<?php _e('last_page'); ?>">&raquo;</a>
                    <?php endif; ?>
                    
                    <span class="pagination-info"><?php _e('page'); ?> <?php echo $currentPage; ?> <?php _e('of'); ?> <?php echo $totalPages; ?></span>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
