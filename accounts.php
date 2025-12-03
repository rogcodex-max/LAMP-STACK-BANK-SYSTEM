<?php
// accounts.php
require_once 'includes/auth.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();
$user_id = getCurrentUserId();

// Handle new account creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_account'])) {
    $account_type = $_POST['account_type'];
    $account_number = generateAccountNumber();
    
    $query = "INSERT INTO accounts (user_id, account_number, account_type) VALUES (:user_id, :account_number, :account_type)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':account_number', $account_number);
    $stmt->bindParam(':account_type', $account_type);
    
    if ($stmt->execute()) {
        $success = "Account created successfully!";
    } else {
        $error = "Failed to create account!";
    }
}

// Get user accounts
$query = "SELECT * FROM accounts WHERE user_id = :user_id ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">My Accounts</h1>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAccountModal">
                    <i class="fas fa-plus me-2"></i>Create New Account
                </button>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="row">
                <?php if (count($accounts) > 0): ?>
                    <?php foreach ($accounts as $account): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h5 class="card-title"><?php echo $account['account_number']; ?></h5>
                                            <h6 class="card-subtitle mb-2 text-muted">
                                                <?php echo ucfirst($account['account_type']); ?> Account
                                            </h6>
                                            <p class="card-text">
                                                <small class="text-muted">
                                                    Created: <?php echo date('M d, Y', strtotime($account['created_at'])); ?>
                                                </small>
                                            </p>
                                        </div>
                                        <span class="badge bg-<?php echo $account['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($account['status']); ?>
                                        </span>
                                    </div>
                                    <div class="mt-3">
                                        <h3 class="text-primary"><?php echo formatCurrency($account['balance']); ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            <h4>No accounts found!</h4>
                            <p>Create your first bank account to get started.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<!-- Create Account Modal -->
<div class="modal fade" id="createAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="account_type" class="form-label">Account Type</label>
                        <select class="form-select" id="account_type" name="account_type" required>
                            <option value="">Select Account Type</option>
                            <option value="savings">Savings Account</option>
                            <option value="checking">Checking Account</option>
                            <option value="business">Business Account</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_account" class="btn btn-primary">Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>