# 🚀 AWS Deployment Guide - Presensi App

**Arsitektur:**
- 3 Instance Frontend (Public Subnet) - menjalankan folder `frontend/`
- 1 Instance Backend (Private Subnet) - menjalankan folder `backend/`
- 1 RDS MariaDB (Private Subnet)
- 1 Application Load Balancer (Internet-facing) - mendistribusikan ke 3 Frontend
- Frontend memanggil Backend via cURL (server-to-server)

---

## 📋 PRASYARAT

- Akun AWS Academy dengan akses ke:
  - VPC
  - EC2
  - RDS
  - Load Balancer
- Key pair untuk SSH ke EC2 (misal: `vockey`)
- Source code `presensi-app` di GitHub atau local

---

## 🌐 REGION

**Region:** N. Virginia (us-east-1)

---

## 🏗️ BAGIAN A: INFRASTRUKTUR VPC

### A.1. VPC

1. Buka **VPC Dashboard** → **Your VPCs** → **Create VPC**
2. Isi konfigurasi:
   - **Name tag:** `bms-vpc`
   - **IPv4 CIDR block:** `10.11.0.0/22`
3. Klik **Create VPC**

4. **Tambah Secondary CIDR (PENTING):**
   - Pilih VPC `bms-vpc` → **Actions** → **Edit CIDRs**
   - Klik **Add IPv4 CIDR**
   - Masukkan: `10.11.4.0/22`
   - Klik **Save**
   
   *Ini menambah range IP dari `10.11.4.0` sampai `10.11.7.255` untuk subnet tambahan.*

5. **Aktifkan DNS Settings:**
   - Pilih VPC `bms-vpc` → **Actions** → **Edit VPC settings**
   - Centang:
     - ✅ Enable DNS resolution
     - ✅ Enable DNS hostnames
   - Klik **Save changes**

---

### A.2. SUBNETS

**Total yang dibutuhkan:**
- 3 Subnet Public (untuk 3 Frontend + ALB)
- 2 Subnet Private (untuk 1 Backend + RDS)

#### Buat 3 Subnet Public:

1. **Subnet Public 1:**
   - **VPC:** `bms-vpc`
   - **Subnet name:** `bms-public-1`
   - **Availability Zone:** `us-east-1a`
   - **IPv4 CIDR block:** `10.11.0.0/24`
   - Klik **Create subnet**

2. **Subnet Public 2:**
   - **Subnet name:** `bms-public-2`
   - **Availability Zone:** `us-east-1b`
   - **IPv4 CIDR block:** `10.11.1.0/24`
   - Klik **Create subnet**

3. **Subnet Public 3:**
   - **Subnet name:** `bms-public-3`
   - **Availability Zone:** `us-east-1c`
   - **IPv4 CIDR block:** `10.11.2.0/24`
   - Klik **Create subnet**

#### Buat 2 Subnet Private:

4. **Subnet Private 1:**
   - **Subnet name:** `bms-private-1`
   - **Availability Zone:** `us-east-1a`
   - **IPv4 CIDR block:** `10.11.3.0/24`
   - Klik **Create subnet**

5. **Subnet Private 2:**
   - **Subnet name:** `bms-private-2`
   - **Availability Zone:** `us-east-1b`
   - **IPv4 CIDR block:** `10.11.4.0/24`
   - Klik **Create subnet**

---

### A.3. INTERNET GATEWAY (IGW)

1. Buka **Internet Gateways** → **Create internet gateway**
2. **Name tag:** `bms-igw`
3. Klik **Create internet gateway**

4. **Attach ke VPC:**
   - Pilih `bms-igw` → **Actions** → **Attach to VPC**
   - **VPC:** `bms-vpc`
   - Klik **Attach internet gateway**

---

### A.4. NAT GATEWAY

**Catatan:** NAT Gateway diperlukan agar instance di private subnet bisa mengakses internet (untuk update, install package, dll).

