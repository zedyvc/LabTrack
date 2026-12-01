# LabTrack

**LabTrack keeps the SHS Computer Laboratory of Doña Carmen Denia National High School organized.** It tracks every computer and device in the lab, lets students and teachers report broken units, follows each repair until it's done, and schedules lab use without double bookings.

It runs on the school network and doesn't need internet.

![Dashboard](docs/screenshots/02-dashboard.png)

---

## Who uses it

| Role | Who | What they do |
|---|---|---|
| **Administrator** | ICT coordinator | Manages accounts and permissions, backups, and everything else |
| **Laboratory Custodian** | Lab in-charge | Keeps the inventory, handles repairs, and approves bookings |
| **Reporter** | Students and teachers | Report broken units. Teachers can also request the lab |

Each person only sees the pages their role allows.

---

## How it works

### 1. Sign in
Use your username or email. New accounts get a temporary password that you change the first time you sign in.

![Login](docs/screenshots/01-login.png)

### 2. Keep track of every unit
The **Inventory** lists every PC, monitor, printer and peripheral, along with its status: Working, Under Repair, Defective or Archived. Each unit has its own page with a QR code. Print the labels and stick them on the units, and anyone can scan a label to open that unit's history.

![Inventory](docs/screenshots/03-inventory.png)
![Equipment details](docs/screenshots/04-equipment-details.png)

### 3. Report a problem
A student or teacher picks the unit, describes what's wrong, and can attach a photo. If the unit can't be used, ticking **"The unit cannot be used"** keeps it from being assigned to students. Reporters only see their own reports and can chat with the staff about them.

![Student's issue reports](docs/screenshots/11-student-issues.png)

### 4. Fix it
The custodian turns a report into a **maintenance task** and moves it through Pending → Scheduled → In Progress → Completed. When the last task is completed, the report closes automatically. Overdue tasks are highlighted in red.

Regular upkeep, like cleaning, updates and inspections, goes in the **Preventive Schedule**, which reminds the custodian when each job is due.

![Maintenance](docs/screenshots/06-maintenance.png)

### 5. Book the lab
Add a class, time and list of students, with the PC each student uses. LabTrack blocks bookings that overlap, go over the lab's capacity, or fall on closure days such as holidays and exams. Teachers can send a booking request for the custodian to approve. Saved **class lists** fill in student names in one click.

![Lab booking](docs/screenshots/07-bookings.png)

### 6. See the big picture
**Insights** shows charts of issues per month, the units that break most often, repair time and cost, and lab usage. Every list has a **Download** button for PDF or CSV.

![Insights](docs/screenshots/08-insights.png)

### 7. Admin tools
**Access Control** sets what each role can view, add, edit or delete. The admin also has an **Activity Log** of who changed what, a **Recycle Bin** for restoring deleted records, and one-click **Backup**.

![Access control](docs/screenshots/09-access-control.png)

There's a **dark mode** too, which you can switch on with the sun icon at the top.

![Dark mode](docs/screenshots/10-dashboard-dark.png)

---

## Getting started

### What you need
- **PHP 8.2+.** The PHP that comes with XAMPP works.
- **Composer**, from [getcomposer.org](https://getcomposer.org)

### Install (first time only)
Open a terminal in the project folder and run:

```bash
composer install
copy .env.example .env        # on Mac/Linux: cp .env.example .env
php artisan key:generate
```

Next, create an empty file named `database.sqlite` inside the `database` folder. Then choose one:

**A. Try it with sample data**
```bash
php artisan migrate --seed --force
```

**B. Start fresh for real use**
```bash
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
```

### Run it
```bash
php artisan serve
```
Open **http://127.0.0.1:8000** in your browser.

To let other computers in the lab open it, run `php artisan serve --host=0.0.0.0 --port=8000` instead. Then, on the other computers, go to `http://<this-PC's-IP-address>:8000`.

### Sign in
**With sample data (A).** The password for every account is `password`.

| Username | Role |
|---|---|
| `admin` | Administrator |
| `custodian` | Laboratory Custodian |
| `teacher` | Reporter (teacher) |
| `student` | Reporter (student) |

**Fresh start (B).** Sign in as `admin` with the password `ChangeMe123!`. You'll be asked to set a new password.

### Running it every day
You only install once. After that, do this each time you want to use LabTrack:

1. Turn on the computer that has LabTrack. This is the "server" PC.
2. Open the LabTrack folder in **VS Code** (**File → Open Folder…**), then open the terminal with **Terminal → New Terminal** or **Ctrl + `**.
3. Run:
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
4. **Keep VS Code and that terminal open.** Closing them turns LabTrack off.
5. Open the browser:
   - On the server PC: **http://127.0.0.1:8000**
   - On other lab computers: **http://&lt;server-PC's-IP-address&gt;:8000**. To find the IP address, type `ipconfig` in a terminal on the server PC and look for "IPv4 Address".

To stop LabTrack, click inside the VS Code terminal and press **Ctrl + C**.

> **Tip:** Your data stays saved when you stop LabTrack. If the other computers can't connect, check that they're on the same network, and allow PHP through Windows Firewall when Windows asks.

### First things to do on a fresh start
1. **Administration → Access Control:** create accounts for the custodian, teachers and students.
2. **Equipment → Inventory → Import:** upload your equipment list using the template on that page.
3. **Laboratory → Class Lists:** add your sections and their students.
4. **Administration → Labs & Backup:** set the lab's capacity, and download a backup every week.

---

## Built with
Laravel 12 (PHP), Blade, Bootstrap 5, Chart.js, and SQLite. All libraries are saved inside the project, so it works offline.

## Running the tests
```bash
php artisan test
```
