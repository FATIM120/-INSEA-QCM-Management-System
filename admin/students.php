<?php
include_once '../includes/header.php';
include_once '../config/database.php';

// Vérifie si l'utilisateur est connecté et est un administrateur
redirectIfNotAuthorized('admin');

// Initialisation de la connexion à la base de données
$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';
$students = [];

// Traitement des filtres/recherche
$search = isset($_GET['search']) ? $database->sanitize($_GET['search']) : '';
$filter_filiere = isset($_GET['filiere']) ? intval($_GET['filiere']) : 0;
$filter_niveau = isset($_GET['niveau']) ? intval($_GET['niveau']) : 0;
$filter_annee = isset($_GET['annee']) ? intval($_GET['annee']) : 0;

// Récupération des données nécessaires pour les filtres
$filieres = [];
$niveaux = [];
$annees = [];

try {
    $stmt = $db->prepare("SELECT Id_Fil, Lib_Fil FROM filieres ORDER BY Lib_Fil");
    $stmt->execute();
    $filieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $db->prepare("SELECT Id_Niv, Lib_Niv FROM niveaux ORDER BY Id_Niv");
    $stmt->execute();
    $niveaux = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $db->prepare("SELECT id_sc, Lib_sc FROM annee_scolaire ORDER BY id_sc DESC");
    $stmt->execute();
    $annees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $query = "SELECT e.*, f.Lib_Fil, n.Lib_Niv, a.Lib_sc 
              FROM etudiants e
              JOIN filieres f ON e.id_fil = f.Id_Fil
              JOIN niveaux n ON e.id_niv = n.Id_Niv
              JOIN annee_scolaire a ON e.id_as = a.id_sc
              WHERE 1=1 ";

    $params = [];

    if (!empty($search)) {
        $query .= "AND (e.Nom_etud LIKE :search OR e.Prenom LIKE :search OR e.Email_etud LIKE :search OR e.Matricule_etud LIKE :search) ";
        $params[':search'] = "%$search%";
    }

    if (!empty($filter_filiere)) {
        $query .= "AND e.id_fil = :filiere ";
        $params[':filiere'] = $filter_filiere;
    }

    if (!empty($filter_niveau)) {
        $query .= "AND e.id_niv = :niveau ";
        $params[':niveau'] = $filter_niveau;
    }

    if (!empty($filter_annee)) {
        $query .= "AND e.id_as = :annee ";
        $params[':annee'] = $filter_annee;
    }

    $query .= "ORDER BY e.Nom_etud, e.Prenom";

    $stmt = $db->prepare($query);

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = __("database_error") . ": " . $e->getMessage();
}
?>

<h1><?php echo __("manage_students"); ?></h1>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="card">
    <h2><?php echo __("filters"); ?></h2>
    <form method="get" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 15px;">
            <div class="form-group" style="flex: 1; min-width: 200px;">
                <label for="search"><?php echo __("search"); ?></label>
                <input type="text" class="form-control" id="search" name="search" 
                       placeholder="<?php echo __('search_student_placeholder'); ?>" 
                       value="<?php echo $search; ?>">
            </div>

            <div class="form-group" style="flex: 1; min-width: 150px;">
                <label for="filiere"><?php echo __("department"); ?></label>
                <select class="form-control" id="filiere" name="filiere">
                    <option value=""><?php echo __("all_majors"); ?></option>
                    <?php foreach($filieres as $filiere): ?>
                    <option value="<?php echo $filiere['Id_Fil']; ?>" <?php echo ($filter_filiere == $filiere['Id_Fil']) ? 'selected' : ''; ?>>
                        <?php echo $filiere['Lib_Fil']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="flex: 1; min-width: 150px;">
                <label for="niveau"><?php echo __("level"); ?></label>
                <select class="form-control" id="niveau" name="niveau">
                    <option value=""><?php echo __("all_levels"); ?></option>
                    <?php foreach($niveaux as $niveau): ?>
                    <option value="<?php echo $niveau['Id_Niv']; ?>" <?php echo ($filter_niveau == $niveau['Id_Niv']) ? 'selected' : ''; ?>>
                        <?php echo $niveau['Lib_Niv']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="flex: 1; min-width: 150px;">
                <label for="annee"><?php echo __("school_year"); ?></label>
                <select class="form-control" id="annee" name="annee">
                    <option value=""><?php echo __("all_years"); ?></option>
                    <?php foreach($annees as $annee): ?>
                    <option value="<?php echo $annee['id_sc']; ?>" <?php echo ($filter_annee == $annee['id_sc']) ? 'selected' : ''; ?>>
                        <?php echo $annee['Lib_sc']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn"><?php echo __("filter"); ?></button>
        <a href="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="btn"><?php echo __("reset"); ?></a>
    </form>
</div>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h2><?php echo __("student_list"); ?></h2>
        <a href="add_student.php" class="btn btn-success"><?php echo __("add_student"); ?></a>
    </div>

    <?php if (!empty($students)): ?>
        <table>
            <tr>
                <th>ID</th>
                <th><?php echo __("last_name"); ?></th>
                <th><?php echo __("first_name"); ?></th>
                <th><?php echo __("email"); ?></th>
                <th><?php echo __("student_id"); ?></th>
                <th><?php echo __("department"); ?></th>
                <th><?php echo __("level"); ?></th>
                <th><?php echo __("school_year"); ?></th>
                <th><?php echo __("actions"); ?></th>
            </tr>
            <?php foreach ($students as $student): ?>
                <tr>
                    <td><?php echo $student['ID_etud']; ?></td>
                    <td><?php echo $student['Nom_etud']; ?></td>
                    <td><?php echo $student['Prenom']; ?></td>
                    <td><?php echo $student['Email_etud']; ?></td>
                    <td><?php echo $student['Matricule_etud']; ?></td>
                    <td><?php echo $student['Lib_Fil']; ?></td>
                    <td><?php echo $student['Lib_Niv']; ?></td>
                    <td><?php echo $student['Lib_sc']; ?></td>
                    <td>
                        <a href="edit_student.php?id=<?php echo $student['ID_etud']; ?>" class="btn btn-warning"><?php echo __("edit"); ?></a>
                        <a href="delete_student.php?id=<?php echo $student['ID_etud']; ?>" class="btn btn-danger"><?php echo __("delete"); ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <p><strong><?php echo __("total"); ?>:</strong> <?php echo count($students); ?> <?php echo __("student"); ?></p>
    <?php else: ?>
        <p><?php echo __("no_students_found"); ?></p>
    <?php endif; ?>
</div>

<?php include_once '../includes/footer.php'; ?>
