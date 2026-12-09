# Hostel Management System (HMS)

A simple, secure, modern, and offline-ready **Hostel Management System** developed using **PHP, MySQL, HTML5, CSS3, and JavaScript**.

Designed specifically to run offline with **XAMPP (Apache + MySQL)** and ideal for college project submissions and viva presentations.

---

## 🌟 Key Features

### 1. 🛡️ Admin Portal
- **Admin Dashboard**: Overview statistics cards (Total Residents, Rooms, Occupancy, Fee Collections, Pending Complaints, Leave Requests), quick shortcuts, and recent activity logs.
- **Student Management**:
  - Register new resident student with personal, contact, guardian & emergency info.
  - Edit student details & optional password reset.
  - Delete student with automatic room de-allocation and cleanup.
  - Detailed Student Profile Dossier with accommodation info, fee history, complaints, and leave history (with Print function).
- **Room Management**:
  - Add, edit, delete rooms (Single, Double, Triple, Four Seater, Dormitory).
  - Track real-time occupancy and capacity with progress indicators.
  - Automatic status updates (`Available`, `Full`, `Under Maintenance`).
- **Room Allocation**:
  - Assign unallocated students to available rooms.
  - Vacate / de-allocate rooms with automatic vacancy status update.
  - Historical record of past allocations.
- **Fee Management**:
  - Record student fee payments with Cash, Online / UPI, Bank Transfer, or Cheque.
  - Auto-generated receipt numbers.
  - Clean, professional **Printable Fee Receipt / Invoice**.
- **Complaint Management**:
  - View all resident complaints categorized by Maintenance, Electricity, Plumbing, Cleanliness, Wi-Fi, Food/Mess, etc.
  - Update complaint status (`Pending`, `In Progress`, `Resolved`, `Rejected`) with warden resolution notes.
- **Leave Management**:
  - Review student leave applications (Home Visit, Medical, Academic, Emergency, Vacation).
  - Approve or Reject leave with warden remarks.
- **Admin Profile**:
  - Update administrator profile and change password using secure password hashing.

### 2. 🎓 Student Resident Portal
- **Resident Dashboard**: Real-time room assignment summary, total fee payments, active complaint & leave statuses.
- **My Room**: View assigned room details, amenities, bed number, monthly fee, and list of roommates in the same room.
- **Fee History**: View all past fee payments and open/print official receipts.
- **Complaints**: Submit maintenance tickets and track warden resolution notes in real-time.
- **Leave Requests**: Apply for hostel gate pass / out-pass with departure & return dates, reason, and track approval status.
- **My Profile**: Update personal contact numbers, emergency contacts, permanent address, and change password.

---

## 📂 Project Structure

```
HMS/
├── index.php                 # Landing page & Portal Gateway
├── login.php                 # Unified Admin & Student Login with Password Hashing
├── logout.php                # Session destruction and clean redirection
├── README.md                 # Project documentation & viva guide
├── config/
│   └── database.php          # PDO connection, sessions, global helpers
├── database/
│   └── hostel_management.sql # Database schema with sample demo seed data
├── includes/
│   ├── header.php            # Admin portal navigation & sidebar
│   ├── footer.php            # Admin portal footer
│   ├── student_header.php    # Student portal navigation & sidebar
│   └── student_footer.php    # Student portal footer
├── admin/
│   ├── dashboard.php         # Admin dashboard with key metrics
│   ├── students.php          # Student list with live search and filters
│   ├── student-add.php       # Add new resident student form
│   ├── student-edit.php      # Edit student details
│   ├── student-view.php      # Comprehensive student profile dossier
│   ├── student-delete.php    # Delete student action handler
│   ├── rooms.php             # Room list with occupancy bars
│   ├── room-add.php          # Add new room form
│   ├── room-edit.php         # Edit room form
│   ├── room-delete.php       # Delete room action handler
│   ├── allocations.php       # Room allocation and vacating management
│   ├── fees.php              # Fee collection transactions list
│   ├── fee-add.php           # Record new fee payment form
│   ├── fee-receipt.php       # Printable official payment receipt
│   ├── complaints.php        # Complaints list & status update modal
│   ├── leaves.php            # Leave requests list & review modal
│   └── profile.php           # Admin profile and password settings
├── student/
│   ├── dashboard.php         # Student dashboard
│   ├── my-room.php           # Room & roommates view
│   ├── my-fees.php           # Student fee history & receipt access
│   ├── complaints.php        # Submit complaint & track status
│   ├── leave-requests.php    # Submit leave request & track gate pass
│   └── profile.php           # Student profile & password settings
├── css/
│   └── style.css             # 100% Offline, responsive CSS design
└── js/
    └── script.js             # Live search filtering, modal, print utilities
```

---

## ⚙️ How to Setup and Run Locally on XAMPP

1. **Start XAMPP**:
   - Open **XAMPP Control Panel**.
   - Start **Apache** and **MySQL**.

2. **Place the Project in `htdocs`**:
   - Place this folder inside `C:\xampp\htdocs\HMS` (or your XAMPP installation directory).

3. **Import the Database**:
   - Open your browser and go to: `http://localhost/phpmyadmin`
   - Click on the **Import** tab.
   - Choose the file: `database/hostel_management.sql` located inside the project folder.
   - Click **Import** (or **Go**).
   - *(The database `hostel_management` will be created automatically with all 7 tables and sample seed data).*

4. **Open the System in Browser**:
   - Open `http://localhost/HMS/` in any web browser.

---

## 🔑 Default Login Credentials (Demo Accounts)

| Role | Username / ID | Password | Access Level |
|---|---|---|---|
| **Admin** | `admin` (or `admin@hostel.com`) | `admin123` | Full administrative control |
| **Student 1** | `STU-2024-001` (or `rahul@hostel.com`) | `student123` | Resident student portal |
| **Student 2** | `STU-2024-002` (or `priya@hostel.com`) | `student123` | Resident student portal |
| **Student 3** | `STU-2024-003` (or `amit@hostel.com`) | `student123` | Resident student portal |

*(Note: On the login page, you can click the **"Auto-fill"** buttons to quickly test both roles).*

---

## 🎓 College Viva & Project Highlights

1. **Prepared Statements**: All database operations use PHP PDO with parameterized prepared statements (`execute([$param])`), preventing SQL Injection attacks.
2. **Password Security**: Passwords are securely hashed with standard `password_hash($pwd, PASSWORD_DEFAULT)` (Bcrypt) and verified using `password_verify()`.
3. **Session Management**: Session authentication ensures users cannot access admin or student pages without valid credentials.
4. **Data Integrity**: Foreign keys with `ON DELETE CASCADE` ensure child records are cleanly handled, and custom helper `update_room_occupancy()` automatically keeps room bed occupancy and status in sync.
5. **Pure Offline Design**: Zero reliance on external CDNs or internet access. Embedded system fonts and SVG icons ensure 100% reliability during offline demonstrations.
