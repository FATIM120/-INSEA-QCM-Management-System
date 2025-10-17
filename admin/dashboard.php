<?php
include_once '../includes/header.php';
// header.php already includes database.php and handles the language inclusion

// Check if user is logged in and is an admin
redirectIfNotAuthorized('admin');

// Get statistics for dashboard
$stats = [
    'total_students' => 0,
    'total_qcms' => 0,
    'total_questions' => 0,
    'total_tentatives' => 0
];

$recent_tentatives = [];
$recent_students = [];

try {
    // Get total students
    $query = "SELECT COUNT(*) as count FROM etudiants";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_students'] = $stmt->fetchColumn();
    
    // Get total QCMs
    $query = "SELECT COUNT(*) as count FROM qcm";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_qcms'] = $stmt->fetchColumn();
    
    // Get total questions
    $query = "SELECT COUNT(*) as count FROM questions";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_questions'] = $stmt->fetchColumn();
    
    // Get total tentatives
    $query = "SELECT COUNT(*) as count FROM tentatives_qcm";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $stats['total_tentatives'] = $stmt->fetchColumn();
    
    // Get recent QCM attempts
    $query = "SELECT t.*, e.Nom_etud, e.Prenom, q.titre_qcm 
              FROM tentatives_qcm t
              JOIN etudiants e ON t.id_etud = e.ID_etud
              JOIN qcm q ON t.id_qcm = q.id_qcm
              ORDER BY t.date_tentative DESC
              LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $recent_tentatives = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent students
    $query = "SELECT e.*, f.Lib_Fil, n.Lib_Niv, a.Lib_sc 
              FROM etudiants e
              JOIN filieres f ON e.id_fil = f.Id_Fil
              JOIN niveaux n ON e.id_niv = n.Id_Niv
              JOIN annee_scolaire a ON e.id_as = a.id_sc
              ORDER BY e.ID_etud DESC
              LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $recent_students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
}
?>

<h1><?php echo __('admin_panel'); ?></h1>

<div class="dashboard-stats">
    <div class="stat-card">
        <h3><?php echo $stats['total_students']; ?></h3>
        <p><?php echo __('manage_students'); ?></p>
    </div>
    <div class="stat-card">
        <h3><?php echo $stats['total_qcms']; ?></h3>
        <p><?php echo __('qcm_list'); ?></p>
    </div>
    <div class="stat-card">
        <h3><?php echo $stats['total_questions']; ?></h3>
        <p><?php echo __('question'); ?></p>
    </div>
    <div class="stat-card">
        <h3><?php echo $stats['total_tentatives']; ?></h3>
        <p><?php echo __('qcm_results'); ?></p>
    </div>
</div>

<div class="card">
    <h2><?php echo __('add_student'); ?></h2>
    <?php if (!empty($recent_students)): ?>
        <table>
            <tr>
                <th>ID</th>
                <th><?php echo __('last_name'); ?></th>
                <th><?php echo __('first_name'); ?></th>
                <th><?php echo __('email'); ?></th>
                <th><?php echo __('department'); ?></th>
                <th><?php echo __('level'); ?></th>
                <th><?php echo __('actions'); ?></th>
            </tr>
            <?php foreach ($recent_students as $student): ?>
                <tr>
                    <td><?php echo $student['ID_etud']; ?></td>
                    <td><?php echo $student['Nom_etud']; ?></td>
                    <td><?php echo $student['Prenom']; ?></td>
                    <td><?php echo $student['Email_etud']; ?></td>
                    <td><?php echo $student['Lib_Fil']; ?></td>
                    <td><?php echo $student['Lib_Niv']; ?></td>
                    <td>
                        <a href="edit_student.php?id=<?php echo $student['ID_etud']; ?>" class="btn btn-warning"><?php echo __('edit_student'); ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <div style="margin-top: 10px;">
            <a href="students.php" class="btn"><?php echo __('manage_students'); ?></a>
        </div>
    <?php else: ?>
        <p><?php echo __('no_students_found'); ?></p>
    <?php endif; ?>
</div>

<div class="card">
    <h2><?php echo __('qcm_results'); ?></h2>
    <?php if (!empty($recent_tentatives)): ?>
        <table>
            <tr>
                <th>ID</th>
                <th><?php echo __('student_name'); ?></th>
                <th><?php echo __('qcm'); ?></th>
                <th><?php echo __('qcm_date'); ?></th>
                <th><?php echo __('score'); ?></th>
                <th><?php echo __('actions'); ?></th>
            </tr>
            <?php foreach ($recent_tentatives as $tentative): ?>
                <tr>
                    <td><?php echo $tentative['id_tentative']; ?></td>
                    <td><?php echo $tentative['Prenom'] . ' ' . $tentative['Nom_etud']; ?></td>
                    <td><?php echo $tentative['titre_qcm']; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($tentative['date_tentative'])); ?></td>
                    <td><?php echo round($tentative['score'], 2); ?>%</td>
                    <td>
                        <a href="view_results.php?id=<?php echo $tentative['id_tentative']; ?>" class="btn"><?php echo __('details'); ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <div style="margin-top: 10px;">
            <a href="view_results.php" class="btn"><?php echo __('qcm_results'); ?></a>
        </div>
    <?php else: ?>
        <p><?php echo __('no_results_found'); ?></p>
    <?php endif; ?>
</div>

<div class="card">
    <h2><?php echo __('actions'); ?></h2>
    <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px;">
        <a href="add_student.php" class="btn btn-success"><?php echo __('add_student'); ?></a>
        <a href="add_qcm.php" class="btn btn-success"><?php echo __('add_qcm'); ?></a>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
