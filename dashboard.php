<?php
// dashboard.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();
$user_id = getCurrentUserId();

// Get user accounts
$accounts_query = "SELECT * FROM accounts WHERE user_id = :user_id AND status = 'active'";
$accounts_stmt = $db->prepare($accounts_query);
$accounts_stmt->bindParam(':user_id', $user_id);
$accounts_stmt->execute();
$accounts = $accounts_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total balance
$balance_query = "SELECT SUM(balance) as total_balance FROM accounts WHERE user_id = :user_id AND status = 'active'";
$balance_stmt = $db->prepare($balance_query);
$balance_stmt->bindParam(':user_id', $user_id);
$balance_stmt->execute();
$total_balance = $balance_stmt->fetch(PDO::FETCH_ASSOC)['total_balance'] ?? 0;

// Get recent transactions
$transactions_query = "
    SELECT t.*, 
           fa.account_number as from_account,
           ta.account_number as to_account
    FROM transactions t
    LEFT JOIN accounts fa ON t.from_account_id = fa.id
    LEFT JOIN accounts ta ON t.to_account_id = ta.id
    WHERE fa.user_id = :user_id OR ta.user_id = :user_id
    ORDER BY t.created_at DESC 
    LIMIT 10
";
$transactions_stmt = $db->prepare($transactions_query);
$transactions_stmt->bindParam(':user_id', $user_id);
$transactions_stmt->execute();
$transactions = $transactions_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
            <div class="position-sticky pt-3">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="accounts.php">
                            <i class="fas fa-wallet me-2"></i>
                            My Accounts
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="transfer.php">
                            <i class="fas fa-exchange-alt me-2"></i>
                            Transfer Funds
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="transactions.php">
                            <i class="fas fa-history me-2"></i>
                            Transaction History
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Main content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Dashboard</h1>
            </div>

            <!-- Stats Cards -->
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card balance-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Total Balance</h6>
                                    <h3 class="card-text"><?php echo formatCurrency($total_balance); ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-dollar-sign fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Total Accounts</h6>
                                    <h3 class="card-text"><?php echo count($accounts); ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-wallet fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Recent Transactions</h6>
                                    <h3 class="card-text"><?php echo count($transactions); ?></h3>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-exchange-alt fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Accounts and Transactions -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-wallet me-2"></i>My Accounts</h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($accounts) > 0): ?>
                                <?php foreach ($accounts as $account): ?>
                                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                        <div>
                                            <h6 class="mb-1"><?php echo $account['account_number']; ?></h6>
                                            <small class="text-muted"><?php echo ucfirst($account['account_type']); ?> Account</small>
                                        </div>
                                        <div class="text-end">
                                            <strong><?php echo formatCurrency($account['balance']); ?></strong>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted">No accounts found.</p>
                            <?php endif; ?>
                            <div class="mt-3">
                                <a href="accounts.php" class="btn btn-outline-primary btn-sm">View All Accounts</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-history me-2"></i>Recent Transactions</h5>
                        </div>
                        <div class="card-body">
                            <?php if (count($transactions) > 0): ?>
                                <?php foreach ($transactions as $transaction): ?>
                                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                        <div>
                                            <h6 class="mb-1"><?php echo ucfirst($transaction['type']); ?></h6>
                                            <small class="text-muted">
                                                <?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <strong class="<?php 
                                                echo ($transaction['type'] == 'deposit') ? 'transaction-positive' : 'transaction-negative'; 
                                            ?>">
                                                <?php echo ($transaction['type'] == 'deposit') ? '+' : '-'; ?>
                                                <?php echo formatCurrency($transaction['amount']); ?>
                                            </strong>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted">No transactions found.</p>
                            <?php endif; ?>
                            <div class="mt-3">
                                <a href="transactions.php" class="btn btn-outline-primary btn-sm">View All Transactions</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include 'includes/footer.php'; ?>