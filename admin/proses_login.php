<?php


session_start();
require_once("../config/koneksi.php"); // Koneksi database

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    if (empty($username) || empty($password)) {
        $_SESSION["login_error"] = " Username dan password wajib diisi";
        header("Location: login.php");
        exit();
    }

    try {
        // Ambil data admin berdasarkan username
        $stmt = $pdo->prepare("SELECT id, username, password FROM admin WHERE username = :username");
        $stmt->execute([":username" => $username]);
        $admin = $stmt->fetch();

        // Verifikasi password
        if ($admin && password_verify($password, $admin["password"])) {
            // Login sukses! Buat session dan redirect
            $_SESSION["admin_login"] = true;
            $_SESSION["admin_id"]    = $admin["id"];
            $_SESSION["admin_user"]  = $admin["username"];

            header("Location: index.php"); // Redirect ke halaman admin setelah login sukses
            exit();
        } else {
            // Login gagal
            $_SESSION["login_error"] = " Username atau password salah, coba lagi ya!";
            header("Location: login.php");
            exit();
        }
    } catch (PDOException $e) {
        // Handle error database
        $_SESSION["login_error"] = " Duh, ada masalah di database: " . $e->getMessage();
        header("Location: login.php");
        exit();
    }
} else {
    // Jika akses langsung ke file ini tanpa POST, redirect ke login page
    header("Location: login.php");
    exit();
}
