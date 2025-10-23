<?php
require_once 'config.php';
require_once 'functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$source = $amount = $date = $description = "";
$source_err = $amount_err = $date_err = "";
$success_msg = $error_msg = "";

$conn = getDbConnection();

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $incomeId = (int)$_GET['id'];
    
    $sql = "SELECT incomeId FROM income WHERE incomeId = ? AND userId = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $incomeId, $userId);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->close();
        
        $sql = "DELETE FROM income WHERE incomeId = ? AND userId = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $incomeId, $userId);
        
        if ($stmt->execute()) {
            $success_msg = "Income entry deleted successfully!";
        } else {
            $error_msg = "Error deleting income entry. Please try again.";
        }
        $stmt->close();
    } else {
        $error_msg = "You don't have permission to delete this income entry.";
        $stmt->close();
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty(trim($_POST["source"]))) {
        $source_err = "Please enter an income source.";
    } else {
        $source = sanitizeInput($_POST["source"]);
    }
    
    if (empty(trim($_POST["amount"]))) {
        $amount_err = "Please enter an amount.";
    } elseif (!is_numeric($_POST["amount"]) || floatval($_POST["amount"]) <= 0) {
        $amount_err = "Please enter a valid positive amount.";
    } else {
        $amount = floatval($_POST["amount"]);
    }
    
    if (empty(trim($_POST["date"]))) {
        $date_err = "Please select a date.";
    } else {
        $date = sanitizeInput($_POST["date"]);
    }
    
    $description = sanitizeInput($_POST["description"]);
    
    if (empty($source_err) && empty($amount_err) && empty($date_err)) {
        if (isset($_POST['income_id'])) {
            $sql = "UPDATE income SET source = ?, amount = ?, incomeDate = ?, description = ? WHERE incomeId = ? AND userId = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sdssii", $source, $amount, $date, $description, $_POST['income_id'], $userId);
        } else {
            $sql = "INSERT INTO income (userId, source, amount, incomeDate, description) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isdss", $userId, $source, $amount, $date, $description);
        }
        
        if ($stmt->execute()) {
            $success_msg = isset($_POST['income_id']) ? "Income updated successfully!" : "Income added successfully!";
            $source = $amount = $date = $description = "";
        } else {
            $error_msg = isset($_POST['income_id']) ? "Error updating income." : "Error adding income.";
        }
        
        $stmt->close();
    }
}

$sql = "SELECT * FROM income WHERE userId = ? ORDER BY incomeDate DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$income_entries = [];
while ($row = $result->fetch_assoc()) {
    $income_entries[] = $row;
}

$stmt->close();
$conn->close();
?>
<?php include 'navbar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Manage Income - Expense Tracker</title>
</head>
<body>

    <div class="container mt-4">
        <?php 
        $pageTitle = "Income Management";
        $pageSubtitle = "Track and manage your income sources";
        include 'header.php'; 
        ?>
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-4" id="addIncomeForm">
                <div class="card mb-4 shadow">
                    <div class="card-header">
                        <h5 class="mb-0">Add Income</h5>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <div class="mb-3">
                                <label for="source" class="form-label">Source</label>
                                <input type="text" name="source" id="source" class="form-control <?php echo (!empty($source_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $source; ?>">
                                <span class="invalid-feedback"><?php echo $source_err; ?></span>
                            </div>
                            <div class="mb-3">
                                <label for="amount" class="form-label">Amount ($)</label>
                                <input type="number" step="0.01" name="amount" id="amount" class="form-control <?php echo (!empty($amount_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $amount; ?>" placeholder="0.00">
                                <span class="invalid-feedback"><?php echo $amount_err; ?></span>
                            </div>
                            <div class="mb-3">
                                <label for="date" class="form-label">Date</label>
                                <input type="date" name="date" id="date" class="form-control <?php echo (!empty($date_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $date; ?>">
                                <span class="invalid-feedback"><?php echo $date_err; ?></span>
                            </div>
                            <div class="mb-3">
                                <label for="description" class="form-label">Description (Optional)</label>
                                <textarea name="description" id="description" class="form-control" rows="3"><?php echo $description; ?></textarea>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Add Income</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header">
                        <h5 class="mb-0">Your Income Entries</h5>
                    </div>
                    <div class="card-body">
                    <?php if (empty($income_entries)): ?>
                        <p class="text-muted">No income entries found. Add your first income entry!</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Source</th>
                                        <th>Amount</th>
                                        <th>Description</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($income_entries as $income): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y', strtotime($income['incomeDate'])); ?></td>
                                            <td><?php echo $income['source']; ?></td>
                                            <td>$<?php echo number_format($income['amount'], 2); ?></td>
                                            <td><?php echo $income['description']; ?></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-primary edit-income" 
                                                        data-id="<?php echo $income['incomeId']; ?>" 
                                                        data-source="<?php echo $income['source']; ?>"
                                                        data-amount="<?php echo $income['amount']; ?>"
                                                        data-date="<?php echo $income['incomeDate']; ?>"
                                                        data-description="<?php echo htmlspecialchars($income['description']); ?>">
                                                    Edit
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger delete-income" 
                                                        data-id="<?php echo $income['incomeId']; ?>" 
                                                        data-source="<?php echo $income['source']; ?>">
                                                    Delete
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="editIncomeModal" tabindex="-1" aria-labelledby="editIncomeModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editIncomeModalLabel">Edit Income</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="income_id" id="edit_income_id">
                        
                        <div class="mb-3">
                            <label for="edit_source" class="form-label">Source</label>
                            <input type="text" name="source" id="edit_source" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_amount" class="form-label">Amount ($)</label>
                            <input type="number" step="0.01" name="amount" id="edit_amount" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_date" class="form-label">Date</label>
                            <input type="date" name="date" id="edit_date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description (Optional)</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="deleteIncomeModal" tabindex="-1" aria-labelledby="deleteIncomeModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteIncomeModalLabel">Delete Income</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the income entry "<span id="delete_income_source"></span>"?</p>
                    <p class="text-danger">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="confirm_delete" class="btn btn-danger">Delete</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const editButtons = document.querySelectorAll('.edit-income');
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const source = this.getAttribute('data-source');
                const amount = this.getAttribute('data-amount');
                const date = this.getAttribute('data-date');
                const description = this.getAttribute('data-description');
                
                document.getElementById('edit_income_id').value = id;
                document.getElementById('edit_source').value = source;
                document.getElementById('edit_amount').value = amount;
                document.getElementById('edit_date').value = date;
                document.getElementById('edit_description').value = description;
                
                const editModal = new bootstrap.Modal(document.getElementById('editIncomeModal'));
                editModal.show();
            });
        });
        
        const deleteButtons = document.querySelectorAll('.delete-income');
        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const source = this.getAttribute('data-source');
                
                document.getElementById('delete_income_source').textContent = source;
                document.getElementById('confirm_delete').href = `?action=delete&id=${id}`;
                
                const deleteModal = new bootstrap.Modal(document.getElementById('deleteIncomeModal'));
                deleteModal.show();
            });
        });
    </script>
</body>
</html>
