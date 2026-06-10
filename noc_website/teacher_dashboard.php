<?php
require_once 'includes/auth.php';
requireTeacher();

$user = getCurrentUser();
$selectedDepartment = $_GET['department'] ?? $user['department'];
$selectedAssignment = $_GET['assignment'] ?? '';

// Get assignments for the selected department
global $pdo;
$assignments = [];
if ($selectedDepartment) {
    $stmt = $pdo->prepare("SELECT * FROM assignments WHERE department = ? ORDER BY created_at DESC");
    $stmt->execute([$selectedDepartment]);
    $assignments = $stmt->fetchAll();
}

// Get students for the selected department
$students = [];
if ($selectedDepartment) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE department = ? ORDER BY full_name");
    $stmt->execute([$selectedDepartment]);
    $students = $stmt->fetchAll();
}

// Handle assignment status update
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $assignmentId = $_POST['assignment_id'];
    $studentId = $_POST['student_id'];
    $status = $_POST['status'];
    $notes = $_POST['notes'] ?? '';
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO assignment_submissions (assignment_id, student_id, submission_status, marked_by, notes) 
            VALUES (?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
            submission_status = VALUES(submission_status), 
            marked_by = VALUES(marked_by), 
            notes = VALUES(notes),
            marked_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([$assignmentId, $studentId, $status, $user['id'], $notes]);
        
        $success = "Assignment status updated successfully!";
    } catch (Exception $e) {
        $error = "Error updating assignment status: " . $e->getMessage();
    }
}

