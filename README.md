# Online Court Proceeding Filing System
### Magistrate Court Lafia, Nasarawa State, Nigeria

A complete web-based court case filing and management system built with **Core PHP** and **MySQL**.

---

## 📋 System Requirements

| Requirement | Version |
|---|---|
| PHP | 7.4+ (8.x recommended) |
| MySQL / MariaDB | 5.7+ / 10.3+ |
| Apache / Nginx | Any modern version |
| PHP Extensions | mysqli, fileinfo, mbstring |

---

## 🚀 Installation Steps

### Step 1 — Copy Files
Copy the entire `court_system/` folder into your web server root:
- **XAMPP / WAMP:** `htdocs/court_system/`
- **Linux Apache:** `/var/www/html/court_system/`

### Step 2 — Configure Database
Edit **`config/database.php`**:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // your MySQL username
define('DB_PASS', '');           // your MySQL password
define('DB_NAME', 'court_system');
```

### Step 3 — Run the Installer
Open your browser and go to:
```
http://localhost/court_system/install.php
```
This will automatically:
- Create the `court_system` database
- Create all tables
- Insert default users and settings

### Step 4 — ⚠️ IMPORTANT: Delete install.php
After installation succeeds, **delete `install.php`** from the server immediately.

### Step 5 — Configure Base URL
Edit **`config/config.php`** and set your base URL:
```php
define('BASE_URL', 'http://localhost/court_system/');
```

### Step 6 — Set Upload Permissions
Ensure the uploads directory is writable:
```bash
chmod 755 uploads/documents/
```

---

## 🔑 Default Login Credentials

| Role | Email | Password |
|---|---|---|
| **Administrator** | admin@magistratelafia.gov.ng | Admin@123 |
| **Judge** | judge@magistratelafia.gov.ng | Admin@123 |
| **Registrar** | registrar@magistratelafia.gov.ng | Admin@123 |
| **Lawyer** | lawyer@magistratelafia.gov.ng | Admin@123 |

> ⚠️ **Change all default passwords immediately after first login.**

---

## 👥 User Roles & Permissions

The 4 Users — Who They Are, What They Do, and How They Differ

👑 1. ADMINISTRATOR
Think of the Administrator as the overall system manager — the person running everything behind the scenes. In a real court setting, this would be the Chief Registrar or the IT/System Officer at Magistrate Court Lafia.
How they log in:
Email:    admin@magistratelafia.gov.ng
Password: Admin@123
What they see after login:
The Admin dashboard shows a complete picture of the entire court system — total cases ever filed, active cases, total users, revenue collected, hearings scheduled for today, and pending payments. Nothing is hidden from them.
What they can do:
User Management — The Admin is the only person who can create accounts for Judges, Registrars, and other Admins. When a new judge is appointed to Magistrate Court Lafia, the Admin goes to admin/add_user.php, fills in the judge's name, email, and assigns the role "Judge." The judge gets their login credentials and can start working. The Admin can also suspend or deactivate any account without deleting it — useful when a lawyer's licence is revoked.
Case Oversight — The Admin sees every single case filed by every user, not just their own. They can edit any case, change the assigned judge, change the assigned registrar, and update the case status at any time.
System Settings — Only the Admin can change the filing fee amounts. If the government increases the civil case filing fee from ₦5,000 to ₦8,000, the Admin goes to admin/settings.php and updates it. They can also update the court's address, phone, and email — all without touching any code.
Reports — The Admin views full analytics: how many cases were filed each month, breakdown by case type, total revenue collected, and which lawyers file the most cases.
What they CANNOT do (by design):
Nothing is truly off-limits to Admin, but they are not expected to appear in court or adjudicate — that is the Judge's role.

⚖️ 2. JUDGE
The Judge is the decision maker. In Magistrate Court Lafia, this would be the actual magistrate or presiding judge. They do not file cases, do not handle money — they only deal with what happens inside the courtroom.
How they log in:
Email:    judge@magistratelafia.gov.ng
Password: Admin@123
What they see after login:
The Judge's dashboard only shows cases that have been assigned to them by the Registrar or Admin. They cannot see cases belonging to other judges. Their stat cards show: "My Cases," "Active Cases," "Today's Hearings," and "Resolved Cases" — all filtered to their own assignments only.
What they can do:
View Assigned Cases — When the Registrar assigns a case to Judge Abubakar Musa, it appears in his case list. He can open it and read everything — the plaintiff's story, the defendant's details, all uploaded documents, and the payment records.
Schedule and Update Hearings — The Judge can schedule a new hearing from hearings/schedule.php and can also update a hearing after it happens. After sitting in court, the Judge opens hearings/edit.php for that session and fills in the hearing notes (what was argued), the outcome (what was decided), and sets the next hearing date if the case is adjourned.
Update Case Status — On the case view page, the Judge has a status update panel. After delivering a ruling, the Judge changes the case status to "Judgement" and writes the court verdict directly into the system. The lawyer who filed the case immediately gets a notification.
What they CANNOT do:

Cannot see cases assigned to other judges
Cannot file a new case
Cannot record or confirm payments
Cannot add or manage users
Cannot change system settings
Cannot see the full reports/analytics page

The key difference from Registrar: The Judge works only in the courtroom — hearing cases and making decisions. The Registrar handles all the administrative and financial processing around those decisions.

📋 3. REGISTRAR
The Registrar is the administrative backbone of the entire court. In real life at Magistrate Court Lafia, this is the court clerk or registrar who receives filings, manages schedules, processes payments, and keeps everything organised. They are the most active day-to-day user of the system.
How they log in:
Email:    registrar@magistratelafia.gov.ng
Password: Admin@123
What they see after login:
The Registrar's dashboard shows all cases in the system — not just their own. They see total cases, all active cases, today's hearings across the entire court, and pending payments that need attention.
What they can do:
Manage All Cases — The Registrar sees every case filed by every lawyer and citizen. When a new case comes in with status "Filed," the Registrar reviews it, assigns a Judge, assigns themselves as the responsible Registrar, and changes the status to "Active" or "Pending." They can edit all case details.
Schedule and Manage Hearings — The Registrar schedules all court hearings. They pick the case, choose the date, time, courtroom (Court Room 1, 2, or 3), and the presiding judge. The lawyer who filed the case instantly gets a notification about the hearing.
Process Payments — This is something only the Registrar (and Admin) can do. When a lawyer comes to pay their filing fee, the Registrar opens payments/add.php, selects the case, enters the amount, method (cash, bank transfer, cheque), and generates a receipt number automatically. The payment starts as "Pending." The Registrar then confirms it in payments/confirm.php, which marks the case as fee-paid and notifies the lawyer. Printable receipts are generated automatically.
Upload Documents — The Registrar can upload official court documents — court orders, certified copies, stamped processes — directly to a case file.
View Reports — The Registrar can access the reports page to monitor filings and payments, though they cannot change system settings or manage user accounts.
What they CANNOT do:

Cannot add, edit, or suspend user accounts (only Admin can)
Cannot change system settings like filing fees
Cannot deliver verdicts (only Judge can)
Cannot view the full admin analytics panel

The key difference from Judge: The Registrar handles money, paperwork, scheduling, and case administration. The Judge only handles what happens legally inside the courtroom.

👨‍💼 4. LAWYER (and PUBLIC)
The Lawyer is the primary filer — the person bringing cases to the court on behalf of clients. A Public user works exactly the same way, except they are a regular citizen filing on their own behalf without a bar number. Both roles have the most limited access in the system because they are external users, not court staff.
How they log in:
Email:    lawyer@magistratelafia.gov.ng
Password: Admin@123
What they see after login:
The Lawyer's dashboard only shows their own cases — nothing belonging to other lawyers. Their stats show: cases they have filed, their active cases, their upcoming hearings, and resolved cases. The entire system is filtered to their own view.
What they can do:
File a New Case — This is their primary action. The Lawyer goes to cases/file.php, fills in the case title, selects the type (civil, criminal, family, etc.), enters the plaintiff's details, the defendant's details, describes the facts of the case, and states what remedy they are seeking from the court. On submission, the system generates a case number like MCL/2025/0001, calculates the filing fee, and shows it immediately. The Registrar is notified that a new case has arrived.
Track Their Cases — The Lawyer can open any of their own cases and see the full status bar showing where the case stands — Filed → Pending → Active → Hearing → Judgement → Closed. They can read the case timeline showing every action taken and when.
View Hearings — When the Registrar schedules a hearing for their case, the Lawyer sees it immediately in their dashboard under "Upcoming Hearings." They can click through to see the hearing date, time, courtroom, presiding judge, and agenda.
Upload Documents — The Lawyer can upload supporting documents to their own cases — Writ of Summons, Affidavit of Facts, Exhibits, Witness Statements. They cannot upload to another lawyer's case.
View Payments and Receipts — The Lawyer can see payment records and download receipts for their own cases. They cannot record or confirm payments themselves — that is the Registrar's job.
Receive Notifications — Every time anything changes on their case — status updated, hearing scheduled, payment confirmed, verdict delivered — the Lawyer gets an automatic notification in the bell icon.
What they CANNOT do:

Cannot see any other lawyer's cases
Cannot schedule or edit hearings
Cannot record or confirm payments
Cannot manage users
Cannot access admin or reports
Cannot change any case status (they can only watch it change)
Cannot assign judges

The difference between Lawyer and Public: The only practical difference is that a Lawyer enters their NBA Bar Number during registration. In the system, both roles have identical permissions. The bar number is there purely for identification and record-keeping.


| Feature | Admin | Judge | Registrar | Lawyer | Public |
|---|:---:|:---:|:---:|:---:|:---:|
| File New Case | ✅ | ❌ | ✅ | ✅ | ✅ |
| View All Cases | ✅ | Own | ✅ | Own | Own |
| Edit Cases | ✅ | ❌ | ✅ | ❌ | ❌ |
| Schedule Hearings | ✅ | ✅ | ✅ | ❌ | ❌ |
| Update Hearing | ✅ | ✅ | ✅ | ❌ | ❌ |
| Upload Documents | ✅ | ❌ | ✅ | ✅ | ✅ |
| Process Payments | ✅ | ❌ | ✅ | ❌ | ❌ |
| Manage Users | ✅ | ❌ | ❌ | ❌ | ❌ |
| View Reports | ✅ | ❌ | ✅ | ❌ | ❌ |
| System Settings | ✅ | ❌ | ❌ | ❌ | ❌ |

---

## 📁 Project Structure

```
court_system/
├── index.php               # Public landing page
├── login.php               # Login page
├── register.php            # User registration
├── logout.php              # Logout handler
├── dashboard.php           # Role-based dashboard
├── profile.php             # User profile
├── notifications.php       # Notifications centre
├── install.php             # One-time installer (DELETE after use)
├── setup.sql               # Database schema reference
│
├── config/
│   ├── database.php        # DB connection
│   └── config.php          # App configuration
│
├── includes/
│   ├── auth.php            # Authentication functions
│   ├── functions.php       # Helper functions
│   ├── header.php          # Global HTML header + navbar
│   └── footer.php          # Global HTML footer
│
├── cases/
│   ├── index.php           # List all cases
│   ├── file.php            # File a new case
│   ├── view.php            # View case details
│   ├── edit.php            # Edit case (admin/registrar)
│   └── update_status.php   # Update case status
│
├── hearings/
│   ├── index.php           # List hearings
│   ├── schedule.php        # Schedule new hearing
│   ├── view.php            # View hearing details
│   └── edit.php            # Edit/update hearing
│
├── documents/
│   ├── upload.php          # Upload document
│   └── download.php        # Secure file download
│
├── payments/
│   ├── index.php           # Payment records list
│   ├── add.php             # Record new payment
│   ├── confirm.php         # Confirm/reject payment
│   └── receipt.php         # Print-friendly receipt
│
├── admin/
│   ├── index.php           # Admin dashboard
│   ├── users.php           # User management
│   ├── add_user.php        # Add new user
│   ├── edit_user.php       # Edit user
│   ├── toggle_user.php     # Activate/suspend user
│   ├── reports.php         # Analytics & reports
│   └── settings.php        # System settings
│
├── assets/
│   ├── css/style.css       # Custom stylesheet
│   └── js/main.js          # JavaScript
│
└── uploads/
    └── documents/          # Uploaded case documents
