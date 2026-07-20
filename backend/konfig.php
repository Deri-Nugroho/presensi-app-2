<?php
/**
 * ==========================================================
 *  KONFIG.PHP — Konfigurasi BACKEND
 * ==========================================================
 * Taruh file ini di server BACKEND. Isinya:
 *   1) Koneksi Backend -> Database (DB_HOST, DB_NAME, DB_USER, DB_PASS)
 *   2) API_SECRET — kunci rahasia untuk membuat & memvalidasi token login.
 *      Hanya backend yang butuh nilai ini (backend yang membuat token
 *      saat login, dan yang memvalidasinya di setiap endpoint).
 *
 * File ini di-include oleh:
 *   - backend/config/database.php  (pakai DB_HOST, DB_NAME, DB_USER, DB_PASS)
 *   - backend/config/helpers.php   (pakai API_SECRET)
 */

// ---------------------------------------------------------
// Backend -> Database (MySQL)
// ---------------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'presensi_siswa');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---------------------------------------------------------
// Kunci rahasia pembuat/pemvalidasi token login
// GANTI dengan string acak milikmu sendiri sebelum dipakai sungguhan.
// ---------------------------------------------------------
define('API_SECRET', 'ganti-dengan-string-rahasia-kamu');
