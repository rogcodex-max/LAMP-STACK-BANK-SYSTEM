<?php
// transactions.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();
$user_id = getCurrentUserId();

// Get transactions
$query = "
    SELECT t.*, 
           fa.account_number as from_account,
           fa.user_id as from_user_id,
           ta.account_number as to_account,
           ta.user_id as to_user_id
    FROM transactions t
    LEFT JOIN accounts fa ON t.from_account_id = fa.id
    LEFT JOIN accounts ta ON t.to_account_id = ta.id
    WHERE fa.user_id = :user_id OR ta.user_id = :user_id
    ORDER BY t.created_at DESC
";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Transaction History</h1>
            </div>

            <div class="card">
                <div class="card-body">
                    <?php if (count($transactions) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>Type</th>
                                        <th>From Account</th>
                                        <th>To Account</th>
                                        <th>Amount</th>
                                        <th>Description</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $transaction): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $transaction['type'] == 'deposit' ? 'success' : 
                                                           ($transaction['type'] == 'withdrawal' ? 'danger' : 'primary'); 
                                                ?>">
                                                    <?php echo ucfirst($transaction['type']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($transaction['from_account']): ?>
                                                    <?php echo $transaction['from_account']; ?>
                                                    <?php if ($transaction['from_user_id'] == $user_id): ?>
                                                        <span class="badge bg-info">My Account</span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <em>External</em>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($transaction['to_account']): ?>
                                                    <?php echo $transaction['to_account']; ?>
                                                    <?php if ($transaction['to_user_id'] == $user_id): ?>
                                                        <span class="badge bg-info">My Account</span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <em>External</em>
                                                <?php endif; ?>
                                            </td>
                                            <td class="<?php 
                                                echo ($transaction['type'] == 'deposit' || 
                                                     ($transaction['to_user_id'] == $user_id && $transaction['type'] == 'transfer')) ? 
                                                     'transaction-positive' : 'transaction-negative'; 
                                            ?>">
                                                <?php 
                                                    if ($transaction['type'] == 'deposit' || 
                                                        ($transaction['to_user_id'] == $user_id && $transaction['type'] == 'transfer')) {
                                                        echo '+';
                                                    } else {
                                                        echo '-';
                                                    }
                                                    echo formatCurrency($transaction['amount']); 
                                                ?>
                                            </td>
                                            <td><?php echo $transaction['description'] ?: 'N/A'; ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $transaction['status'] == 'completed' ? 'success' : 
                                                           ($transaction['status'] == 'pending' ? 'warning' : 'danger'); 
                                                ?>">
                                                    <?php echo ucfirst($transaction['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info text-center">
                            <h4>No transactions found!</h4>
                            <p>Your transaction history will appear here once you start using your accounts.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include 'includes/footer.php'; ?>