1. Buka **NAT Gateways** → **Create NAT gateway**
2. Isi konfigurasi:
   - **Name:** `bms-nat`
   - **Subnet:** `bms-public-1` (us-east-1a)
   - **Elastic IP allocation:** **Allocate Elastic IP** (klik tombol ini)
   - **Connectivity type:** Public
3. Klik **Create NAT gateway**

*Tunggu status berubah menjadi **Available** (sekitar 1-2 menit)*

---

### A.5. ROUTE TABLES

#### Route Table Public:

1. Buka **Route Tables** → **Create route table**
2. **Name tag:** `bms-public-rt`
3. **VPC:** `bms-vpc`
4. Klik **Create route table**

5. **Edit Routes:**
   - Pilih `bms-public-rt` → tab **Routes** → **Edit routes**
   - Klik **Add route**
   - **Destination:** `0.0.0.0/0`
   - **Target:** pilih **Internet Gateway** → `bms-igw`
   - Klik **Save routes**

6. **Subnet Associations:**
   - Pilih `bms-public-rt` → tab **Subnet associations** → **Edit subnet associations**
   - Centang:
     - ✅ `bms-public-1`
     - ✅ `bms-public-2`
     - ✅ `bms-public-3`
   - Klik **Save associations**

#### Route Table Private:

7. Buka **Route Tables** → **Create route table**
8. **Name tag:** `bms-private-rt`
9. **VPC:** `bms-vpc`
10. Klik **Create route table**

11. **Edit Routes:**
    - Pilih `bms-private-rt` → tab **Routes** → **Edit routes**
    - Klik **Add route**
    - **Destination:** `0.0.0.0/0`
    - **Target:** pilih **NAT Gateway** → `bms-nat`
    - Klik **Save routes**

12. **Subnet Associations:**
    - Pilih `bms-private-rt` → tab **Subnet associations** → **Edit subnet associations**
    - Centang:
      - ✅ `bms-private-1`
      - ✅ `bms-private-2`
    - Klik **Save associations**

---

### A.6. SECURITY GROUPS

#### Security Group untuk EC2 (Frontend & Backend):

1. Buka **Security Groups** → **Create security group**
2. Isi konfigurasi:
   - **Security group name:** `bms-ec2-sg`
   - **Description:** SG untuk EC2 Frontend & Backend
   - **VPC:** `bms-vpc`
3. Klik **Create security group**

4. **Edit Inbound Rules:**
   - Pilih `bms-ec2-sg` → tab **Inbound rules** → **Edit inbound rules**
   - Klik **Add rule** untuk setiap rule berikut:
   
   | Type | Protocol | Port Range | Source | Description |
   |------|----------|------------|--------|-------------|
   | SSH | TCP | 22 | My IP (atau 0.0.0.0/0 untuk testing) | SSH access |
   | HTTP | TCP | 80 | 0.0.0.0/0 | HTTP web server |
   | Custom TCP | TCP | 3306 | `bms-ec2-sg` (security group ID) | MySQL dari backend ke RDS |
   
   - Klik **Save rules**

#### Security Group untuk RDS:

5. Buka **Security Groups** → **Create security group**
6. Isi konfigurasi:
   - **Security group name:** `bms-rds-sg`
   - **Description:** SG untuk RDS MariaDB
   - **VPC:** `bms-vpc`
7. Klik **Create security group**

8. **Edit Inbound Rules:**
   - Pilih `bms-rds-sg` → tab **Inbound rules** → **Edit inbound rules**
   - Klik **Add rule**:
   
   | Type | Protocol | Port Range | Source | Description |
   |------|----------|------------|--------|-------------|
   | MySQL/Aurora | TCP | 3306 | `bms-ec2-sg` (security group ID) | MySQL dari EC2 Backend |
   
   - Klik **Save rules**

---

## 🗄️ BAGIAN B: RDS DATABASE

### B.1. DB SUBNET GROUP

RDS membutuhkan DB Subnet Group dengan minimal 2 subnet di 2 Availability Zone berbeda.

