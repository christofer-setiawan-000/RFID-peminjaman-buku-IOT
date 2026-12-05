<?php
include '../Backend/info.php';

$queryPinjam = "
    SELECT 
        p.Peminjaman_Id,
        m.Name AS Nama_Pemustaka,
        b.Judul AS Judul_Buku,
        p.Tanggal_Pinjam,
        p.Status
    FROM Peminjaman p
    JOIN Pemustaka m ON p.Pemustaka_Id = m.Pemustaka_Id
    JOIN Buku b ON p.Buku_Id = b.Buku_Id
    ORDER BY p.Peminjaman_Id DESC
";
$resultPinjam = mysqli_query($conn, $queryPinjam);

// 2. Ambil data Buku
$resultBuku = mysqli_query($conn, "SELECT * FROM Buku");

// 3. Ambil data Pemustaka
$resultPemustaka = mysqli_query($conn, "SELECT * FROM Pemustaka");
?>

<!DOCTYPE html>
<html>

<head>
    <title>
        Index html
    </title>
    <link rel="stylesheet" href="index.css">
</head>

<body>

    <div class="container">
        <h1>Data Perpustakaan</h1>

        <h2>Daftar Peminjaman</h2>
        <table>
            <thead>
                <tr>
                    <th>ID Peminjaman</th>
                    <th>Nama Pemustaka</th>
                    <th>Judul Buku</th>
                    <th>Tanggal Pinjam</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($resultPinjam) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($resultPinjam)): ?>
                        <tr>
                            <td><?= $row['Peminjaman_Id']; ?></td>
                            <td><?= htmlspecialchars($row['Nama_Pemustaka']); ?></td>
                            <td><?= htmlspecialchars($row['Judul_Buku']); ?></td>
                            <td><?= $row['Tanggal_Pinjam']; ?></td>
                            <td><?= htmlspecialchars($row['Status']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center;">Belum ada data peminjaman.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <h2>Daftar Buku</h2>
        <table>
            <thead>
                <tr>
                    <th>ID Buku</th>
                    <th>Judul</th>
                    <th>Pengarang</th>
                    <th>Penerbit</th>
                    <th>Genre</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($resultBuku) > 0): ?>
                    <?php while ($buku = mysqli_fetch_assoc($resultBuku)): ?>
                        <tr>
                            <td><?= htmlspecialchars($buku['Buku_Id']); ?></td>
                            <td><?= htmlspecialchars($buku['Judul']); ?></td>
                            <td><?= htmlspecialchars($buku['Pengarang']); ?></td>
                            <td><?= htmlspecialchars($buku['Penerbit']); ?></td>
                            <td><?= htmlspecialchars($buku['Genre']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center;">Belum ada data buku.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>


        <h2>Daftar Pemustaka</h2>
        <table>
            <thead>
                <tr>
                    <th>ID Pemustaka</th>
                    <th>Nama</th>
                    <th>Umur</th>
                    <th>Email</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($resultPemustaka) > 0): ?>
                    <?php while ($user = mysqli_fetch_assoc($resultPemustaka)): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['Pemustaka_Id']); ?></td>
                            <td><?= htmlspecialchars($user['Name']); ?></td>
                            <td><?= htmlspecialchars($user['Umur']); ?></td>
                            <td><?= htmlspecialchars($user['Email']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align:center;">Belum ada data pemustaka.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>

</html>