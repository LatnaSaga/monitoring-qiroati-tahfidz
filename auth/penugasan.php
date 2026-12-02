
<?php

// ========================================
// FUNGSI PEMBATASAN PENUGASAN SISWA
// ========================================


// 1. Mengambil daftar siswa yang ditugaskan
function getSiswaPenugasan(PDO $pdo, int $id_guru): array
{
    $sql = "SELECT
                s.id_siswa,
                s.nama_siswa,
                s.kelas,
                k.nama_kelompok,
                k.tingkat_jilid
            FROM siswa s
            JOIN kelompok_qiroati k
                ON s.id_kelompok = k.id_kelompok
            WHERE k.id_guru = :id_guru
            ORDER BY s.nama_siswa";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'id_guru' => $id_guru
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// 2. Memeriksa apakah siswa ditugaskan
// kepada guru yang sedang login
function isSiswaPenugasan(
    PDO $pdo,
    int $id_siswa,
    int $id_guru
): bool
{
    $sql = "SELECT 1
            FROM siswa s
            JOIN kelompok_qiroati k
                ON s.id_kelompok = k.id_kelompok
            WHERE s.id_siswa = :id_siswa
            AND k.id_guru = :id_guru
            LIMIT 1";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'id_siswa' => $id_siswa,
        'id_guru' => $id_guru
    ]);

    return $stmt->fetchColumn() !== false;
}
    