<?php
// transfer.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();
$user_id = getCurrentUserId();

// Get user accounts for dropdown
$accounts_query = "SELECT * FROM accounts WHERE user_id = :user_id AND status = 'active'";
$accounts_stmt = $db->prepare($accounts_query);
$accounts_stmt->bindParam(':user_id', $user_id);
$accounts_stmt->execute();
$accounts = $accounts_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle transfer
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $from_account_id = $_POST['from_account_id'];
    $to_account_number = $_POST['to_account_number'];
    $amount = floatval($_POST['amount']);
    $description = $_POST['description'];

    try {
        $db->beginTransaction();

        // Verify from account belongs to user and has sufficient balance
        $from_account_query = "SELECT * FROM accounts WHERE id = :id AND user_id = :user_id FOR UPDATE";
        $from_account_stmt = $db->prepare($from_account_query);
        $from_account_stmt->bindParam(':id', $from_account_id);
        $from_account_stmt->bindParam(':user_id', $user_id);
        $from_account_stmt->execute();
        $from_account = $from_account_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$from_account) {
            throw new Exception("Invalid account selected!");
        }

        if ($from_account['balance'] < $amount) {
            throw new Exception("Insufficient funds!");
        }

        // Get to account
        $to_account_query = "SELECT * FROM accounts WHERE account_number = :account_number FOR UPDATE";
        $to_account_stmt = $db->prepare($to_account_query);
        $to_account_stmt->bindParam(':account_number', $to_account_number);
        $to_account_stmt->execute();
        $to_account = $to_account_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$to_account) {
            throw new Exception("Recipient account not found!");
        }

        if ($to_account['status'] != 'active') {
            throw new Exception("Recipient account is not active!");
        }

        // Update balances
        $update_from_query = "UPDATE accounts SET balance = balance - :amount WHERE id = :id";
        $update_from_stmt = $db->prepare($update_from_query);
        $update_from_stmt->bindParam(':amount', $amount);
        $update_from_stmt->bindParam(':id', $from_account_id);
        $update_from_stmt->execute();

        $update_to_query = "UPDATE accounts SET balance = balance + :amount WHERE id = :id";
        $update_to_stmt = $db->prepare($update_to_query);
        $update_to_stmt->bindParam(':amount', $amount);
        $update_to_stmt->bindParam(':id', $to_account['id']);
        $update_to_stmt->execute();

        // Record transaction
        $transaction_query = "INSERT INTO transactions (from_account_id, to_account_id, amount, type, description, status) 
                             VALUES (:from_account_id, :to_account_id, :amount, 'transfer', :description, 'completed')";
        $transaction_stmt = $db->prepare($transaction_query);
        $transaction_stmt->bindParam(':from_account_id', $from_account_id);
        $transaction_stmt->bindParam(':to_account_id', $to_account['id']);
        $transaction_stmt->bindParam(':amount', $amount);
        $transaction_stmt->bindParam(':description', $description);
        $transaction_stmt->execute();

        $db->commit();
        $success = "Transfer completed successfully!";
        
        // Refresh accounts data
        $accounts_stmt->execute();
        $accounts = $accounts_stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        $db->rollBack();
        $error = $e->getMessage();
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Transfer Funds</h1>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-exchange-alt me-2"></i>Make a Transfer</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="from_account_id" class="form-label">From Account</label>
                                    <select class="form-select" id="from_account_id" name="from_account_id" required>
                                        <option value="">Select Source Account</option>
                                        <?php foreach ($accounts as $account): ?>
                                            <option value="<?php echo $account['id']; ?>">
                                                <?php echo $account['account_number']; ?> - 
                                                <?php echo ucfirst($account['account_type']); ?> - 
                                                Balance: <?php echo formatCurrency($account['balance']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="to_account_number" class="form-label">To Account Number</label>
                                    <input type="text" class="form-control" id="to_account_number" 
                                           name="to_account_number" placeholder="Enter recipient account number" required>
                                </div>

                                <div class="mb-3">
                                    <label for="amount" class="form-label">Amount</label>
                                    <input type="number" class="form-control" id="amount" name="amount" 
                                           step="0.01" min="0.01" placeholder="0.00" required>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">Description (Optional)</label>
                                    <textarea class="form-control" id="description" name="description" 
                                              rows="3" placeholder="Add a note for this transfer"></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-2"></i>Transfer Funds
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-info-circle me-2"></i>Transfer Information</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Transfers are instant
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    No transfer fees
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check text-success me-2"></i>
                                    24/7 availability
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                    Minimum transfer: $0.01
                                </li>
                                <li>
                                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                    Maximum transfer: $50,000
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include 'includes/footer.php'; ?>