1. Buka **RDS Dashboard** → **Subnet groups** → **Create DB subnet group**
2. Isi konfigurasi:
   - **Name:** `bms-db-subnet-group`
   - **Description:** DB Subnet Group untuk Presensi App
   - **VPC:** `bms-vpc`
3. **Add subnets:**
   - Centang:
     - ✅ `bms-private-1` (us-east-1a)
     - ✅ `bms-private-2` (us-east-1b)
4. Klik **Create**

---

### B.2. RDS INSTANCE

1. Buka **RDS Dashboard** → **Create database**
2. **Choose a database creation method:** Standard create
3. **Engine options:** Pilih **MariaDB**
4. **Edition:** MariaDB 10.11 (atau versi terbaru yang tersedia)
5. **Template:** Free tier (jika tersedia) atau Production
6. Klik **Next**

7. **Settings:**
   - **DB instance identifier:** `bms-presensi-db`
   - **Master username:** `admin`
   - **Master password:** `P4ssw0rd` (atau password yang kuat)
   - Klik **Next**

8. **Instance configuration:**
   - **DB instance class:** `db.t3.micro` (Free tier) atau sesuai kebutuhan
   - Klik **Next**

9. **Storage:**
   - **Allocated storage:** 20 GB (Free tier) atau sesuai kebutuhan
   - Klik **Next**

10. **Connectivity:**
    - **VPC:** `bms-vpc`
    - **DB subnet group:** `bms-db-subnet-group`
    - **Public access:** **No** (penting untuk keamanan)
    - **VPC security group:** Pilih `bms-rds-sg`
    - **Availability Zone:** No preference (atau pilih specific AZ)
    - **Database port:** 3306
    - Klik **Next**

11. **Database authentication:** Password authentication
12. **Additional configuration:**
    - **Initial database name:** `presensi_siswa`
    - Klik **Create database**

13. **Tunggu status berubah menjadi "Available"** (sekitar 5-10 menit)

14. **Catat Endpoint:**
    - Setelah available, klik database `bms-presensi-db`
    - Salin **Endpoint** (misal: `bms-presensi-db.xxxx.us-east-1.rds.amazonaws.com`)
    - Ini akan digunakan di konfigurasi backend

---

## 💻 BAGIAN C: EC2 INSTANCES

### C.1. KEY PAIR

Jika belum memiliki key pair:

1. Buka **EC2 Dashboard** → **Key Pairs** → **Create key pair**
2. **Name:** `vockey`
3. **Key pair type:** RSA
4. **Private key file format:** .pem
5. Klik **Create key pair**
6. **File .pem akan otomatis di-download** - simpan di tempat aman

---

### C.2. INSTANCE BASTION HOST

Bastion host diperlukan untuk SSH ke backend (karena backend di private subnet).

1. Buka **EC2 Dashboard** → **Instances** → **Launch instances**
2. **Name:** `bms-bastion`
3. **AMI:** Ubuntu Server 24.04 LTS
4. **Instance type:** `t3.micro`
5. **Key pair:** `vockey`
6. **Network settings:**
   - **VPC:** `bms-vpc`
   - **Subnet:** `bms-public-1`
   - **Auto-assign public IP:** Enable
   - **Firewall (security group):** Pilih `bms-ec2-sg`
7. Klik **Launch instance**

8. **Tunggu instance running** dan **catat Public IP**

---

### C.3. INSTANCE BACKEND MASTER

Instance ini akan menjadi "master" untuk kemudian dijadikan AMI untuk instance backend.

1. Buka **EC2 Dashboard** → **Instances** → **Launch instances**
2. **Name:** `presensi-backend-master`
3. **AMI:** Ubuntu Server 24.04 LTS (atau 22.04 LTS)
4. **Instance type:** `t3.micro`
5. **Key pair:** `vockey`
6. **Network settings:**
   - **VPC:** `bms-vpc`
   - **Subnet:** `bms-public-1` (sementara di public untuk konfigurasi)
   - **Auto-assign public IP:** Enable
   - **Firewall (security group):** Pilih `bms-ec2-sg`
7. Klik **Launch instance**