```

---

## 🔒 Security Features

- **Password Hashing** — PHP `password_hash()` / `password_verify()` (bcrypt)
- **CSRF Protection** — Token-based on all forms
- **SQL Injection Prevention** — Prepared statements (MySQLi)
- **XSS Prevention** — `htmlspecialchars()` on all output
- **File Upload Security** — Extension whitelist, size limit, `.htaccess` block
- **Role-Based Access Control** — Per-page permission checks
- **Session Security** — httpOnly + SameSite cookies

---

## 💰 Filing Fee Schedule (Default)

| Case Type | Fee (₦) |
|---|---|
| Civil | 5,000 |
| Criminal | 3,000 |
| Family | 2,000 |
| Commercial | 10,000 |
| Land / Property | 7,500 |
| Other | 2,500 |

*Fees can be updated in Admin → Settings*

---

## 🆘 Troubleshooting

| Problem | Solution |
|---|---|
| Blank page / white screen | Enable PHP error display; check `error_log` |
| DB connection error | Verify credentials in `config/database.php` |
| File upload fails | Check `uploads/documents/` is writable (chmod 755) |
| Session not working | Ensure `session_start()` is called before output |
| install.php not creating tables | Check MySQL user has `CREATE TABLE` privilege |

---

**System developed for:** Magistrate Court Lafia, Nasarawa State, Nigeria  
**Technology:** Core PHP | MySQL | Bootstrap 5 | Font Awesome 6  
**Case Study:** A Case Study of Magistrate Court Lafia

