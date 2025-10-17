<?php
include_once '../includes/header.php';
include_once '../config/database.php';

// Check if user is logged in and is a student
redirectIfNotAuthorized('student');

// Initialize Database connection
$database = new Database();
$db = $database->getConnection();

// Get student information
$student_id = $_SESSION['user_id'];
$student_info = [];
$upcoming_qcms = [];
$recent_results = [];

try {
    // Get student details
    $query = "SELECT e.*, f.Lib_Fil, n.Lib_Niv, a.Lib_sc 
              FROM etudiants e
              JOIN filieres f ON e.id_fil = f.Id_Fil
              JOIN niveaux n ON e.id_niv = n.Id_Niv
              JOIN annee_scolaire a ON e.id_as = a.id_sc
              WHERE e.ID_etud = :student_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $student_info = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Get upcoming QCMs
    $query = "SELECT q.* 
              FROM qcm q
              WHERE (q.id_fil = :filiere OR q.id_fil IS NULL)
              AND (q.id_niv = :niveau OR q.id_niv IS NULL)
              AND q.id_qcm NOT IN (
                SELECT t.id_qcm 
                FROM tentatives_qcm t 
                WHERE t.id_etud = :student_id
              )
              ORDER BY q.date_creation DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':filiere', $student_info['id_fil']);
    $stmt->bindParam(':niveau', $student_info['id_niv']);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->execute();
    
    $upcoming_qcms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get recent results
    $query = "SELECT t.*, q.titre_qcm 
              FROM tentatives_qcm t
              JOIN qcm q ON t.id_qcm = q.id_qcm
              WHERE t.id_etud = :student_id
              ORDER BY t.date_tentative DESC
              LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->execute();
    
    $recent_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = __('database_error') . ": " . $e->getMessage();
}
?>

<h1><?php echo __('student_dashboard'); ?></h1>

<div class="dashboard-stats">
    <div class="stat-card">
        <h3><?php echo count($upcoming_qcms); ?></h3>
        <p><?php echo __('available_qcms'); ?></p>
    </div>
    <div class="stat-card">
        <h3><?php echo count($recent_results); ?></h3>
        <p><?php echo __('completed_qcms'); ?></p>
    </div>
</div>

<div class="card">
    <h2><?php echo __('personal_info'); ?></h2>
    <?php if (!empty($student_info)): ?>
        <table>
            <tr>
                <th><?php echo __('photo'); ?></th>
                <td>
                    <?php if (!empty($student_info['photo_etud'])): ?>
                        <img src="../Uploads/<?php echo $student_info['photo_etud']; ?>" alt="<?php echo __('profile_photo'); ?>" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover;">
                    <?php else: ?>
                        <img src="/projet_web/assets/images/default-avatar.png" alt="<?php echo __('default_profile_photo'); ?>" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover;">
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th><?php echo __('full_name'); ?></th>
                <td><?php echo $student_info['Prenom'] . ' ' . $student_info['Nom_etud']; ?></td>
            </tr>
            <tr>
                <th><?php echo __('student_id'); ?></th>
                <td><?php echo $student_info['Matricule_etud']; ?></td>
            </tr>
            <tr>
                <th><?php echo __('email'); ?></th>
                <td><?php echo $student_info['Email_etud']; ?></td>
            </tr>
            <tr>
                <th><?php echo __('department'); ?></th>
                <td><?php echo $student_info['Lib_Fil']; ?></td>
            </tr>
            <tr>
                <th><?php echo __('level'); ?></th>
                <td><?php echo $student_info['Lib_Niv']; ?></td>
            </tr>
            <tr>
                <th><?php echo __('school_year'); ?></th>
                <td><?php echo $student_info['Lib_sc']; ?></td>
            </tr>
        </table>
    <?php else: ?>
        <p><?php echo __('no_info_found'); ?></p>
    <?php endif; ?>
</div>

<div class="card">
    <h2><?php echo __('available_qcms'); ?></h2>
    <?php if (!empty($upcoming_qcms)): ?>
        <table>
            <tr>
                <th><?php echo __('title'); ?></th>
                <th><?php echo __('description'); ?></th>
                <th><?php echo __('duration_minutes'); ?></th>
                <th><?php echo __('actions'); ?></th>
            </tr>
            <?php foreach ($upcoming_qcms as $qcm): ?>
                <tr>
                    <td><?php echo $qcm['titre_qcm']; ?></td>
                    <td><?php echo $qcm['description_qcm']; ?></td>
                    <td><?php echo $qcm['duree_minutes']; ?></td>
                    <td>
                        <a href="take_qcm.php?id=<?php echo $qcm['id_qcm']; ?>" class="btn btn-success"><?php echo __('take_qcm'); ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p><?php echo __('no_qcms_available'); ?></p>
    <?php endif; ?>
</div>

<div class="card">
    <h2><?php echo __('recent_results'); ?></h2>
    <?php if (!empty($recent_results)): ?>
        <table>
            <tr>
                <th><?php echo __('qcm'); ?></th>
                <th><?php echo __('date'); ?></th>
                <th><?php echo __('score'); ?></th>
                <th><?php echo __('actions'); ?></th>
            </tr>
            <?php foreach ($recent_results as $result): ?>
                <tr>
                    <td><?php echo $result['titre_qcm']; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($result['date_tentative'])); ?></td>
                    <td><?php echo $result['score']; ?></td>
                    <td>
                        <a href="view_results.php?id=<?php echo $result['id_tentative']; ?>" class="btn"><?php echo __('details'); ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p><?php echo __('no_completed_qcms'); ?></p>
    <?php endif; ?>
</div>

<?php include_once '../includes/footer.php'; ?>