8. **Tunggu instance running** (status: running) dan **catat Public IP**

---

### C.4. INSTANCE FRONTEND MASTER

Instance ini akan menjadi "master" untuk kemudian dijadikan AMI untuk 3 instance frontend.

1. Buka **EC2 Dashboard** → **Instances** → **Launch instances**
2. **Name:** `presensi-frontend-master`
3. **AMI:** Ubuntu Server 24.04 LTS
4. **Instance type:** `t3.micro`
5. **Key pair:** `vockey`
6. **Network settings:**
   - **VPC:** `bms-vpc`
   - **Subnet:** `bms-public-1`
   - **Auto-assign public IP:** Enable
   - **Firewall (security group):** Pilih `bms-ec2-sg`
7. Klik **Launch instance**

8. **Tunggu instance running** dan **catat Public IP**

---

## 🔧 BAGIAN D: DEPLOYMENT BACKEND

### D.1. SSH KE BACKEND MASTER

Dari terminal lokal (langsung karena backend master di public subnet untuk konfigurasi):

```bash
chmod 400 vockey.pem
ssh -i vockey.pem ubuntu@<BACKEND_MASTER_PUBLIC_IP>
```

---

### D.2. INSTALL DEPENDENCIES DI BACKEND

Di dalam instance backend master:

```bash
# Update system
sudo apt update -y

# Install PHP, Apache, MySQL client, Git
sudo apt install -y php php-mysql php-curl php-json php-mbstring apache2 libapache2-mod-php git

# Enable mod_rewrite untuk Apache
sudo a2enmod rewrite

# Restart Apache
sudo systemctl restart apache2
```

---

### D.3. DEPLOY BACKEND CODE

```bash
# Clone repository
cd /var/www/html
sudo git clone https://github.com/paknux/presensi-app.git

# Set permissions
sudo chown -R www-data:www-data /var/www/html/presensi-app
sudo chmod -R 755 /var/www/html/presensi-app
```

---

### D.4. KONFIGURASI BACKEND

Edit `backend/konfig.php`:

```bash
sudo nano /var/www/html/presensi-app/backend/konfig.php
```

Ubah menjadi:

```php
<?php
// Backend -> Database (RDS MariaDB)
define('DB_HOST', 'bms-presensi-db.xxxx.us-east-1.rds.amazonaws.com'); // Ganti dengan endpoint RDS
define('DB_NAME', 'presensi_siswa');
define('DB_USER', 'admin');
define('DB_PASS', 'P4ssw0rd'); // Sesuaikan dengan password RDS

// Kunci rahasia pembuat/pemvalidasi token login
define('API_SECRET', 'ganti-dengan-string-rahasia-kamu-yang-panjang-dan-unik');
```

**PENTING:** Ganti `DB_HOST` dengan endpoint RDS yang dicatat sebelumnya.

---

### D.5. KONFIGURASI APACHE UNTUK BACKEND

Buat virtual host untuk backend:

```bash
sudo nano /etc/apache2/sites-available/presensi-backend.conf
```

Isi dengan:

```apache
<VirtualHost *:80>
    ServerAdmin admin@localhost
    DocumentRoot /var/www/html/presensi-app/backend
    
    <Directory /var/www/html/presensi-app/backend>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/presensi-backend_error.log
    CustomLog ${APACHE_LOG_DIR}/presensi-backend_access.log combined
</VirtualHost>
```

Enable site dan restart Apache:

```bash
sudo a2ensite presensi-backend.conf
sudo a2dissite 000-default.conf
sudo systemctl restart apache2
```

---

### D.6. TEST BACKEND

```bash
curl http://localhost/api/login.php
```

Seharusnya mendapat response JSON error (karena belum POST) - ini menandakan backend sudah jalan.

---

### D.7. BUAT AMI DARI BACKEND MASTER

Setelah backend terkonfigurasi dengan benar:

1. Buka **EC2 Console** → **Instances**
2. Pilih instance `presensi-backend-master`
3. **Actions** → **Image and templates** → **Create image**
4. Isi:
   - **Image name:** `ami-presensi-backend`
   - **Image description:** AMI untuk Backend Presensi App
   - **No reboot:** (opsional, centang jika ingin tanpa reboot)