// Get submission statuses for current assignment
$submissions = [];
if ($selectedAssignment) {
    $stmt = $pdo->prepare("
        SELECT s.*, sub.submission_status, sub.notes, sub.marked_at 
        FROM students s 
        LEFT JOIN assignment_submissions sub ON s.id = sub.student_id AND sub.assignment_id = ?
        WHERE s.department = ?
        ORDER BY s.full_name
    ");
    $stmt->execute([$selectedAssignment, $selectedDepartment]);
    $submissions = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - NOC Website</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1><i class="fas fa-chalkboard-teacher me-3"></i>Teacher Dashboard</h1>
                    <p class="mb-0">Welcome, <?php echo htmlspecialchars($user['full_name']); ?></p>
                </div>
                <div class="col-md-6 text-end">
                    <a href="logout.php" class="btn btn-light">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar">
                <div class="nav flex-column">
                    <a class="nav-link active" href="teacher_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>Dashboard
                    </a>
                    <a class="nav-link" href="teacher_dashboard.php?department=DA">
                        <i class="fas fa-code"></i>DA Department
                    </a>
                    <a class="nav-link" href="teacher_dashboard.php?department=SMAD">
                        <i class="fas fa-mobile-alt"></i>SMAD Department
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="container-fluid py-4">
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Department Selection -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-building me-2"></i>Select Department</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="department-card card text-center p-4 <?php echo $selectedDepartment === 'DA' ? 'selected' : ''; ?>" 
                                                 onclick="selectDepartment('DA')">
                                                <i class="fas fa-code fa-3x text-primary mb-3"></i>
                                                <h4>DA Department</h4>
                                                <p class="text-muted">Data Analytics</p>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="department-card card text-center p-4 <?php echo $selectedDepartment === 'SMAD' ? 'selected' : ''; ?>" 
                                                 onclick="selectDepartment('SMAD')">
                                                <i class="fas fa-mobile-alt fa-3x text-success mb-3"></i>
                                                <h4>SMAD Department</h4>
                                                <p class="text-muted">Smart Mobile Application Development</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($selectedDepartment): ?>
                        <!-- Assignment Selection -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>Select Assignment</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php if (empty($assignments)): ?>
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle me-2"></i>
                                                No assignments found for <?php echo $selectedDepartment; ?> department.
                                            </div>
                                        <?php else: ?>
                                            <div class="row">
                                                <?php foreach ($assignments as $assignment): ?>
                                                    <div class="col-md-6 col-lg-4 mb-3">
                                                        <div class="card assignment-card <?php echo $selectedAssignment == $assignment['id'] ? 'border-primary' : ''; ?>" 
                                                             onclick="selectAssignment(<?php echo $assignment['id']; ?>)">
                                                            <div class="card-body">
                                                                <h6 class="card-title"><?php echo htmlspecialchars($assignment['title']); ?></h6>
                                                                <p class="card-text text-muted small">
                                                                    Due: <?php echo date('M d, Y', strtotime($assignment['due_date'])); ?>
                                                                </p>
                                                                <small class="text-muted">
                                                                    <?php echo htmlspecialchars($assignment['description']); ?>
                                                                </small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($selectedAssignment && !empty($submissions)): ?>
                            <!-- Student Submissions -->
                            <div class="row">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h5 class="mb-0">
                                                <i class="fas fa-users me-2"></i>Student Submissions
                                                <span class="live-indicator ms-2"></span>
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="table-responsive">
                                                <table class="table table-hover">
                                                    <thead>
                                                        <tr>
                                                            <th>Student ID</th>
                                                            <th>Student Name</th>
                                                            <th>Current Status</th>
                                                            <th>Mark Status</th>
                                                            <th>Notes</th>
                                                            <th>Last Updated</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($submissions as $submission): ?>
                                                            <tr>
                                                                <td><?php echo htmlspecialchars($submission['student_id']); ?></td>
                                                                <td><?php echo htmlspecialchars($submission['full_name']); ?></td>
                                                                <td>
                                                                    <?php if ($submission['submission_status']): ?>
                                                                        <span class="status-badge status-<?php echo $submission['submission_status']; ?>">
                                                                            <?php echo ucfirst($submission['submission_status']); ?>
                                                                        </span>
                                                                    <?php else: ?>
                                                                        <span class="text-muted">Not marked</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td>
                                                                    <div class="assignment-status">
                                                                        <button class="status-btn yes <?php echo $submission['submission_status'] === 'yes' ? 'active' : ''; ?>" 
                                                                                onclick="updateStatus(<?php echo $submission['id']; ?>, 'yes')">
                                                                            <i class="fas fa-check"></i> Yes
                                                                        </button>
                                                                        <button class="status-btn late <?php echo $submission['submission_status'] === 'late' ? 'active' : ''; ?>" 
                                                                                onclick="updateStatus(<?php echo $submission['id']; ?>, 'late')">
                                                                            <i class="fas fa-clock"></i> Late
                                                                        </button>
                                                                        <button class="status-btn no <?php echo $submission['submission_status'] === 'no' ? 'active' : ''; ?>" 
                                                                                onclick="updateStatus(<?php echo $submission['id']; ?>, 'no')">
                                                                            <i class="fas fa-times"></i> No
                                                                        </button>
                                                                    </div>
                                                                </td>
                                                                <td>
                                                                    <input type="text" class="form-control form-control-sm" 
                                                                           id="notes_<?php echo $submission['id']; ?>" 
                                                                           value="<?php echo htmlspecialchars($submission['notes'] ?? ''); ?>"
                                                                           placeholder="Add notes...">
                                                                </td>
                                                                <td>
                                                                    <?php if ($submission['marked_at']): ?>
                                                                        <small class="text-muted">
                                                                            <?php echo date('M d, Y H:i', strtotime($submission['marked_at'])); ?>
                                                                        </small>
                                                                    <?php else: ?>
                                                                        <small class="text-muted">Never</small>
                                                                    <?php endif; ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Assignment Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="statusForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="assignment_id" id="modal_assignment_id">
                        <input type="hidden" name="student_id" id="modal_student_id">
                        <input type="hidden" name="status" id="modal_status">
                        
                        <div class="mb-3">
                            <label for="modal_notes" class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="modal_notes" name="notes" rows="3" placeholder="Add any additional notes..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectDepartment(department) {
            window.location.href = `teacher_dashboard.php?department=${department}`;
        }

        function selectAssignment(assignmentId) {
            const department = '<?php echo $selectedDepartment; ?>';
            window.location.href = `teacher_dashboard.php?department=${department}&assignment=${assignmentId}`;
        }

        function updateStatus(studentId, status) {
            document.getElementById('modal_student_id').value = studentId;
            document.getElementById('modal_assignment_id').value = '<?php echo $selectedAssignment; ?>';
            document.getElementById('modal_status').value = status;
            
            // Get current notes
            const notesInput = document.getElementById(`notes_${studentId}`);
            if (notesInput) {
                document.getElementById('modal_notes').value = notesInput.value;
            }
            
            const modal = new bootstrap.Modal(document.getElementById('statusModal'));
            modal.show();
        }

        // Auto-refresh every 30 seconds for live updates
        setInterval(function() {
            if (document.visibilityState === 'visible') {
                location.reload();
            }
        }, 30000);
    </script>
</body>
</html>

