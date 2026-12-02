-- Database demonstrasi PBL. Seluruh identitas fiktif.
-- Jalankan hanya pada database BARU dan KOSONG, bukan database asli.
-- Pilih database tujuan sebelum menjalankan. MySQL 8.0.16+
-- Password semua akun demo: DemoPBL2026! (lokal saja, bukan produksi).
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `pengguna` (
  `id_pengguna` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `peran` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `username` (`username`),
  CONSTRAINT `chk_peran` CHECK ((`peran` in (_utf8mb4'admin',_utf8mb4'guru',_utf8mb4'orang_tua')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admin` (
  `id_pengguna` int unsigned NOT NULL,
  PRIMARY KEY (`id_pengguna`),
  CONSTRAINT `fk_admin_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `guru` (
  `id_pengguna` int unsigned NOT NULL,
  `nip` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `spesialisasi` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `nip` (`nip`),
  CONSTRAINT `fk_guru_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orang_tua` (
  `id_pengguna` int unsigned NOT NULL,
  `no_telepon` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_pengguna`),
  CONSTRAINT `fk_orang_tua_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `surat` (
  `id_surat` int unsigned NOT NULL,
  `nama_surat` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_ayat` smallint unsigned NOT NULL,
  PRIMARY KEY (`id_surat`),
  UNIQUE KEY `nama_surat` (`nama_surat`),
  CONSTRAINT `chk_id_surat` CHECK ((`id_surat` between 1 and 114)),
  CONSTRAINT `chk_jumlah_ayat` CHECK ((`jumlah_ayat` between 1 and 286))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ayat` (
  `id_surat` int unsigned NOT NULL,
  `id_ayat` int unsigned NOT NULL,
  `nomor_ayat` smallint unsigned NOT NULL,
  PRIMARY KEY (`id_surat`,`id_ayat`),
  UNIQUE KEY `uq_surat_nomor_ayat` (`id_surat`,`nomor_ayat`),
  CONSTRAINT `fk_ayat_surat` FOREIGN KEY (`id_surat`) REFERENCES `surat` (`id_surat`) ON DELETE CASCADE,
  CONSTRAINT `chk_id_ayat` CHECK ((`id_ayat` > 0)),
  CONSTRAINT `chk_nomor_ayat` CHECK ((`nomor_ayat` between 1 and 286))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kelompok_qiroati` (
  `id_kelompok` int unsigned NOT NULL AUTO_INCREMENT,
  `id_guru` int unsigned NOT NULL,
  `nama_kelompok` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tingkat_jilid` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_kelompok`),
  KEY `fk_kelompok_guru` (`id_guru`),
  CONSTRAINT `fk_kelompok_guru` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `siswa` (
  `id_siswa` int unsigned NOT NULL AUTO_INCREMENT,
  `id_orang_tua` int unsigned NOT NULL,
  `id_kelompok` int unsigned NOT NULL,
  `nama_siswa` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kelas` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_siswa`),
  KEY `fk_siswa_orang_tua` (`id_orang_tua`),
  KEY `fk_siswa_kelompok` (`id_kelompok`),
  CONSTRAINT `fk_siswa_kelompok` FOREIGN KEY (`id_kelompok`) REFERENCES `kelompok_qiroati` (`id_kelompok`),
  CONSTRAINT `fk_siswa_orang_tua` FOREIGN KEY (`id_orang_tua`) REFERENCES `orang_tua` (`id_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `target_hafalan` (
  `id_target` int unsigned NOT NULL AUTO_INCREMENT,
  `kelas` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester` tinyint unsigned NOT NULL,
  `target_surat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_target`),
  CONSTRAINT `chk_semester` CHECK ((`semester` in (1,2)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `progress_qiroati` (
  `id_siswa` int unsigned NOT NULL,
  `no_sesi_progress` int unsigned NOT NULL,
  `id_guru` int unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `halaman` smallint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'mengulang',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_siswa`,`no_sesi_progress`),
  KEY `fk_progress_guru` (`id_guru`),
  KEY `idx_progress_tanggal` (`tanggal`),
  CONSTRAINT `fk_progress_guru` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_pengguna`),
  CONSTRAINT `fk_progress_siswa` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`),
  CONSTRAINT `chk_halaman_progress` CHECK ((`halaman` > 0)),
  CONSTRAINT `chk_sesi_progress` CHECK ((`no_sesi_progress` > 0)),
  CONSTRAINT `chk_status_progress` CHECK ((`status` in (_utf8mb4'lancar',_utf8mb4'mengulang')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `setoran_tahfidz` (
  `id_siswa` int unsigned NOT NULL,
  `no_sesi_tahfidz` int unsigned NOT NULL,
  `id_guru` int unsigned NOT NULL,
  `id_target` int unsigned NOT NULL,
  `id_surat` int unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'mengulang',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_siswa`,`no_sesi_tahfidz`),
  KEY `fk_setoran_guru` (`id_guru`),
  KEY `fk_setoran_target` (`id_target`),
  KEY `fk_setoran_surat` (`id_surat`),
  KEY `idx_setoran_tanggal` (`tanggal`),
  CONSTRAINT `fk_setoran_guru` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_pengguna`),
  CONSTRAINT `fk_setoran_siswa` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`),
  CONSTRAINT `fk_setoran_surat` FOREIGN KEY (`id_surat`) REFERENCES `surat` (`id_surat`),
  CONSTRAINT `fk_setoran_target` FOREIGN KEY (`id_target`) REFERENCES `target_hafalan` (`id_target`),
  CONSTRAINT `chk_sesi_tahfidz` CHECK ((`no_sesi_tahfidz` > 0)),
  CONSTRAINT `chk_status_tahfidz` CHECK ((`status` in (_utf8mb4'lancar',_utf8mb4'mengulang')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ujian_jilid` (
  `id_siswa` int unsigned NOT NULL,
  `no_sesi_ujian` int unsigned NOT NULL,
  `id_guru` int unsigned NOT NULL,
  `tanggal_ujian` date NOT NULL,
  `jilid_diuji` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hasil` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_siswa`,`no_sesi_ujian`),
  KEY `fk_ujian_guru` (`id_guru`),
  KEY `idx_ujian_tanggal` (`tanggal_ujian`),
  CONSTRAINT `fk_ujian_guru` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_pengguna`),
  CONSTRAINT `fk_ujian_siswa` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`),
  CONSTRAINT `chk_hasil_ujian` CHECK ((`hasil` in (_utf8mb4'lulus',_utf8mb4'tidak_lulus'))),
  CONSTRAINT `chk_sesi_ujian` CHECK ((`no_sesi_ujian` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;
INSERT INTO `pengguna` (`id_pengguna`, `username`, `password`, `nama_lengkap`, `peran`) VALUES
(1, 'admin01', '$2y$12$sdvUIArZcTXICmJONKdhgeNP8YhZJjyDroSeSozb8l94/8.ZuqWYS', 'Admin Demo 1', 'admin'),
(6, 'guru01', '$2y$12$16N27mdYxGLm80uVPndgJewhtaCPpeKiBlCLfwpkXG2ywOhElyMMm', 'Guru Demo 1', 'guru'),
(11, 'ortu01', '$2y$12$Wb9iv82gwPJZ5.jf24Kj.eJgR4vLb1pCeNZxOugCvrnPjAumltmze', 'Orang Tua Demo 1', 'orang_tua'),
(2, 'admin02', '$2y$12$iVDXVf.h9/Ac9Rtu4XkbKe60OAQCzWfMFpj7bJiClKS8FXxSadVdi', 'Admin Demo 2', 'admin'),
(7, 'guru02', '$2y$12$rsoi7lPcKWynyb6cBW3c4Okk9L4p1BlA4Jdmd/g2xqDq6KbmnmN/6', 'Guru Demo 2', 'guru'),
(12, 'ortu02', '$2y$12$oBm/GTEPv/TT5nkTm6tyBueyOAo07SE4Qv4wLqGOGhSvM5q.dus1G', 'Orang Tua Demo 2', 'orang_tua'),
(3, 'admin03', '$2y$12$Iq.n3Eqt9rU4ySv9wIgccOzpa/X2F7Xpceld8/4u4n7J.QKoH4suO', 'Admin Demo 3', 'admin'),
(8, 'guru03', '$2y$12$lHMdX0G5zbSfnPgfg5VMguIFn5Jkc0bEE99fBqGFIiS4PkujH9.Qa', 'Guru Demo 3', 'guru'),
(13, 'ortu03', '$2y$12$H4nBxtoIwkH6c2QIBXDGauvp21K9Do3gKhpQbLO/F5tpFi5yUBUh6', 'Orang Tua Demo 3', 'orang_tua'),
(4, 'admin04', '$2y$12$4kaDw2yMEBk.q5IhqpcTwe8BwMd6TcXAK1JZBo.OoSJk4rwpwjZr.', 'Admin Demo 4', 'admin'),
(9, 'guru04', '$2y$12$qbtT6wlKUwPV./3QXc5m5.QTUSNv/.FnYsyYNZ2LVewhZUKpprTkK', 'Guru Demo 4', 'guru'),
(14, 'ortu04', '$2y$12$egKDn0yC2FhV/qmXb/3Flevx.3nfQFS2htxqu6UTY0mOxdEyA1dH6', 'Orang Tua Demo 4', 'orang_tua'),
(5, 'admin05', '$2y$12$9fZCG7vxK1YsiBIoOG8CvebHi6ZYxSC9/WKy1xrxz84aHb3W/7sZi', 'Admin Demo 5', 'admin'),
(10, 'guru05', '$2y$12$dvHg321x8zYDTBnrItOFmefJqP/5RSy3j/N7s7T5HRCexBcwwVcmO', 'Guru Demo 5', 'guru'),
(15, 'ortu05', '$2y$12$kRDB4sfO8B63.X88cLpdvOkzkLIp.I0LxQrs17fVPd3qbBulVDX6e', 'Orang Tua Demo 5', 'orang_tua');

INSERT INTO `admin` (`id_pengguna`) VALUES
(1),
(2),
(3),
(4),
(5);

INSERT INTO `guru` (`id_pengguna`, `nip`, `spesialisasi`) VALUES
(6, 'DEMO001', 'Qiroati dan Tahfidz'),
(7, 'DEMO002', 'Qiroati dan Tahfidz'),
(8, 'DEMO003', 'Qiroati dan Tahfidz'),
(9, 'DEMO004', 'Qiroati dan Tahfidz'),
(10, 'DEMO005', 'Qiroati dan Tahfidz');

INSERT INTO `orang_tua` (`id_pengguna`, `no_telepon`, `alamat`) VALUES
(11, '0000000001', 'Alamat fiktif demo 1'),
(12, '0000000002', 'Alamat fiktif demo 2'),
(13, '0000000003', 'Alamat fiktif demo 3'),
(14, '0000000004', 'Alamat fiktif demo 4'),
(15, '0000000005', 'Alamat fiktif demo 5');

INSERT INTO `surat` (`id_surat`, `nama_surat`, `jumlah_ayat`) VALUES
(114, 'An-Nas', 6),
(113, 'Al-Falaq', 5),
(112, 'Al-Ikhlas', 4),
(111, 'Al-Lahab', 5),
(1, 'Al-Fatihah', 7);

INSERT INTO `ayat` (`id_surat`, `id_ayat`, `nomor_ayat`) VALUES
(114, 1, 1),
(113, 1, 1),
(112, 1, 1),
(111, 1, 1),
(1, 1, 1);

INSERT INTO `kelompok_qiroati` (`id_kelompok`, `id_guru`, `nama_kelompok`, `tingkat_jilid`) VALUES
(1, 6, 'Kelompok Qiroati A', 'Jilid 1'),
(2, 7, 'Kelompok Qiroati B', 'Jilid 2'),
(3, 8, 'Kelompok Qiroati C', 'Jilid 3'),
(4, 9, 'Kelompok Qiroati D', 'Jilid 4'),
(5, 10, 'Kelompok Qiroati E', 'Jilid 5');

INSERT INTO `siswa` (`id_siswa`, `id_orang_tua`, `id_kelompok`, `nama_siswa`, `kelas`) VALUES
(1, 11, 1, 'Siswa Demo 1', '1A'),
(2, 12, 2, 'Siswa Demo 2', '2A'),
(3, 13, 3, 'Siswa Demo 3', '3A'),
(4, 14, 4, 'Siswa Demo 4', '4A'),
(5, 15, 5, 'Siswa Demo 5', '5A');

INSERT INTO `target_hafalan` (`id_target`, `kelas`, `semester`, `target_surat`) VALUES
(1, '1A', 1, 'An-Nas'),
(2, '2A', 1, 'Al-Falaq'),
(3, '3A', 1, 'Al-Ikhlas'),
(4, '4A', 1, 'Al-Lahab'),
(5, '5A', 1, 'Al-Fatihah');

INSERT INTO `progress_qiroati` (`id_siswa`, `no_sesi_progress`, `id_guru`, `tanggal`, `halaman`, `status`, `catatan`) VALUES
(1, 1, 6, '2026-11-01', 5, 'lancar', 'Catatan bacaan demonstrasi'),
(2, 1, 7, '2026-11-02', 10, 'mengulang', 'Catatan bacaan demonstrasi'),
(3, 1, 8, '2026-11-03', 15, 'lancar', 'Catatan bacaan demonstrasi'),
(4, 1, 9, '2026-11-04', 20, 'mengulang', 'Catatan bacaan demonstrasi'),
(5, 1, 10, '2026-11-05', 25, 'lancar', 'Catatan bacaan demonstrasi'),
(1, 2, 6, '2026-11-23', 12, 'lancar', 'Catatan sesi kedua demonstrasi');

INSERT INTO `setoran_tahfidz` (`id_siswa`, `no_sesi_tahfidz`, `id_guru`, `id_target`, `id_surat`, `tanggal`, `status`, `catatan`) VALUES
(1, 1, 6, 1, 114, '2026-11-11', 'lancar', 'Catatan hafalan demonstrasi'),
(2, 1, 7, 2, 113, '2026-11-12', 'mengulang', 'Catatan hafalan demonstrasi'),
(3, 1, 8, 3, 112, '2026-11-13', 'lancar', 'Catatan hafalan demonstrasi'),
(4, 1, 9, 4, 111, '2026-11-14', 'mengulang', 'Catatan hafalan demonstrasi'),
(5, 1, 10, 5, 1, '2026-11-15', 'lancar', 'Catatan hafalan demonstrasi');

INSERT INTO `ujian_jilid` (`id_siswa`, `no_sesi_ujian`, `id_guru`, `tanggal_ujian`, `jilid_diuji`, `hasil`, `catatan`) VALUES
(1, 1, 6, '2026-11-6', 'Jilid 1', 'lulus', 'Catatan ujian demonstrasi'),
(2, 1, 7, '2026-11-7', 'Jilid 2', 'tidak_lulus', 'Catatan ujian demonstrasi'),
(3, 1, 8, '2026-11-8', 'Jilid 3', 'lulus', 'Catatan ujian demonstrasi'),
(4, 1, 9, '2026-11-9', 'Jilid 4', 'tidak_lulus', 'Catatan ujian demonstrasi'),
(5, 1, 10, '2026-11-10', 'Jilid 5', 'lulus', 'Catatan ujian demonstrasi');

COMMIT;