5. Klik **Create image**

6. **Tunggu AMI selesai** (status: available) di menu **AMIs**

---

### D.8. LAUNCH INSTANCE BACKEND PRODUCTION

Setelah AMI backend ready:

1. Buka **EC2 Console** → **Instances** → **Launch instances**
2. **Name:** `presensi-backend-prod`
3. **AMI:** Pilih `ami-presensi-backend`
4. **Instance type:** `t3.micro`
5. **Key pair:** `vockey`
6. **Network settings:**
   - **VPC:** `bms-vpc`
   - **Subnet:** `bms-private-1`
   - **Auto-assign public IP:** Disable (karena di private subnet)
   - **Firewall (security group):** Pilih `bms-ec2-sg`
7. Klik **Launch instance**

8. **Tunggu instance running** dan **catat Private IP**

9. **Hapus instance backend master** (opsional, untuk menghemat biaya):
   - Pilih instance `presensi-backend-master`
   - **Actions** → **Terminate instance**

---

## 🖥️ BAGIAN E: DEPLOY FRONTEND

### E.1. SSH KE FRONTEND MASTER

Dari terminal lokal:

```bash
ssh -i vockey.pem ubuntu@<FRONTEND_MASTER_PUBLIC_IP>
```

---

### E.2. INSTALL DEPENDENCIES DI FRONTEND

Di dalam instance frontend master:

```bash
# Update system
sudo apt update -y

# Install PHP, Apache, Git
sudo apt install -y php php-curl php-json php-mbstring apache2 libapache2-mod-php git

# Enable mod_rewrite untuk Apache
sudo a2enmod rewrite

# Restart Apache
sudo systemctl restart apache2
```

---

### E.3. DEPLOY FRONTEND CODE

```bash
# Clone repository
cd /var/www/html
sudo git clone https://github.com/paknux/presensi-app.git

# Set permissions
sudo chown -R www-data:www-data /var/www/html/presensi-app
sudo chmod -R 755 /var/www/html/presensi-app
```

---

### E.4. KONFIGURASI FRONTEND

Edit `frontend/konfig.php`:

```bash
sudo nano /var/www/html/presensi-app/frontend/konfig.php
```

Ubah menjadi:

```php
<?php
// Alamat backend API yang dipanggil frontend
// Ganti dengan private IP backend production
define('API_BASE_URL', 'http://<BACKEND_PRIVATE_IP>/presensi-app/backend/api');
```

**PENTING:** Ganti `<BACKEND_PRIVATE_IP>` dengan private IP instance backend production yang dicatat sebelumnya.

---

### E.5. KONFIGURASI APACHE UNTUK FRONTEND

Buat virtual host untuk frontend:

```bash
sudo nano /etc/apache2/sites-available/presensi-frontend.conf
```

Isi dengan:

```apache
<VirtualHost *:80>
    ServerAdmin admin@localhost
    DocumentRoot /var/www/html/presensi-app/frontend
    
    <Directory /var/www/html/presensi-app/frontend>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/presensi-frontend_error.log
    CustomLog ${APACHE_LOG_DIR}/presensi-frontend_access.log combined
</VirtualHost>
```

Enable site dan restart Apache:

```bash
sudo a2ensite presensi-frontend.conf
sudo a2dissite 000-default.conf
sudo systemctl restart apache2
```

---

### E.6. TEST FRONTEND

```bash
curl http://localhost/login.php
```

Seharusnya mendapat response HTML halaman login.

---

### E.7. BUAT AMI DARI FRONTEND MASTER

Setelah frontend terkonfigurasi dengan benar:

1. Buka **EC2 Console** → **Instances**
2. Pilih instance `presensi-frontend-master`
3. **Actions** → **Image and templates** → **Create image**
4. Isi:
   - **Image name:** `ami-presensi-frontend`
   - **Image description:** AMI untuk Frontend Presensi App
   - **No reboot:** (opsional, centang jika ingin tanpa reboot)
