<?php
require_once 'config.php';
require_once 'functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$name = $color = "";
$name_err = "";
$success_msg = $error_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['delete']) && !empty($_POST['category_id'])) {
        $categoryId = (int)$_POST['category_id'];
        
        $conn = getDbConnection();
        
        $sql = "SELECT COUNT(*) as count FROM expenses WHERE userId = ? AND categoryId = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $userId, $categoryId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            $error_msg = "Cannot delete category that is in use by expenses.";
        } else {
            $sql = "DELETE FROM categories WHERE categoryId = ? AND userId = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $categoryId, $userId);
            
            if ($stmt->execute()) {
                $success_msg = "Category deleted successfully!";
            } else {
                $error_msg = "Error deleting category.";
            }
        }
        
        $stmt->close();
        $conn->close();
    } 
    elseif (isset($_POST['edit']) && !empty($_POST['category_id'])) {
        if (empty(trim($_POST["name"]))) {
            $name_err = "Please enter a category name.";
        } else {
            $name = sanitizeInput($_POST["name"]);
        }
        
        $color = !empty($_POST["color"]) ? sanitizeInput($_POST["color"]) : "#6200ee";
        
        if (empty($name_err)) {
            $categoryId = (int)$_POST['category_id'];
            
            $conn = getDbConnection();
            
            $sql = "UPDATE categories SET name = ?, color = ? WHERE categoryId = ? AND userId = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssii", $name, $color, $categoryId, $userId);
            
            if ($stmt->execute()) {
                $success_msg = "Category updated successfully!";
                $name = $color = "";
            } else {
                $error_msg = "Error updating category.";
            }
            
            $stmt->close();
            $conn->close();
        }
    }
    else {
        if (empty(trim($_POST["name"]))) {
            $name_err = "Please enter a category name.";
        } else {
            $name = sanitizeInput($_POST["name"]);
            
            $conn = getDbConnection();
            $sql = "SELECT categoryId FROM categories WHERE userId = ? AND name = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $userId, $name);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows > 0) {
                $name_err = "This category already exists.";
            }
            
            $stmt->close();
        }
        
        $color = !empty($_POST["color"]) ? sanitizeInput($_POST["color"]) : "#6200ee";
        
        if (empty($name_err)) {
            $conn = getDbConnection();
            
            $sql = "INSERT INTO categories (userId, name, color) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iss", $userId, $name, $color);
            
            if ($stmt->execute()) {
                $success_msg = "Category added successfully!";
                $name = $color = "";
            } else {
                $error_msg = "Error adding category.";
            }
            
            $stmt->close();
            $conn->close();
        }
    }
}

$conn = getDbConnection();
$sql = "SELECT * FROM categories WHERE userId = ? ORDER BY name";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$categories = [];
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

$stmt->close();
$conn->close();
?>
<?php include 'navbar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'head.php'; ?>
    <title>Manage Categories</title>

</head>
<body>

    <div class="container mt-4">
        <?php 
        $pageTitle = "Manage Categories";
        $pageSubtitle = "Organize your expenses with custom categories";
        include 'header.php'; 
        ?>
        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo $success_msg; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-4">
                <div class="card mb-4 shadow">
                    <div class="card-header">
                        <h5 class="mb-0">Add New Category</h5>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <div class="mb-3">
                                <label for="name" class="form-label">Category Name</label>
                                <input type="text" name="name" id="name" class="form-control <?php echo (!empty($name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $name; ?>">
                                <span class="invalid-feedback"><?php echo $name_err; ?></span>
                            </div>
                            <div class="mb-3">
                                <label for="color" class="form-label">Color</label>
                                <input type="color" name="color" id="color" class="form-control form-control-color" value="<?php echo !empty($color) ? $color : '#6200ee'; ?>">
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Add Category</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header">
                        <h5 class="mb-0">Your Categories</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($categories)): ?>
                            <p class="text-muted">No custom categories found. Add your first category!</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Color</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $category): ?>
                                            <tr>
                                                <td>
                                                    <span class="category-badge" style="background-color: <?php echo $category['color']; ?>20; color: <?php echo $category['color']; ?>">
                                                        <?php echo $category['name']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="color-preview" style="background-color: <?php echo $category['color']; ?>"></div>
                                                    <?php echo $category['color']; ?>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-outline-primary edit-category" 
                                                            data-id="<?php echo $category['categoryId']; ?>" 
                                                            data-name="<?php echo $category['name']; ?>" 
                                                            data-color="<?php echo $category['color']; ?>">
                                                        Edit
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-danger delete-category" 
                                                            data-id="<?php echo $category['categoryId']; ?>" 
                                                            data-name="<?php echo $category['name']; ?>">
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
    
    <div class="modal fade" id="editCategoryModal" tabindex="-1" aria-labelledby="editCategoryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editCategoryModalLabel">Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="category_id" id="edit_category_id">
                        <input type="hidden" name="edit" value="1">
                        
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Category Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_color" class="form-label">Color</label>
                            <input type="color" name="color" id="edit_color" class="form-control form-control-color">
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
    
    <div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-labelledby="deleteCategoryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteCategoryModalLabel">Delete Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the category "<span id="delete_category_name"></span>"?</p>
                    <p class="text-danger">This action cannot be undone if the category is in use.</p>
                </div>
                <div class="modal-footer">
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <input type="hidden" name="category_id" id="delete_category_id">
                        <input type="hidden" name="delete" value="1">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const editButtons = document.querySelectorAll('.edit-category');
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                const color = this.getAttribute('data-color');
                
                document.getElementById('edit_category_id').value = id;
                document.getElementById('edit_name').value = name;
                document.getElementById('edit_color').value = color;
                
                const editModal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
                editModal.show();
            });
        });
        
        const deleteButtons = document.querySelectorAll('.delete-category');
        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                
                document.getElementById('delete_category_id').value = id;
                document.getElementById('delete_category_name').textContent = name;
                
                const deleteModal = new bootstrap.Modal(document.getElementById('deleteCategoryModal'));
                deleteModal.show();
            });
        });
    </script>
</body>
</html>
