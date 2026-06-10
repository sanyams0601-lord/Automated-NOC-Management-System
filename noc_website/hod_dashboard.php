<?php
require_once 'includes/auth.php';
requireHOD();

$user = getCurrentUser();
$selectedDepartment = $_GET['department'] ?? '';

// Get all submissions with live updates
global $pdo;

// Get statistics
$stats = [];
$departments = ['DA', 'SMAD'];

foreach ($departments as $dept) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT s.id) as total_students,
            COUNT(CASE WHEN sub.submission_status = 'yes' THEN 1 END) as submitted,
            COUNT(CASE WHEN sub.submission_status = 'late' THEN 1 END) as late,
            COUNT(CASE WHEN sub.submission_status = 'no' THEN 1 END) as not_submitted
        FROM students s
        LEFT JOIN assignment_submissions sub ON s.id = sub.student_id
        WHERE s.department = ?
    ");
    $stmt->execute([$dept]);
    $stats[$dept] = $stmt->fetch();
}

// Get recent submissions
$recentSubmissions = [];
$stmt = $pdo->prepare("
    SELECT 
        sub.*,
        s.student_id,
        s.full_name as student_name,
        s.department,
        a.title as assignment_title,
        u.full_name as teacher_name
    FROM assignment_submissions sub
    JOIN students s ON sub.student_id = s.id
    JOIN assignments a ON sub.assignment_id = a.id
    JOIN users u ON sub.marked_by = u.id
    ORDER BY sub.marked_at DESC
    LIMIT 20
");
$stmt->execute();
$recentSubmissions = $stmt->fetchAll();

// Get department-wise submissions if department is selected
$departmentSubmissions = [];
if ($selectedDepartment) {
    $stmt = $pdo->prepare("
        SELECT 
            a.title as assignment_title,
            s.student_id,
            s.full_name as student_name,
            sub.submission_status,
            sub.notes,
            sub.marked_at,
            u.full_name as teacher_name
        FROM students s
        LEFT JOIN assignment_submissions sub ON s.id = sub.student_id
        LEFT JOIN assignments a ON sub.assignment_id = a.id
        LEFT JOIN users u ON sub.marked_by = u.id
        WHERE s.department = ?
        ORDER BY a.title, s.full_name
    ");
    $stmt->execute([$selectedDepartment]);
    $departmentSubmissions = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HOD Dashboard - NOC Website</title>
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
                    <h1><i class="fas fa-user-tie me-3"></i>HOD Dashboard</h1>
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
                    <a class="nav-link active" href="hod_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>Dashboard
                    </a>
                    <a class="nav-link" href="hod_dashboard.php?department=DA">
                        <i class="fas fa-code"></i>DA Department
                    </a>
                    <a class="nav-link" href="hod_dashboard.php?department=SMAD">
                        <i class="fas fa-mobile-alt"></i>SMAD Department
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="container-fluid py-4">
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h3 class="mb-3">
                                <i class="fas fa-chart-bar me-2"></i>Department Statistics
                                <span class="live-indicator ms-2"></span>
                            </h3>
                        </div>
                        <?php foreach ($departments as $dept): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-<?php echo $dept === 'DA' ? 'code' : 'mobile-alt'; ?> me-2"></i>
                                            <?php echo $dept; ?> Department
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row text-center">
                                            <div class="col-3">
                                                <div class="stat-card">
                                                    <div class="stat-number text-primary"><?php echo $stats[$dept]['total_students']; ?></div>
                                                    <div class="stat-label">Total Students</div>
                                                </div>
                                            </div>
                                            <div class="col-3">
                                                <div class="stat-card">
                                                    <div class="stat-number text-success"><?php echo $stats[$dept]['submitted']; ?></div>
                                                    <div class="stat-label">Submitted</div>
                                                </div>
                                            </div>
                                            <div class="col-3">
                                                <div class="stat-card">
                                                    <div class="stat-number text-warning"><?php echo $stats[$dept]['late']; ?></div>
                                                    <div class="stat-label">Late</div>
                                                </div>
                                            </div>
                                            <div class="col-3">
                                                <div class="stat-card">
                                                    <div class="stat-number text-danger"><?php echo $stats[$dept]['not_submitted']; ?></div>
                                                    <div class="stat-label">Not Submitted</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Department Selection -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-building me-2"></i>View Department Details</h5>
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
                        <!-- Department Submissions -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-list me-2"></i><?php echo $selectedDepartment; ?> Department Submissions
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <?php if (empty($departmentSubmissions)): ?>
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle me-2"></i>
                                                No submissions found for <?php echo $selectedDepartment; ?> department.
                                            </div>
                                        <?php else: ?>
                                            <div class="table-responsive">
                                                <table class="table table-hover">
                                                    <thead>
                                                        <tr>
                                                            <th>Assignment</th>
                                                            <th>Student ID</th>
                                                            <th>Student Name</th>
                                                            <th>Status</th>
                                                            <th>Notes</th>
                                                            <th>Marked By</th>
                                                            <th>Last Updated</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($departmentSubmissions as $submission): ?>
                                                            <tr>
                                                                <td><?php echo htmlspecialchars($submission['assignment_title'] ?? 'N/A'); ?></td>
                                                                <td><?php echo htmlspecialchars($submission['student_id']); ?></td>
                                                                <td><?php echo htmlspecialchars($submission['student_name']); ?></td>
                                                                <td>
                                                                    <?php if ($submission['submission_status']): ?>
                                                                        <span class="status-badge status-<?php echo $submission['submission_status']; ?>">
                                                                            <?php echo ucfirst($submission['submission_status']); ?>
                                                                        </span>
                                                                    <?php else: ?>
                                                                        <span class="text-muted">Not marked</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td><?php echo htmlspecialchars($submission['notes'] ?? ''); ?></td>
                                                                <td><?php echo htmlspecialchars($submission['teacher_name'] ?? 'N/A'); ?></td>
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
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Recent Activity -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-history me-2"></i>Recent Activity
                                        <span class="live-indicator ms-2"></span>
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recentSubmissions)): ?>
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            No recent activity found.
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Assignment</th>
                                                        <th>Student</th>
                                                        <th>Department</th>
                                                        <th>Status</th>
                                                        <th>Marked By</th>
                                                        <th>Time</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($recentSubmissions as $submission): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($submission['assignment_title']); ?></td>
                                                            <td>
                                                                <?php echo htmlspecialchars($submission['student_id']); ?> - 
                                                                <?php echo htmlspecialchars($submission['student_name']); ?>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-<?php echo $submission['department'] === 'DA' ? 'primary' : 'success'; ?>">
                                                                    <?php echo $submission['department']; ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="status-badge status-<?php echo $submission['submission_status']; ?>">
                                                                    <?php echo ucfirst($submission['submission_status']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo htmlspecialchars($submission['teacher_name']); ?></td>
                                                            <td>
                                                                <small class="text-muted">
                                                                    <?php echo date('M d, Y H:i', strtotime($submission['marked_at'])); ?>
                                                                </small>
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
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectDepartment(department) {
            window.location.href = `hod_dashboard.php?department=${department}`;
        }

        // Auto-refresh every 15 seconds for live updates
        setInterval(function() {
            if (document.visibilityState === 'visible') {
                location.reload();
            }
        }, 15000);
    </script>
</body>
</html>