5. Klik **Create image**

6. **Tunggu AMI selesai** (status: available) di menu **AMIs**

---

### E.8. LAUNCH 3 INSTANCE FRONTEND PRODUCTION

Setelah AMI frontend ready:

**Instance Frontend 1:**
1. Buka **EC2 Console** → **Instances** → **Launch instances**
2. **Name:** `presensi-frontend-1`
3. **AMI:** Pilih `ami-presensi-frontend`
4. **Instance type:** `t3.micro`
5. **Key pair:** `vockey`
6. **Network settings:**
   - **VPC:** `bms-vpc`
   - **Subnet:** `bms-public-1`
   - **Auto-assign public IP:** Enable
   - **Firewall (security group):** Pilih `bms-ec2-sg`
7. Klik **Launch instance**

**Instance Frontend 2:**
1. Ulangi langkah di atas
2. **Name:** `presensi-frontend-2`
3. **Network settings:**
   - **Subnet:** `bms-public-2`
   - **Auto-assign public IP:** Enable
4. Klik **Launch instance**

**Instance Frontend 3:**
1. Ulangi langkah di atas
2. **Name:** `presensi-frontend-3`
3. **Network settings:**
   - **Subnet:** `bms-public-3`
   - **Auto-assign public IP:** Enable
4. Klik **Launch instance**

5. **Hapus instance frontend master** (opsional, untuk menghemat biaya):
   - Pilih instance `presensi-frontend-master`
   - **Actions** → **Terminate instance**

---

## ⚖️ BAGIAN F: LOAD BALANCER

### F.1. TARGET GROUP

1. Buka **EC2 Console** → **Target Groups** → **Create target group**
2. Isi konfigurasi:
   - **Choose a target type:** Instances
   - **Target group name:** `presensi-frontend-tg`
   - **Protocol:** HTTP
   - **Port:** 80
   - **VPC:** `bms-vpc`
3. **Health check:**
   - **Health check path:** `/login.php`
   - **Protocol:** HTTP
4. Klik **Next**

5. **Register targets:**
   - Pilih 3 instance frontend:
     - ✅ `presensi-frontend-1`
     - ✅ `presensi-frontend-2`
     - ✅ `presensi-frontend-3`
   - Klik **Create target group**

---

### F.2. APPLICATION LOAD BALANCER

1. Buka **EC2 Console** → **Load Balancers** → **Create load balancer**
2. Pilih **Application Load Balancer**
3. Klik **Create**

4. **Basic configuration:**
   - **Load balancer name:** `presensi-app-lb`
   - **Scheme:** Internet-facing
   - **IP address type:** IPv4

5. **Network mapping:**
   - **VPC:** `bms-vpc`
   - Centang 2 subnets (minimal 2 AZ):
     - ✅ `bms-public-1` (us-east-1a)
     - ✅ `bms-public-2` (us-east-1b)
   - Klik **Next**

6. **Security group:**
   - Pilih `bms-ec2-sg`
   - Klik **Next**

7. **Listener and routing:**
   - **Protocol:** HTTP
   - **Port:** 80
   - **Default action:** Forward to `presensi-frontend-tg`
   - Klik **Create load balancer**

8. **Tunggu status berubah menjadi "Active"** (sekitar 2-3 menit)

9. **Catat DNS name:**
   - Klik load balancer `presensi-app-lb`
   - Salin **DNS name** (misal: `presensi-app-lb-xxxx.us-east-1.elb.amazonaws.com`)

---

## ✅ BAGIAN G: TESTING

### G.1. TEST VIA LOAD BALANCER

Buka browser dan akses:
```
http://<LOAD_BALANCER_DNS_NAME>/login.php
```

Seharusnya muncul halaman login.

### G.2. TEST LOGIN

Gunakan akun default:
- **Username:** `guru1` (atau `guru2`, `guru3`)
- **Password:** `123`

Jika berhasil, akan diarahkan ke halaman dashboard presensi.

