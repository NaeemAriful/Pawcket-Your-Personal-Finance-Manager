<?php
require_once 'config.php';
require_once 'functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$name = $targetAmount = $currentAmount = $startDate = $targetDate = "";
$name_err = $targetAmount_err = $currentAmount_err = $startDate_err = $targetDate_err = "";
$success_msg = $error_msg = "";

if (isset($_SESSION['success_msg'])) {
    $success_msg = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}

if (isset($_SESSION['error_msg'])) {
    $error_msg = $_SESSION['error_msg'];
    unset($_SESSION['error_msg']);
}

if (isset($_GET['action']) && $_GET['action'] == 'get_goal_data' && isset($_GET['id'])) {
    $goalId = (int)$_GET['id'];
    
    $conn = getDbConnection();
    $sql = "SELECT * FROM financialGoals WHERE goalId = ? AND userId = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $goalId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $goal = $result->fetch_assoc();
        header('Content-Type: application/json');
        echo json_encode($goal);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Goal not found']);
    }
    
    $stmt->close();
    $conn->close();
    exit;
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $goalId = (int)$_GET['id'];
    $conn = getDbConnection();
    
    $sql = "SELECT goalId FROM financialGoals WHERE goalId = ? AND userId = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $goalId, $userId);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows == 0) {
        $error_msg = "You don't have permission to delete this goal.";
    } else {
        $stmt->close();
        
        $sql = "DELETE FROM financialGoals WHERE goalId = ? AND userId = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $goalId, $userId);
        
        if ($stmt->execute()) {
            $success_msg = "Goal deleted successfully!";
        } else {
            $error_msg = "Error deleting goal. Please try again.";
        }
    }
    
    $stmt->close();
    $conn->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_progress']) && isset($_POST['goal_id'])) {
        $updateGoalId = (int)$_POST['goal_id'];
        
        if (empty(trim($_POST["currentAmount"]))) {
            $currentAmount_err = "Please enter the current amount.";
        } elseif (!is_numeric($_POST["currentAmount"]) || floatval($_POST["currentAmount"]) < 0) {
            $currentAmount_err = "Please enter a valid amount.";
        } else {
            $currentAmount = floatval($_POST["currentAmount"]);
        }
        
        if (empty($currentAmount_err)) {
            $conn = getDbConnection();
            
            $sql = "SELECT goalId FROM financialGoals WHERE goalId = ? AND userId = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $updateGoalId, $userId);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows == 0) {
                $error_msg = "You don't have permission to update this goal.";
            } else {
                $stmt->close();
                
                $sql = "UPDATE financialGoals SET currentAmount = ? WHERE goalId = ? AND userId = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("dii", $currentAmount, $updateGoalId, $userId);
                
                if ($stmt->execute()) {
                    $success_msg = "Goal progress updated successfully!";
                } else {
                    $error_msg = "Error updating goal progress. Please try again.";
                }
                
                $stmt->close();
            }
            
            $conn->close();
        }
    } 
    else {
        if (empty(trim($_POST["name"]))) {
            $name_err = "Please enter a goal name.";
        } else {
            $name = sanitizeInput($_POST["name"]);
        }
        
        if (empty(trim($_POST["targetAmount"]))) {
            $targetAmount_err = "Please enter a target amount.";
        } elseif (!is_numeric($_POST["targetAmount"]) || floatval($_POST["targetAmount"]) <= 0) {
            $targetAmount_err = "Please enter a valid positive amount.";
        } else {
            $targetAmount = floatval($_POST["targetAmount"]);
        }
        
        $currentAmount = !empty($_POST["currentAmount"]) ? floatval($_POST["currentAmount"]) : 0;
        
        if (empty(trim($_POST["startDate"]))) {
            $startDate_err = "Please select a start date.";
        } else {
            $startDate = sanitizeInput($_POST["startDate"]);
        }
        
        if (empty(trim($_POST["targetDate"]))) {
            $targetDate_err = "Please select a target date.";
        } else {
            $targetDate = sanitizeInput($_POST["targetDate"]);
            
            if (strtotime($targetDate) <= strtotime($startDate)) {
                $targetDate_err = "Target date must be after start date.";
            }
        }
        
        if (empty($name_err) && empty($targetAmount_err) && empty($startDate_err) && empty($targetDate_err)) {
            $conn = getDbConnection();
            
            if (isset($_POST['goal_id']) && !empty($_POST['goal_id'])) {
                $goalId = (int)$_POST['goal_id'];
                
                $sql = "SELECT goalId FROM financialGoals WHERE goalId = ? AND userId = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $goalId, $userId);
                $stmt->execute();
                $stmt->store_result();
                
                if ($stmt->num_rows == 0) {
                    $error_msg = "You don't have permission to edit this goal.";
                } else {
                    $stmt->close();
                    
                    $sql = "UPDATE financialGoals SET name = ?, targetAmount = ?, currentAmount = ?, startDate = ?, targetDate = ? WHERE goalId = ? AND userId = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sddssii", $name, $targetAmount, $currentAmount, $startDate, $targetDate, $goalId, $userId);
                
                    if ($stmt->execute()) {
                        $success_msg = "Goal updated successfully!";
                        $name = $targetAmount = $currentAmount = $startDate = $targetDate = "";
                    } else {
                        $error_msg = "Error updating goal. Please try again.";
                    }
                }
            } else {
                $sql = "INSERT INTO financialGoals (userId, name, targetAmount, currentAmount, startDate, targetDate) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isddss", $userId, $name, $targetAmount, $currentAmount, $startDate, $targetDate);
                
                if ($stmt->execute()) {
                    $success_msg = "Financial goal added successfully!";
                    $name = $targetAmount = $currentAmount = $startDate = $targetDate = "";
                } else {
                    $error_msg = "Error adding financial goal.";
                }
            }
            
            $stmt->close();
            $conn->close();
        }
    }
}

