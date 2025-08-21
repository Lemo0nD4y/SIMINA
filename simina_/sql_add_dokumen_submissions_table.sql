-- SQL script to create dokumen_submissions table for document approval workflow
CREATE TABLE IF NOT EXISTS dokumen_submissions (
    id_submission INT AUTO_INCREMENT PRIMARY KEY,
    id_kecamatan INT NULL,
    id_desa INT NULL,
    id_kantor INT NULL,
    id_user INT NOT NULL,
    nama_dokumen VARCHAR(255) NOT NULL,
    deskripsi TEXT,
    file_path VARCHAR(500) NOT NULL,
    diunggah_pada DATETIME NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    approved_by INT NULL,
    approved_at DATETIME NULL,
    rejected_reason TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES pengguna(id_user),
    FOREIGN KEY (id_kecamatan) REFERENCES kecamatan(id_kecamatan),
    FOREIGN KEY (id_desa) REFERENCES desa(id_desa),
    FOREIGN KEY (id_kantor) REFERENCES kantor(id_kantor)
);