### G.3. VERIFIKASI HEALTH TARGETS

1. Buka **EC2 Console** → **Target Groups**
2. Pilih `presensi-frontend-tg`
3. Tab **Targets**
4. Pastikan semua 3 instance status: **healthy**

### G.4. VERIFIKASI DATABASE CONNECTION

Dari backend instance:

```bash
sudo mysql -h bms-presensi-db.xxxx.us-east-1.rds.amazonaws.com -u admin -p
# Masukkan password: P4ssw0rd
```

Jika berhasil connect, jalankan:

```sql
USE presensi_siswa;
SHOW TABLES;
SELECT * FROM users;
SELECT * FROM siswa;
```

Seharusnya muncul tabel `users`, `siswa`, `presensi` dengan data default.

---

## 📊 ARSITEKTUR FINAL

```
Internet
    │
    ▼
[Internet Gateway]
    │
    ▼
[Load Balancer] (Internet-facing)
    │
    ├──► [Frontend 1] (bms-public-1) ──┐
    ├──► [Frontend 2] (bms-public-2) ──┼──► cURL (server-to-server)
    └──► [Frontend 3] (bms-public-3) ──┘
                                        │
                                        ▼
                                 [Backend] (bms-private-1)
                                        │
                                        ▼
                                 [RDS MariaDB] (bms-private-1 & 2)
                                        │
                                        ▼
                                 [NAT Gateway] (bms-public-1)
                                        │
                                        ▼
                                 Internet (untuk update/install)
```

---

## 🔍 TROUBLESHOOTING

### Frontend tidak bisa akses backend

1. Pastikan `API_BASE_URL` di `frontend/konfig.php` benar (private IP backend)
2. Pastikan security group `bms-ec2-sg` mengizinkan traffic antar instance
3. Test dari frontend:
   ```bash
   curl http://<BACKEND_PRIVATE_IP>/presensi-app/backend/api/login.php
   ```

### Backend tidak bisa connect ke RDS

1. Pastikan endpoint RDS benar di `backend/konfig.php`
2. Pastikan security group `bms-rds-sg` mengizinkan dari `bms-ec2-sg`
3. Test dari backend:
   ```bash
   sudo mysql -h <RDS_ENDPOINT> -u admin -p
   ```

### Target group unhealthy

1. Pastikan Apache jalan di semua instance frontend:
   ```bash
   sudo systemctl status apache2
   ```
2. Pastikan health check path `/login.php` accessible
3. Cek security group mengizinkan port 80 dari load balancer

### Instance tidak bisa akses internet (untuk apt update)

1. Pastikan NAT Gateway sudah available
2. Pastikan route table private mengarah ke NAT Gateway
3. Test:
   ```bash
   ping google.com
   ```

---

## 📝 CATATAN PENTING

1. **Keamanan:**
   - Password database dan API_SECRET harus diganti untuk production
   - Gunakan HTTPS untuk production (SSL certificate di Load Balancer)
   - Batasi akses SSH hanya dari IP tertentu

2. **Scaling:**
   - Untuk scaling otomatis, bisa menggunakan Auto Scaling Group dengan launch template yang sudah dibuat
   - Target group sudah siap untuk menerima instance tambahan

3. **Backup:**
   - RDS sudah memiliki automated backup (default 7 hari)
   - AMI bisa digunakan untuk backup instance

4. **Cost:**
   - Matikan instance dan RDS jika tidak digunakan untuk menghemat biaya
   - NAT Gateway dikenakan biaya per jam

---

## 🎉 SELESAI

Arsitektur AWS untuk Presensi App sudah selesai dibangun dengan:
- ✅ VPC dengan 3 subnet public dan 2 subnet private
- ✅ 3 Instance Frontend di public subnet
- ✅ 1 Instance Backend di private subnet
- ✅ RDS MariaDB di private subnet
- ✅ Application Load Balancer untuk distribusi traffic
- ✅ Security groups yang terkonfigurasi dengan benar

Aplikasi sudah dapat diakses via Load Balancer DNS name!
