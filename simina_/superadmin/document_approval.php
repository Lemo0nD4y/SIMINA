<?php
session_start();
include "../koneksi.php";
include "../includes/add_notifications.php";  // Include the addNotification function

// Check if user is SUPER ADMIN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'SUPER ADMIN') {
    header("Location: ../login.php");
    exit();
}

// Handle approval or rejection actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id_submission = intval($_POST['id_submission'] ?? 0);
    $rejected_reason = trim($_POST['rejected_reason'] ?? '');

    if ($id_submission > 0) {
        if ($action === 'approve') {
            // Move submission to dokumen table
            $stmt = $conn->prepare("SELECT id_kecamatan, id_desa, id_kantor, id_user, nama_dokumen, deskripsi, file_path, diunggah_pada FROM dokumen_submissions WHERE id_submission = ?");
            $stmt->bind_param("i", $id_submission);
            $stmt->execute();
            $result = $stmt->get_result();
            $submission = $result->fetch_assoc();
            $stmt->close();

            if ($submission) {
                $insert = $conn->prepare("INSERT INTO dokumen (id_kecamatan, id_desa, id_kantor, id_user, nama_dokumen, deskripsi, file_path, diunggah_pada) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $insert->bind_param(
                    "iiiissss",
                    $submission['id_kecamatan'],
                    $submission['id_desa'],
                    $submission['id_kantor'],
                    $submission['id_user'],
                    $submission['nama_dokumen'],
                    $submission['deskripsi'],
                    $submission['file_path'],
                    $submission['diunggah_pada']
                );
            if ($insert->execute()) {
                // Delete from submissions
                $del = $conn->prepare("DELETE FROM dokumen_submissions WHERE id_submission = ?");
                $del->bind_param("i", $id_submission);
                $del->execute();
                $del->close();

                // Notify operator about approval
                $notif_msg = "Dokumen Anda '" . $submission['nama_dokumen'] . "' telah disetujui oleh Super Admin.";
                addNotification($conn, $submission['id_user'], $notif_msg, $submission['id_kecamatan'], $submission['id_desa'], $submission['id_kantor'], null);

                $message = "Dokumen disetujui dan dipindahkan ke data utama.";
            } else {
                $message = "Gagal memindahkan dokumen: " . $conn->error;
            }
            $insert->close();
        } else {
            $message = "Data submission tidak ditemukan.";
        }
    } elseif ($action === 'reject') {
        // Update submission status to rejected with reason
        $update = $conn->prepare("UPDATE dokumen_submissions SET status = 'rejected', rejected_reason = ? WHERE id_submission = ?");
        $update->bind_param("si", $rejected_reason, $id_submission);
        if ($update->execute()) {
            // Notify operator about rejection
            $stmt = $conn->prepare("SELECT id_user, nama_dokumen FROM dokumen_submissions WHERE id_submission = ?");
            $stmt->bind_param("i", $id_submission);
            $stmt->execute();
            $result = $stmt->get_result();
            $submission_data = $result->fetch_assoc();
            $stmt->close();

            if ($submission_data) {
                $notif_msg = "Dokumen Anda '" . $submission_data['nama_dokumen'] . "' telah ditolak oleh Super Admin. Alasan: " . ($rejected_reason ?: "Tidak ada alasan diberikan.");
                addNotification($conn, $submission_data['id_user'], $notif_msg, null, null, null, null);
            }

            $message = "Dokumen ditolak.";
        } else {
            $message = "Gagal menolak dokumen: " . $conn->error;
        }
        $update->close();
    }
    }
}

// Fetch pending submissions
$submissions = [];
$query = "SELECT ds.*, k.nama_kecamatan, d.nama_desa, ko.nama_kantor, u.nama_lengkap FROM dokumen_submissions ds
LEFT JOIN kecamatan k ON ds.id_kecamatan = k.id_kecamatan
LEFT JOIN desa d ON ds.id_desa = d.id_desa
LEFT JOIN kantor ko ON ds.id_kantor = ko.id_kantor
LEFT JOIN pengguna u ON ds.id_user = u.id_user
WHERE ds.status = 'pending'
ORDER BY ds.diunggah_pada DESC";
$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $submissions[] = $row;
    }
    $result->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Document Approval - Superadmin</title>
    <link rel="stylesheet" href="supernavbar.css" />
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; }
        th { background-color: #f2f2f2; }
        textarea { width: 100%; height: 60px; }
        .action-btn { padding: 5px 10px; margin-right: 5px; cursor: pointer; }
        .approve-btn { background-color: #4CAF50; color: white; border: none; }
        .reject-btn { background-color: #f44336; color: white; border: none; }
        .message { margin-bottom: 15px; color: green; }
        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 60px;
            margin-bottom: 20px;
        }
        .kembali-btn {
            text-decoration: none;
            color: #000000;
            font-weight: bold;
            font-size: 16px;
            text-decoration: underline;
        }
        .kembali-btn:hover {
            color: #0066cc;
        }
    </style>
</head>
<body>
    <?php include "superheader.php"; ?>

    <div class="header-actions">
        <a href="superSIMINA.php" class="kembali-btn">Kembali</a>
        <h1>Document Approval</h1>
    </div>

    <?php if (!empty($message)): ?>
        <p class="message"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <?php if (count($submissions) === 0): ?>
        <p>No pending document submissions.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Document Name</th>
                    <th>Description</th>
                    <th>Uploaded By</th>
                    <th>District</th>
                    <th>Village</th>
                    <th>Office</th>
                    <th>Uploaded At</th>
                    <th>File</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($submissions as $sub): ?>
                <tr>
                    <td><?php echo $sub['id_submission']; ?></td>
                    <td><?php echo htmlspecialchars($sub['nama_dokumen']); ?></td>
                    <td><?php echo nl2br(htmlspecialchars($sub['deskripsi'])); ?></td>
                    <td><?php echo htmlspecialchars($sub['nama_lengkap']); ?></td>
                    <td><?php echo htmlspecialchars($sub['nama_kecamatan'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($sub['nama_desa'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($sub['nama_kantor'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($sub['diunggah_pada']); ?></td>
                    <td><a href="../operator/get_file.php?file=<?php echo urlencode($sub['file_path']); ?>" target="_blank">View</a></td>
                    <td>
                        <form method="post" style="display:inline-block;">
                            <input type="hidden" name="id_submission" value="<?php echo $sub['id_submission']; ?>" />
                            <button type="submit" name="action" value="approve" class="action-btn approve-btn" onclick="return confirm('Approve this document?');">Approve</button>
                        </form>
                        <form method="post" style="display:inline-block; margin-top:5px;">
                            <input type="hidden" name="id_submission" value="<?php echo $sub['id_submission']; ?>" />
                            <textarea name="rejected_reason" placeholder="Reason for rejection (optional)"></textarea>
                            <button type="submit" name="action" value="reject" class="action-btn reject-btn" onclick="return confirm('Reject this document?');">Reject</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
