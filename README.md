# Skyline Hospital Queuing System

This guide will walk you through exactly what you need to download, how to set up the files, and how to access the project when it is running.

---

## 1. What to Download

Since this is a PHP and MySQL project, your computer needs a local server environment to run it.

1. **Download XAMPP** (Recommended for Windows/Mac/Linux):
   - Go to [Apache Friends](https://www.apachefriends.org/index.html) and download the version for your operating system.
   - Install XAMPP by following the setup wizard (default settings are fine).

---

## 2. How to Set Up This Project

Once XAMPP is installed, follow these steps to set up the files:

**Step A: Place the Files in the Correct Folder**
1. Copy the entire `Skyline` project folder.
2. Navigate to your XAMPP installation folder (usually `C:\xampp` on Windows).
3. Open the `htdocs` folder (`C:\xampp\htdocs`).
4. Paste the `Skyline` folder inside `htdocs`. 
   - *Your path should now look like this: `C:\xampp\htdocs\Skyline`*

**Step B: Start the Server**
1. Open the **XAMPP Control Panel** (search for it in your Start menu).
2. Click the **Start** button next to **Apache**.
3. Click the **Start** button next to **MySQL**.
   - *Both should turn green, indicating the server is running.*

**Step C: Set Up the Database**
1. Open your web browser (Chrome, Edge, Safari, etc.).
2. In the address bar, type: `http://localhost/phpmyadmin/` and press Enter.
3. On the top menu, click the **Import** tab.
4. Click **Choose File** and select the `hospital_queue_setup.sql` file located inside your `Skyline` folder (`C:\xampp\htdocs\Skyline\hospital_queue_setup.sql`).
5. Scroll down to the bottom and click the **Import** (or **Go**) button.
   - *This will automatically create the database and default admin account for you.*

---

## 3. How to Access the File When It's Running

Now that the server is running and the database is set up, you can open the project!

1. Open your web browser.
2. Type the following address into the URL bar and press Enter:
   **`http://localhost/Skyline`**
   *(If you renamed the folder inside `htdocs`, replace "Skyline" with your folder's name).*

### Default Login Credentials

Use the following account to log into the admin panel:
- **Username:** `admin`
- **Password:** `admin123`

---

## Directory Structure Overview
If you need to edit the project files:
- **`index.php`**: The main entry point of the app.
- **`config/db.php`**: Contains the database connection settings.
- **`assets/`**: Contains CSS and Images.
- **`api/` & `includes/`**: Backend PHP scripts.