$conn = getDbConnection();
$sql = "SELECT * FROM financialGoals WHERE userId = ? ORDER BY targetDate ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$goals = [];
while ($row = $result->fetch_assoc()) {
    $goals[] = $row;
}

$stmt->close();
$conn->close();
?>
<?php include 'navbar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Financial Goals - Expense Tracker</title>
    <style>
        .goals-container {
            height: 300px; 
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: rgba(0,0,0,0.2) rgba(0,0,0,0.05);
            padding: 10px;
            padding-right: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            background-color: rgba(248, 249, 250, 0.5);
        }
        .goals-container::-webkit-scrollbar {
            width: 6px;
        }
        .goals-container::-webkit-scrollbar-track {
            background: rgba(0,0,0,0.05);
            border-radius: 10px;
            margin: 5px 0;
        }
        .goals-container::-webkit-scrollbar-thumb {
            background-color: rgba(0,0,0,0.2);
            border-radius: 10px;
            border: 2px solid transparent;
            background-clip: padding-box;
        }
        .goal-item {
            min-height: 110px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.08);
            transition: all 0.2s ease;
        }
        .goal-item:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .scroll-indicator {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { opacity: 0.5; }
            50% { opacity: 1; }
            100% { opacity: 0.5; }
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <?php 
        $pageTitle = "Financial Goals";
        $pageSubtitle = "Set and track your financial targets";
        include 'header.php'; 
        ?>
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4 shadow-sm" style="border-radius: 10px; overflow: hidden; border: none;">
                    <div class="card-header bg-primary text-white" style="border-bottom: none;">
                        <h5 class="mb-0">Add New Goal</h5>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <div class="mb-3">
                                <label for="name" class="form-label">Goal Name</label>
                                <input type="text" name="name" class="form-control" style="border-radius: 6px; border: 1px solid rgba(0,0,0,0.1);" required>
                            </div>
                            <div class="mb-3">
                                <label for="targetAmount" class="form-label">Target Amount ($)</label>
                                <input type="number" step="0.01" name="targetAmount" class="form-control" style="border-radius: 6px; border: 1px solid rgba(0,0,0,0.1);" required>
                            </div>
                            <div class="mb-3">
                                <label for="currentAmount" class="form-label">Current Amount ($)</label>
                                <input type="number" step="0.01" name="currentAmount" class="form-control" style="border-radius: 6px; border: 1px solid rgba(0,0,0,0.1);">
                            </div>
                            <div class="mb-3">
                                <label for="startDate" class="form-label">Start Date</label>
                                <input type="date" name="startDate" class="form-control" style="border-radius: 6px; border: 1px solid rgba(0,0,0,0.1);" required>
                            </div>
                            <div class="mb-3">
                                <label for="targetDate" class="form-label">Target Date</label>
                                <input type="date" name="targetDate" class="form-control" style="border-radius: 6px; border: 1px solid rgba(0,0,0,0.1);" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary" style="border-radius: 6px; padding: 8px 16px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">Add Goal</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card shadow-sm" style="border-radius: 10px; overflow: hidden; border: none;">
                    <div class="card-header bg-primary text-white" style="border-bottom: none;">
                        <h5 class="mb-0">Your Financial Goals</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($goals)): ?>
                            <p class="text-muted">No financial goals found. Add your first goal!</p>
                        <?php else: ?>
                            <div class="goals-container">
                                <?php foreach ($goals as $goal): ?>
                                    <?php 
                                        $progress = ($goal['currentAmount'] / $goal['targetAmount']) * 100;
                                        $daysLeft = (strtotime($goal['targetDate']) - time()) / (60 * 60 * 24);
                                    ?>
                                    <div class="card mb-3 goal-item">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h5 class="card-title mb-0"><?php echo $goal['name']; ?></h5>
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="goalActions<?php echo $goal['goalId']; ?>" data-bs-toggle="dropdown" aria-expanded="false" style="border-radius: 6px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                                                        Actions
                                                    </button>
                                                    <ul class="dropdown-menu shadow-sm" aria-labelledby="goalActions<?php echo $goal['goalId']; ?>" style="border-radius: 8px; border: none; overflow: hidden;">
                                                        <li><a class="dropdown-item edit-goal" href="#" data-id="<?php echo $goal['goalId']; ?>">Edit</a></li>
                                                        <li><a class="dropdown-item update-progress" href="#" data-id="<?php echo $goal['goalId']; ?>">Update Progress</a></li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li><a class="dropdown-item text-danger delete-goal" href="#" data-id="<?php echo $goal['goalId']; ?>" data-name="<?php echo $goal['name']; ?>">Delete</a></li>
                                                    </ul>
                                                </div>
                                            </div>
                                            <p class="card-text">
                                                <strong>Target:</strong> $<?php echo number_format($goal['targetAmount'], 2); ?><br>
                                                <strong>Current:</strong> $<?php echo number_format($goal['currentAmount'], 2); ?><br>
                                                <strong>Target Date:</strong> <?php echo date('M d, Y', strtotime($goal['targetDate'])); ?>
                                            </p>
                                            <div class="progress mb-2" style="height: 10px; background-color: rgba(0,0,0,0.05); border-radius: 10px; overflow: hidden;">
                                                <div class="progress-bar <?php echo ($progress >= 100) ? 'bg-success' : ''; ?>" role="progressbar" style="width: <?php echo min($progress, 100); ?>%; box-shadow: 0 0 5px rgba(0,0,0,0.1);" aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                            <small class="text-muted">
                                                $<?php echo number_format($goal['currentAmount'], 2); ?> of $<?php echo number_format($goal['targetAmount'], 2); ?> (<?php echo round($progress); ?>%)
                                            </small>
                                            
                                            <div class="mt-3">
                                                <small class="text-muted">
                                                    <?php echo max(0, round($daysLeft)); ?> days left
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($goals) > 2): ?>
                                <div class="text-center mt-2">
                                    <small class="text-muted scroll-indicator">
                                        <i class="bi bi-arrow-down-circle"></i> Scroll for more goals
                                    </small>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editGoalModal" tabindex="-1" aria-labelledby="editGoalModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editGoalModalLabel">Edit Goal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editGoalForm" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="goal_id" id="editGoalId">
                        <div class="mb-3">
                            <label for="editName" class="form-label">Goal Name</label>
                            <input type="text" name="name" id="editName" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="editTargetAmount" class="form-label">Target Amount ($)</label>
                            <input type="number" step="0.01" name="targetAmount" id="editTargetAmount" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="editCurrentAmount" class="form-label">Current Amount ($)</label>
                            <input type="number" step="0.01" name="currentAmount" id="editCurrentAmount" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="editStartDate" class="form-label">Start Date</label>
                            <input type="date" name="startDate" id="editStartDate" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="editTargetDate" class="form-label">Target Date</label>
                            <input type="date" name="targetDate" id="editTargetDate" class="form-control" required>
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
    <div class="modal fade" id="updateProgressModal" tabindex="-1" aria-labelledby="updateProgressModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="updateProgressModalLabel">Update Goal Progress</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="updateProgressForm" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="goal_id" id="updateProgressGoalId">
                        <input type="hidden" name="update_progress" value="1">
                        <div class="mb-3">
                            <label for="updateCurrentAmount" class="form-label">Current Amount ($)</label>
                            <input type="number" step="0.01" name="currentAmount" id="updateCurrentAmount" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Progress</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteGoalModal" tabindex="-1" aria-labelledby="deleteGoalModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteGoalModalLabel">Delete Goal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the goal "<span id="deleteGoalName"></span>"?</p>
                    <p class="text-danger">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDelete" class="btn btn-danger">Delete</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('.edit-goal').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const goalId = this.getAttribute('data-id');
                
                fetch(`manage_goals.php?action=get_goal_data&id=${goalId}`)
                    .then(response => response.json())
                    .then(goal => {
                        document.getElementById('editGoalId').value = goal.goalId;
                        document.getElementById('editName').value = goal.name;
                        document.getElementById('editTargetAmount').value = goal.targetAmount;
                        document.getElementById('editStartDate').value = goal.startDate;
                        document.getElementById('editTargetDate').value = goal.targetDate;
                        
                        const editModal = new bootstrap.Modal(document.getElementById('editGoalModal'));
                        editModal.show();
                    })
                    .catch(error => console.error('Error fetching goal data:', error));
            });
        });

        document.querySelectorAll('.update-progress').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const goalId = this.getAttribute('data-id');
                
                fetch(`manage_goals.php?action=get_goal_data&id=${goalId}`)
                    .then(response => response.json())
                    .then(goal => {
                        document.getElementById('updateProgressGoalId').value = goal.goalId;
                        document.getElementById('updateCurrentAmount').value = goal.currentAmount;
                        
                        const updateModal = new bootstrap.Modal(document.getElementById('updateProgressModal'));
                        updateModal.show();
                    })
                    .catch(error => console.error('Error fetching goal data:', error));
            });
        });

        document.querySelectorAll('.delete-goal').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const goalId = this.getAttribute('data-id');
                const goalName = this.getAttribute('data-name');
                document.getElementById('deleteGoalName').textContent = goalName;
                document.getElementById('confirmDelete').href = `manage_goals.php?action=delete&id=${goalId}`;
                const deleteModal = new bootstrap.Modal(document.getElementById('deleteGoalModal'));
                deleteModal.show();
            });
        });
    </script>
</body>
</html>
