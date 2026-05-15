<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host = 'localhost';
$dbname = 'college_enrollment';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $id = isset($_GET['id']) ? $_GET['id'] : '';
    
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM enrollments WHERE id = ? OR enrollment_id = ?");
        $stmt->execute([$id, $id]);
        $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($enrollment);
    } else {
        $stmt = $pdo->query("SELECT * FROM enrollments ORDER BY submitted_at DESC");
        $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($enrollments);
    }
} 
elseif ($method === 'POST') {
    // Create new enrollment
    $data = json_decode(file_get_contents('php://input'), true);
    
    $enrollment_id = 'ENR-' . date('Ymd') . '-' . rand(1000, 9999);
    
    $sql = "INSERT INTO enrollments (
        enrollment_id, first_name, middle_name, last_name, gender, 
        birth_date, age, birth_place, contact_number, email,
        current_house, current_municipality, current_province,
        perm_house, perm_municipality, perm_province,
        father_first_name, father_last_name, father_occupation, father_contact,
        mother_first_name, mother_last_name, mother_occupation, mother_contact,
        elem_school, elem_year, jhs_school, jhs_year, shs_school, shs_year,
        program, year_level, status
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
        ?, ?, 'pending'
    )";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        $enrollment_id,
        $data['firstName'] ?? '', $data['middleName'] ?? '', $data['lastName'] ?? '',
        $data['gender'] ?? '', $data['birthDate'] ?? null, $data['age'] ?? null,
        $data['birthPlace'] ?? '', $data['contactNumber'] ?? '', $data['email'] ?? '',
        $data['currentHouse'] ?? '', $data['currentMunicipality'] ?? '', $data['currentProvince'] ?? '',
        $data['permHouse'] ?? '', $data['permMunicipality'] ?? '', $data['permProvince'] ?? '',
        $data['fatherFirstName'] ?? '', $data['fatherLastName'] ?? '', $data['fatherOccupation'] ?? '', $data['fatherContact'] ?? '',
        $data['motherFirstName'] ?? '', $data['motherLastName'] ?? '', $data['motherOccupation'] ?? '', $data['motherContact'] ?? '',
        $data['elemSchool'] ?? '', $data['elemYear'] ?? '', $data['jhsSchool'] ?? '',
        $data['jhsYear'] ?? '', $data['shsSchool'] ?? '', $data['shsYear'] ?? '',
        $data['program'] ?? '', $data['yearLevel'] ?? ''
    ]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Enrollment submitted successfully', 'id' => $enrollment_id]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to submit enrollment']);
    }
}
elseif ($method === 'PUT') {
    // Update enrollment or update status
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Check if this is a status update or full enrollment update
    if (isset($data['status']) && !isset($data['firstName'])) {
        // Status update only
        $id = $data['id'] ?? '';
        $status = $data['status'] ?? '';
        
        if ($id && $status) {
            $stmt = $pdo->prepare("UPDATE enrollments SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$status, $id]);
            echo json_encode(['success' => true, 'message' => 'Status updated']);
        } else {
            echo json_encode(['success' => false, 'error' => 'ID and status required']);
        }
    } else {
        // Full enrollment update
        $id = $data['id'] ?? '';
        
        $sql = "UPDATE enrollments SET 
            first_name = ?, middle_name = ?, last_name = ?, gender = ?,
            birth_date = ?, age = ?, birth_place = ?, contact_number = ?, email = ?,
            current_house = ?, current_municipality = ?, current_province = ?,
            perm_house = ?, perm_municipality = ?, perm_province = ?,
            father_first_name = ?, father_last_name = ?, father_occupation = ?, father_contact = ?,
            mother_first_name = ?, mother_last_name = ?, mother_occupation = ?, mother_contact = ?,
            elem_school = ?, elem_year = ?, jhs_school = ?, jhs_year = ?, shs_school = ?, shs_year = ?,
            program = ?, year_level = ?, updated_at = NOW()
        WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $data['firstName'] ?? '', $data['middleName'] ?? '', $data['lastName'] ?? '',
            $data['gender'] ?? '', $data['birthDate'] ?? null, $data['age'] ?? null,
            $data['birthPlace'] ?? '', $data['contactNumber'] ?? '', $data['email'] ?? '',
            $data['currentHouse'] ?? '', $data['currentMunicipality'] ?? '', $data['currentProvince'] ?? '',
            $data['permHouse'] ?? '', $data['permMunicipality'] ?? '', $data['permProvince'] ?? '',
            $data['fatherFirstName'] ?? '', $data['fatherLastName'] ?? '', $data['fatherOccupation'] ?? '', $data['fatherContact'] ?? '',
            $data['motherFirstName'] ?? '', $data['motherLastName'] ?? '', $data['motherOccupation'] ?? '', $data['motherContact'] ?? '',
            $data['elemSchool'] ?? '', $data['elemYear'] ?? '', $data['jhsSchool'] ?? '',
            $data['jhsYear'] ?? '', $data['shsSchool'] ?? '', $data['shsYear'] ?? '',
            $data['program'] ?? '', $data['yearLevel'] ?? '', $id
        ]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Enrollment updated successfully']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to update enrollment']);
        }
    }
}
else {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}
?>